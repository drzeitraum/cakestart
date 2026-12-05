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

Frequency and priority inherit from record → Section → parent Sections → configuration. Null means inherit; zero is a valid explicit priority. Optional record fields are `sitemap_changefreq` and `sitemap_priority`. `lastmod` uses available content timestamps; unknown dates are omitted. Large maps split at 50,000 URLs or 50 MiB. One output path represents one site origin.
