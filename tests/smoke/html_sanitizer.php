<?php
declare(strict_types=1);

use CakeStart\Utility\HtmlSanitizer;

require getcwd() . '/vendor/autoload.php';

$html = '<h2 class="lead">Heading</h2><p><a href="/catalog/">Catalog</a></p>'
    . '<img src="/img/example.png" alt="Example"><table><tr><td>Cell</td></tr></table>'
    . '<script>alert(1)</script><img src="/img/example.png" onerror="alert(1)">'
    . '<a href="javascript:alert(1)">Unsafe</a><p style="position:fixed">Text</p>';

$result = HtmlSanitizer::sanitize($html);

foreach (['class="lead"', 'href="/catalog/"', 'src="/img/example.png"', '<td>Cell</td>'] as $expected) {
    if (!str_contains($result, $expected)) {
        throw new RuntimeException('Missing safe HTML: ' . $expected);
    }
}

foreach (['<script', 'onerror=', 'javascript:', 'style='] as $unexpected) {
    if (str_contains(strtolower($result), $unexpected)) {
        throw new RuntimeException('Unexpected unsafe HTML: ' . $unexpected);
    }
}

echo "HTML sanitizer smoke test passed.\n";
