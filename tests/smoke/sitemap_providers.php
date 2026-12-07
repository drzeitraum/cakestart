<?php
declare(strict_types=1);

namespace App\Controller {
    class SitemapSmokeController
    {
        public function view(string $slug): void
        {
        }
    }
}

namespace {
    use Cake\Core\Configure;
    use CakeStart\Service\SitemapService;

    require getcwd() . '/vendor/autoload.php';

    Configure::write('App.namespace', 'App');
    $calls = 0;
    Configure::write('CakeStart.Sitemap.providers', [
        'SitemapSmoke' => static function (object $section) use (&$calls): iterable {
            $calls++;
            if ($section->id !== 1) {
                throw new RuntimeException('Unexpected section.');
            }
            yield ['slug' => 'installation'];
            yield (object)['slug' => 'configuration', 'modified' => '2026-01-15', 'sitemap_priority' => 0];
            yield ['slug' => 'private', 'is_indexable' => false];
            yield ['slug' => 'hidden', 'is_in_sitemap' => false];
            yield ['slug' => 'disabled', 'is_enabled' => false];
            yield ['slug' => '../private'];
            yield ['slug' => 'occupied'];
        },
    ]);

    $section = (object)[
        'id' => 1, 'is_enabled' => true, 'slug' => 'docs', 'controller' => 'SitemapSmoke', 'prefix' => null,
        'action' => null, 'item_suffix' => '-page', 'is_indexable' => true,
        'is_in_sitemap' => true, 'created' => null, 'modified' => null,
    ];
    $child = (object)[
        'id' => 2, 'is_enabled' => true, 'slug' => 'occupied-page', 'controller' => null, 'prefix' => null,
        'action' => null, 'is_indexable' => true, 'is_in_sitemap' => true,
        'created' => null, 'modified' => null,
    ];
    $service = new SitemapService();
    $entries = new ReflectionMethod($service, 'sectionEntries');
    $collect = static fn () => iterator_to_array($entries->invoke($service, [0 => [$section], 1 => [$child]], [], ['monthly', '0.5']), false);
    $expected = [
        ['/docs/', null, 'monthly', '0.5'],
        ['/docs/installation-page', null, 'monthly', '0.5'],
        ['/docs/configuration-page', '2026-01-15', 'monthly', '0'],
        ['/docs/occupied-page/', null, 'monthly', '0.5'],
    ];
    if ($collect() !== $expected || $calls !== 1) {
        throw new RuntimeException('Unexpected provider entries.');
    }
    $child->is_enabled = false;
    if ($collect() !== array_slice($expected, 0, 3) || $calls !== 2) {
        throw new RuntimeException('Disabled child must reserve slug without appearing in Sitemap.');
    }
    $child->is_enabled = true;
    $section->is_indexable = false;
    if ($collect() !== [$expected[3]] || $calls !== 2) {
        throw new RuntimeException('Non-indexable section called the provider.');
    }
    $section->is_indexable = true;
    $section->is_in_sitemap = false;
    if ($collect() !== [$expected[3]] || $calls !== 2) {
        throw new RuntimeException('Excluded section called the provider.');
    }
    $section->is_in_sitemap = true;
    $section->action = 'index';
    if ($collect() !== [$expected[0], $expected[3]] || $calls !== 2) {
        throw new RuntimeException('Explicit action called the provider.');
    }
    $section->action = null;
    Configure::write('CakeStart.Sitemap.providers', []);
    if ($collect() !== [$expected[0], $expected[3]]) {
        throw new RuntimeException('Unconfigured controller generated additional URLs.');
    }

    $reserved = (object)array_replace((array)$section, ['id' => 3, 'slug' => 'admin', 'controller' => null]);
    $descendant = (object)array_replace((array)$child, ['id' => 4, 'slug' => 'child']);
    $nested = (object)array_replace((array)$child, ['id' => 5, 'slug' => 'admin']);
    $urls = array_column(iterator_to_array($entries->invoke($service, [0 => [$section, $reserved], 1 => [$nested], 3 => [$descendant]], [], ['monthly', '0.5']), false), 0);
    if ($urls !== ['/docs/', '/docs/admin/']) {
        throw new RuntimeException('Reserved root leaked into Sitemap or nested admin was lost.');
    }
    echo "Sitemap provider smoke test passed.\n";
}
