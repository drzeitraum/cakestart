<?php
declare(strict_types=1);

use CakeStart\Utility\SafeUrl;

require_once dirname(__DIR__, 2) . '/src/Utility/SafeUrl.php';

$allowed = [
    '/', '/catalog/', 'catalog/item.html', '../catalog/', '#contact', '?page=2',
    '/search?q=a:b', 'https://example.com/path', 'HTTP://example.com',
    'mailto:info@example.com', 'tel:+1234567890', '/search?q=two%20words',
];

$blocked = [
    '', 'javascript:alert(1)', 'JaVaScRiPt:alert(1)', ' javascript:alert(1)',
    "java\tscript:alert(1)", "java\nscript:alert(1)", "\x00javascript:alert(1)",
    'data:text/html,test', 'vbscript:msgbox(1)', 'file:///etc/passwd',
    '//example.com', '/\\example.com', 'https:example.com', 'https:///example.com',
    'mailto:', 'tel:', 'https://', 'https://example.com/with space',
];

foreach ($allowed as $url) {
    if (!SafeUrl::isAllowed($url)) {
        throw new RuntimeException('Expected allowed URL: ' . var_export($url, true));
    }
}

foreach ($blocked as $url) {
    if (SafeUrl::isAllowed($url)) {
        throw new RuntimeException('Expected blocked URL: ' . var_export($url, true));
    }
}

echo 'Safe URL smoke test passed (' . (count($allowed) + count($blocked)) . " cases).\n";
