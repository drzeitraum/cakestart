<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\Core\Configure;
use Cake\View\Helper;
use CakeStart\Utility\VisitorFlagSigner;

class VisitorFlagsHelper extends Helper
{
    public function has(string $name): bool
    {
        $config = Configure::read('CakeStart.VisitorFlags', []);
        if (empty($config['enabled'])) return false;

        $rule = $config['rules'][$name] ?? null;
        if (!is_array($rule) || empty($rule['cookie'])) return false;

        $value = $this->getView()->getRequest()->getCookie($rule['cookie']);
        return VisitorFlagSigner::verify((string)$rule['cookie'], (string)($rule['value'] ?? '1'), $value);
    }

    public function hasHeader(string $name): bool
    {
        if (!Configure::read('CakeStart.VisitorFlags.enabled', false)) return false;

        $rule = Configure::read('CakeStart.VisitorFlags.rules.' . $name, []);
        $header = $rule['header'] ?? '';
        $expected = $rule['token'] ?? '';

        if (!is_string($header) || $header === '' || !is_string($expected) || $expected === '') return false;

        $token = $this->getView()->getRequest()->getHeaderLine($header);
        return $token !== '' && hash_equals($expected, $token);
    }
}
