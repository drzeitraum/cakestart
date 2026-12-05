<?php
declare(strict_types=1);

namespace CakeStart\Utility;

use Cake\Core\Configure;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonyHtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class HtmlSanitizer
{
    public const MAX_INPUT_LENGTH = 1_000_000;

    public static function sanitize(string $html): string
    {
        $config = Configure::read('CakeStart.HtmlSanitizer.config');
        if (!$config instanceof HtmlSanitizerConfig) {
            $config = self::defaultConfig();
        }

        $sanitizer = new SymfonyHtmlSanitizer($config->withMaxInputLength(self::MAX_INPUT_LENGTH));

        return $sanitizer->sanitize($html);
    }

    public static function defaultConfig(): HtmlSanitizerConfig
    {
        return (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowAttribute('class', '*')
            ->dropAttribute('id', '*')
            ->dropAttribute('name', '*')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias();
    }
}
