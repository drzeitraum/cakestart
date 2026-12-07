<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use CakeStart\CakeStartPlugin;
use CakeStart\Middleware\VisitorFlagsMiddleware;
use CakeStart\Service\SitemapService;
use CakeStart\Utility\LoginKey;
use CakeStart\Utility\PublicUrl;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

require getcwd() . '/vendor/autoload.php';

$dir = sys_get_temp_dir() . '/cakestart-mount-' . bin2hex(random_bytes(8)) . '/';
mkdir($dir);
define('WWW_ROOT', $dir);
define('TMP', $dir);

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    $checks++;
};

class MountSitemapSmoke extends SitemapService
{
    protected const MAX_URLS = 2;

    protected function entries(): Generator
    {
        yield ['/', null];
        yield ['/docs/', null];
        yield ['/docs/article', null];
    }
}

try {
    Configure::write('App.encoding', 'UTF-8');
    Configure::write('App.fullBaseUrl', 'https://example.test');
    Configure::write('App.base', '/cms');
    Configure::write('CakeStart.Auth.loginMode', 'standard');
    $check(PublicUrl::siteBase() === 'https://example.test/cms', 'CLI mount');
    $check(PublicUrl::siteBase(base: '') === 'https://example.test', 'HTTP root overrides CLI base');
    $check(PublicUrl::siteBase('https://example.test:8443/other/nested/') === 'https://example.test:8443/other/nested', 'Explicit sitemap URL');
    $check(PublicUrl::siteBase('https://example.test/') === 'https://example.test', 'Explicit root overrides CLI base');
    $check(PublicUrl::siteBase() . LoginKey::path() === 'https://example.test/cms/admin/login', 'Installer login URL');
    $check(PublicUrl::path(LoginKey::path()) === '/cms/admin/login', 'Installer login path without origin');
    foreach (['https://user@example.test/cms', 'https://example.test/cms?q=1', 'https://example.test/cms#x', 'ftp://example.test/cms', 'https://example.test/a/../b', 'https://example.test/%2e%2e', 'https://example.test/%2Fbad', 'https://example.test/a//b'] as $invalid) {
        $rejected = false;
        try {
            PublicUrl::siteBase($invalid);
        } catch (RuntimeException) {
            $rejected = true;
        }
        $check($rejected, 'Reject invalid sitemap URL: ' . $invalid);
    }
    Configure::write('App.fullBaseUrl', 'https://example.test/cms');
    $rejected = false;
    try {
        PublicUrl::siteBase();
    } catch (RuntimeException) {
        $rejected = true;
    }
    $check($rejected, 'Configured origin must not include mount');
    Configure::write('App.fullBaseUrl', 'https://example.test');

    Configure::write('CakeStart.VisitorFlags', [
        'enabled' => true,
        'signingKey' => str_repeat('k', 32),
        'rules' => [['token' => 'smoke-token', 'cookie' => 'preview', 'value' => '1']],
    ]);
    $handler = new class implements RequestHandlerInterface {
        public function handle(ServerRequestInterface $request): ResponseInterface
        {
            return new Response();
        }
    };
    foreach (['', '/cms', '/nested/cms'] as $base) {
        $request = new ServerRequest(['url' => '/admin/users?page=2', 'base' => $base, 'environment' => ['REQUEST_METHOD' => 'GET']]);
        $service = (new CakeStartPlugin())->getAuthenticationService($request);
        $redirect = $service->getUnauthenticatedRedirectUrl($request);
        $check(parse_url($redirect, PHP_URL_PATH) === $base . '/admin/login', 'Authentication redirect mount');
        parse_str((string)parse_url($redirect, PHP_URL_QUERY), $query);
        $check(($query['redirect'] ?? null) === '/admin/users?page=2', 'Return target stays internal for CakePHP Router');
        $post = $request->withMethod('POST');
        $check($service->getUnauthenticatedRedirectUrl($post) === $base . '/admin/login', 'POST authentication redirect');
        $login = $post->withUri($post->getUri()->withPath('/admin/login'))->withAttribute('params', [
            'plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Users', 'action' => 'login',
        ]);
        $check(LoginKey::allowsPasswordRequest($login), 'Internal login path remains valid');

        $visitor = new ServerRequest(['url' => '/docs/', 'base' => $base, 'query' => ['token' => 'smoke-token', 'page' => '2']]);
        $response = (new VisitorFlagsMiddleware())->process($visitor, $handler);
        $check($response->getStatusCode() === 302 && $response->getHeaderLine('Location') === $base . '/docs/?page=2', 'VisitorFlags redirect preserves mount and ordinary query');
        $check($response->getHeaderLine('Cache-Control') === 'no-store' && $response->getHeaderLine('Referrer-Policy') === 'no-referrer', 'VisitorFlags security headers retained');
    }
    $check(PublicUrl::path('//example.test/path', '') === '/example.test/path', 'No scheme-relative redirect');
    $check(PublicUrl::path('/\\example.test', '') === '/%5Cexample.test', 'No raw backslash redirect');

    $service = new MountSitemapSmoke();
    foreach ([['', null], ['/cms', null], ['/other', 'https://example.test/other/']] as [$base, $explicit]) {
        $result = $service->generate($explicit, $base);
        $check($result === ['urls' => 3, 'files' => 3], 'Sitemap split');
        $index = file_get_contents($dir . 'sitemap.xml');
        preg_match_all('~<loc>(.*?)</loc>~', $index, $matches);
        $check(count($matches[1]) === 2, 'Sitemap index contains two chunks');
        $pages = [];
        foreach ($matches[1] as $location) {
            $check(str_starts_with($location, 'https://example.test' . $base . '/sitemap-'), 'Sitemap chunk mount');
            $xml = file_get_contents($dir . basename($location));
            preg_match_all('~<loc>(.*?)</loc>~', $xml, $urls);
            array_push($pages, ...$urls[1]);
        }
        $check($pages === array_map(static fn ($path) => 'https://example.test' . $base . $path, ['/', '/docs/', '/docs/article']), 'All public Sitemap URLs use mount');
    }
    $single = new class extends SitemapService {
        protected function entries(): Generator
        {
            yield ['/', null];
            yield ['/docs/article', null];
        }
    };
    $check($single->generate() === ['urls' => 2, 'files' => 1], 'CLI default single Sitemap');
    $xml = file_get_contents($dir . 'sitemap.xml');
    $check(str_contains($xml, '<loc>https://example.test/cms/</loc>')
        && str_contains($xml, '<loc>https://example.test/cms/docs/article</loc>'), 'CLI configured mount in single Sitemap');
    echo "Public mount smoke test passed ($checks checks).\n";
} finally {
    foreach (glob($dir . '*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($dir);
}
