<?php
declare(strict_types=1);

namespace CakeStart\Service;

use Cake\Cache\Cache;
use Cake\Log\Log;
use Closure;
use Throwable;

/** Shared snapshot of Sections; never caches request or user context. */
final class SectionSnapshot
{
    public const POOL = 'cake_start_sections';

    public static function available(): bool
    {
        return Cache::enabled() && Cache::getConfig(self::POOL) !== null;
    }

    /** @param Closure(): array $load */
    public static function remember(string $key, Closure $load): array
    {
        if (!self::available()) {
            return $load();
        }

        $revision = null;
        try {
            $revision = Cache::read($key . '_revision', self::POOL);
            if (!is_string($revision)) {
                $revision = bin2hex(random_bytes(16));
                if (!Cache::write($key . '_revision', $revision, self::POOL)) {
                    $revision = null;
                }
            }
            if ($revision !== null) {
                $snapshot = Cache::read($key . '_rows', self::POOL);
                if (is_array($snapshot) && ($snapshot['revision'] ?? null) === $revision
                    && is_array($snapshot['rows'] ?? null)) {
                    return $snapshot['rows'];
                }
            }
        } catch (Throwable $e) {
            $revision = null;
        }

        // Database errors must propagate; cache failure must not break public pages.
        $rows = $load();
        if ($revision !== null) {
            try {
                // A concurrent committed write makes this generation obsolete.
                if (Cache::read($key . '_revision', self::POOL) === $revision) {
                    Cache::write($key . '_rows', ['revision' => $revision, 'rows' => $rows], self::POOL);
                }
            } catch (Throwable $e) {
                // The next request can reload from the database.
            }
        }

        return $rows;
    }

    public static function invalidate(string $key): void
    {
        if (!self::available()) {
            return;
        }
        try {
            if (Cache::write($key . '_revision', bin2hex(random_bytes(16)), self::POOL)) {
                return;
            }
        } catch (Throwable $e) {
            // Try removing the previous generation when a cache write fails.
        }
        try {
            Cache::delete($key . '_revision', self::POOL);
            Cache::delete($key . '_rows', self::POOL);
        } catch (Throwable $e) {
            // The configured TTL limits stale data if the cache cannot be reached.
        }
        Log::warning('CakeStart: could not refresh the Sections cache generation.');
    }
}
