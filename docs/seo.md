# SEO and Sitemap

## Page metadata

Edit a Section's SEO tab to set title, description, keywords and indexing options. A resource controller can supply record-specific metadata:

```php
$this->set('pageBreadcrumb', $product->title);
$this->set('pageMeta', [
    'title' => $product->meta_title ?: $product->title,
    'description' => $product->meta_description ?: '',
    'is_indexable' => (bool)$product->is_indexable,
]);
```

CakeStart resolves metadata and an absolute canonical URL. Set `App.fullBaseUrl` to the site's origin. The application Layout renders the tags, for example:

```php
<title><?= h($pageMeta['title']) ?></title>
<?php if (!empty($pageMeta['description'])) { ?>
    <meta name="description" content="<?= h($pageMeta['description']) ?>">
<?php } ?>
<?php if (!empty($pageMeta['canonical'])) { ?>
    <link rel="canonical" href="<?= h($pageMeta['canonical']) ?>">
<?php } ?>
```

Override `pageMeta['canonical']` with an HTTP(S) URL or root-relative path; `null` suppresses it. A non-indexable Section or record adds `X-Robots-Tag: noindex`. The application owns `webroot/robots.txt`. The demo blocks all crawling by default; review this file before launching an indexable site.

## Generate a Sitemap

Use Tools → Sitemap → Generate, or run from the application root:

```sh
bin/cake cakestart sitemap
```

The command writes `webroot/sitemap.xml`. If no site origin is configured, supply `--base-url https://example.com`. Generate periodically using cron, for example:

```cron
0 */12 * * * cd /path/to/my-site && bin/cake cakestart sitemap
```

Run as the application account with writable output and temporary directories. Ordinary HTTP requests and edits do not regenerate Sitemap.

## Include Collection records

For standard resource routing, the public controller needs `view()` and a matching Table with `section_id`, `slug`, `is_enabled`, `is_indexable` and `is_in_sitemap`. The generator scopes records to their Section. A custom `findSitemap($query, $section)` finder can define ownership instead. Existing flags still apply. The root 404 Section is excluded; disabled ancestors are not traversed.

Frequency and priority inherit from record → Section → parent Sections → configuration. Null means inherit; zero is a valid explicit priority. Optional record fields are `sitemap_changefreq` and `sitemap_priority`. `lastmod` uses available content timestamps; unknown dates are omitted. Large maps split at 50,000 URLs or 50 MiB. One output path represents one public site URL, including its mount path.

## Include non-database resources

This feature is available in the working version after RC1.

For a resource controller with `view($slug)` and no explicit Section action, register a provider in the application's `config/cakestart.php`:

```php
'Sitemap' => [
    'providers' => [
        'Documentation' => [\App\Service\DocumentationPages::class, 'sitemap'],
    ],
],
```

The callable receives the Section entity and returns an iterable of arrays or objects. For example, an application service can return:

```php
public static function sitemap(object $section): iterable
{
    yield ['slug' => 'installation'];
    yield ['slug' => 'configuration', 'modified' => '2026-01-15'];
}
```

Return only public, canonical, existing items with unique slugs. Optional fields: `created`, `modified`, `is_enabled`, `is_indexable`, `is_in_sitemap`, `sitemap_changefreq`, `sitemap_priority`. The three flags default to true when omitted. Unknown modification dates can be omitted. Section SEO flags, suffix, and child Section collision checks still apply. The provider replaces ORM discovery for that controller; unconfigured controllers retain their existing behavior. For prefixed controllers use keys such as `Public/Documentation`. Do not register private files.

For localized resources, a provider can resolve the effective language of its Section using `LocalizationService::localeFor($section)`. Return only items available in that language. The Sitemap uses the existing Section path; do not prepend a language prefix to item slugs.

## Language alternatives (working version after RC1)

With localization enabled, linked Section translations provide `pageMeta['hreflang']`, a map of language codes to absolute URLs. Render it in the layout:

```php
<?php foreach ($pageMeta['hreflang'] ?? [] as $language => $url): ?>
    <link rel="alternate" hreflang="<?= h($language) ?>" href="<?= h($url) ?>">
<?php endforeach; ?>
```

Only indexable, reachable equivalents are included, with a self-reference and at least two languages. Error pages, noindex responses and non-self-canonical pages emit no alternatives. For resource detail pages, the host controller must explicitly supply `pageMeta['translations']` as a map of language codes to `['url' => '/section/item', 'is_indexable' => true]`, including the current item. Verify actual availability, canonical URLs, language and reciprocity; do not infer resource identity from the Section alone. The request attribute `sectionTranslations` contains eligible Section group members (`section`, `url`, `is_indexable`). The view variable `languageLinks` can fall back to published language homes; such fallbacks are not hreflang equivalents.

## Installation in a subdirectory

For an application served at `https://example.com/cms/` using normal CakePHP URL rewriting, configure the public origin and the mount path separately in the application configuration. Keep `App.fullBaseUrl` free of the mount path. The HTTP login redirect, VisitorFlags token cleanup and Sitemap generation in Admin use the request base; CLI installation and Sitemap use `App.base`. `--base-url` overrides both values for Sitemap only. Configure the web server to serve the application at that path. The subdirectory setup still needs an end-to-end deployment test.

```php
'App' => [
    'fullBaseUrl' => 'https://example.com',
    'base' => '/cms',
],
```

```bash
bin/cake cakestart sitemap --base-url https://example.com/cms
```
