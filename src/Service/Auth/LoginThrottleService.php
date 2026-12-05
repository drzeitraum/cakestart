<?php
declare(strict_types=1);

namespace CakeStart\Service\Auth;

use Cake\Database\Connection;
use Cake\ORM\TableRegistry;

class LoginThrottleService
{
    public function __construct(private ?Connection $connection = null)
    {
    }

    /** Reserve an attempt before authentication. Return seconds to wait, or zero. */
    public function reserve(string $ip, int $maxAttempts, int $windowSeconds): int
    {
        if ($maxAttempts < 1 || $windowSeconds < 1 || $windowSeconds > 86400) {
            throw new \InvalidArgumentException('Invalid login throttle configuration');
        }

        $db = $this->connection ?? TableRegistry::getTableLocator()->get('CakeStart.Users')->getConnection();
        $bucket = $this->bucket($ip);
        $now = time();

        // Bound cleanup work without requiring a scheduler.
        if (random_int(1, 100) === 1) {
            $db->execute('DELETE FROM cs_login_attempts WHERE expires_at <= ? ORDER BY expires_at LIMIT 1000', [$now], ['integer']);
        }

        return $db->transactional(function () use ($db, $bucket, $maxAttempts, $windowSeconds): int {
            $db->execute('INSERT INTO cs_login_attempts (bucket, attempts, expires_at) VALUES (?, 0, ?) ON DUPLICATE KEY UPDATE attempts = attempts', [$bucket, time() + $windowSeconds], ['string', 'integer']);
            $row = $db->execute('SELECT attempts, expires_at FROM cs_login_attempts WHERE bucket = ? FOR UPDATE', [$bucket], ['string'])->fetch('assoc');
            if (!$row) throw new \RuntimeException('Login throttle bucket not found');

            $now = time();
            $expires = (int)$row['expires_at'];
            $attempts = (int)$row['attempts'];
            if ($expires <= $now) {
                $expires = $now + $windowSeconds;
                $attempts = 0;
            }
            if ($attempts >= $maxAttempts) return $expires - $now;

            $db->execute('UPDATE cs_login_attempts SET attempts = ?, expires_at = ? WHERE bucket = ?', [$attempts + 1, $expires, $bucket], ['integer', 'integer', 'string']);
            return 0;
        });
    }

    protected function bucket(string $ip): string
    {
        $packed = filter_var($ip, FILTER_VALIDATE_IP) ? inet_pton($ip) : false;
        if ($packed === false) return hash('sha256', 'unknown');
        if (strlen($packed) === 16) {
            // Normalize mapped IPv4 addresses and group IPv6 by /64.
            if (substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
                $packed = substr($packed, 12);
            } else {
                $packed = substr($packed, 0, 8);
            }
        }
        return hash('sha256', $packed);
    }
}
