<?php
declare(strict_types=1);

use Cake\Core\Configure;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\Routing\Router;
use CakeStart\Controller\SectionsController;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\Service\LocalizationService;

require getcwd() . '/vendor/autoload.php';

function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

Configure::write('App.encoding', 'UTF-8');
Configure::write('CakeStart.Localization', [
    'enabled' => true, 'defaultLocale' => 'en',
    'locales' => ['en' => 'English', 'de' => 'Deutsch', 'ja' => '日本語'],
]);
Router::fullBaseUrl('https://example.test');
$service = new LocalizationService((new ReflectionClass(SectionsTable::class))->newInstanceWithoutConstructor());
$rows = [];
foreach ([
    [1, null, 'home', null, 'home', null, true, true],
    [2, null, 'docs', null, 'regular', null, true, true],
    [3, null, 'de', 'de', 'home', 1, true, true],
    [4, 3, 'hilfe', null, 'regular', 2, true, true],
    [5, 3, '404', null, '404', null, true, false],
    [6, null, 'ja', 'ja', 'home', 1, false, true],
    [7, 6, 'docs', null, 'regular', 2, true, true],
    [8, null, 'contact', null, 'regular', null, true, true],
] as [$id, $parent, $slug, $locale, $type, $source, $enabled, $indexable]) {
    $rows[$id] = new Section([
        'id' => $id, 'parent_id' => $parent, 'slug' => $slug, 'locale' => $locale,
        'page_type' => $type, 'translation_parent_id' => $source,
        'is_enabled' => $enabled, 'is_indexable' => $indexable,
    ], ['markNew' => false, 'guard' => false]);
}
$tree = $service->publicTree($rows);
$translations = $service->translations($tree, $rows[2]);
check(array_keys($translations) === ['en', 'de'], 'Disabled ancestor must exclude Japanese');
check($translations['de']['url'] === '/de/hilfe/', 'Different slug must follow explicit link');
check($service->translations($tree, $rows[4]) === $translations, 'Reciprocal Section group');
check($service->translations($tree, $rows[5]) === [], '404 must not have equivalents');
$homes = $service->languageHomes($tree);
check($homes['en']['url'] === '/' && $homes['de']['url'] === '/de/', 'Home canonical paths');
$controller = (new ReflectionClass(SectionsController::class))->newInstanceWithoutConstructor();
$controller->setRequest(new ServerRequest(['url' => '/docs/']));
$controller->setResponse(new Response());
$hreflang = new ReflectionMethod(SectionsController::class, 'resolveHreflang');
$links = new ReflectionMethod(SectionsController::class, 'resolveLanguageLinks');
$meta = ['canonical' => 'https://example.test/docs/'];
check($hreflang->invoke($controller, $translations, 'en', '/docs/', $meta) === [
    'de' => 'https://example.test/de/hilfe/', 'en' => 'https://example.test/docs/',
], 'Absolute reciprocal hreflang');
check($links->invoke($controller, $homes, $service->translations($tree, $rows[8]), 'en')['de']['url'] === '/de/', 'Home fallback');
check($hreflang->invoke($controller, $translations, 'en', '/docs/', ['canonical' => 'https://other.test/']) === [], 'Non-self canonical');
$controller->setResponse((new Response())->withHeader('X-Robots-Tag', 'noindex'));
check($hreflang->invoke($controller, $translations, 'en', '/docs/', $meta) === [], 'Noindex response');
$controller->setResponse((new Response())->withStatus(404));
check($hreflang->invoke($controller, $translations, 'en', '/docs/', $meta) === [], 'Error response');
$controller->setResponse(new Response());
$translations['de']['is_indexable'] = false;
check($hreflang->invoke($controller, $translations, 'en', '/docs/', $meta) === [], 'Noindex alternate');
$rows[9] = new Section(['id' => 9, 'parent_id' => 3, 'slug' => 'duplicate', 'page_type' => 'regular', 'translation_parent_id' => 2, 'is_enabled' => true, 'is_indexable' => true], ['guard' => false]);
$tree = $service->publicTree($rows);
check(array_keys($service->translations($tree, $rows[2])) === ['en'], 'Ambiguous language omitted');
$rows[3]->is_enabled = false;
$tree = $service->publicTree($rows);
check($links->invoke($controller, $service->languageHomes($tree), $service->translations($tree, $rows[2]), 'en') === [], 'No switcher for one language');
echo "Section translation smoke test passed.\n";
