# Developer API

CakeStart exposes a small, typed PHP API in Section templates and layouts via `$this->CakeStart`. It returns data, not HTML, so the application controls all markup. No extra service configuration or HTTP API is required. This API is available in the RC3 development build, not the public RC1 package.

## Navigation and breadcrumbs

| Method | Returns |
| --- | --- |
| `navigation(?int $parentId = null): array` | Main menu, or direct menu children of the given Section. |
| `breadcrumbs(): array` | Full breadcrumb trail, including the current page; entries contain `current`. |

The helper is loaded automatically in application templates dispatched by a Section (for example `templates/Documentation/index.php`) and in Section layouts. No manual registration is required.

```php
<?php foreach ($this->CakeStart->navigation() as $item): ?>
    <a href="<?= h($item['url']) ?>"<?= $item['current'] ? ' aria-current="page"' : '' ?>>
        <?= h($item['name']) ?>
    </a>
<?php endforeach; ?>
```

Each menu entry contains `id`, `name`, `url`, `section` (the Section entity), `active` (the current Section or a breadcrumb ancestor other than Home) and `current` (the current Section, including its collection detail pages). Only reachable, enabled menu pages in the current language are included. Pass a parent ID, e.g. `navigation(12)`, to render its direct children. The main menu uses the language root and includes Home only if it is in the menu.

### Breadcrumbs

```php
<?php foreach ($this->CakeStart->breadcrumbs() as $crumb): ?>
    <?php if ($crumb['current']): ?>
        <span aria-current="page"><?= h($crumb['title']) ?></span>
    <?php else: ?>
        <a href="<?= h($crumb['url']) ?>"><?= h($crumb['title']) ?></a>
    <?php endif; ?>
<?php endforeach; ?>
```

Entries contain `id` (null for a resource), `title`, `url` and `current` (boolean). Exactly the last entry has `current = true`. For resource pages the controller can provide `pageBreadcrumb`; otherwise its explicit `pageMeta.title` or the last route argument is used. Section links retain their trailing slash; resource links follow the configured suffix. On multilingual sites, the root breadcrumb uses the translated `Home` label from the `cake_start` gettext domain. Single-language sites retain the configured Home Section name.

## Sections and URLs

| Method | Returns |
| --- | --- |
| `section(): ?Section` | Current Section entity. |
| `homeUrl(): ?string` | Home URL of the current language. |
| `sectionUrl(int $id): ?string` | Public URL of a reachable Section in the current language, including non-menu pages. |

`section()` returns the containing Section even on a resource detail page. Use `sectionUrl()` for reachable Sections, including those hidden from the menu.

```php
$section = $this->CakeStart->section();
$home = $this->CakeStart->homeUrl();
$url = $section ? $this->CakeStart->sectionUrl((int)$section->id) : null;
```

## Languages and localization

| Method | Returns |
| --- | --- |
| `locale(): ?string` | Effective language code. |
| `languages(): array` | Published language links keyed by locale; values contain label, url and current. |

Language links are keyed by locale and contain `label`, `url` and `current`. A language without a published equivalent links to its home page. A single-language site returns an empty array.

```php
<?php
$locale = $this->CakeStart->locale();
$links = $this->CakeStart->languages();
?>
<?php foreach ($links as $language => $link): ?>
    <a lang="<?= h($language) ?>" href="<?= h($link['url']) ?>"<?= $link['current'] ? ' aria-current="true"' : '' ?>>
        <?= h($link['label']) ?>
    </a>
<?php endforeach; ?>
```

## SEO metadata

| Method | Returns |
| --- | --- |
| `meta(): array` | Resolved page metadata: title, description, keywords, canonical and optional hreflang. |

The controller may set `pageMeta` before rendering. The helper resolves the same metadata as the Section layout, including the canonical URL and eligible hreflang links. Missing values may be null. Error pages have no canonical; noindex pages have no hreflang.

```php
$meta = $this->CakeStart->meta();
$title = $meta['title'] ?? '';
$description = $meta['description'] ?? '';
$canonical = $meta['canonical'] ?? null;
$alternates = $meta['hreflang'] ?? [];
```

## Cells

| Method | Returns |
| --- | --- |
| `cells(): array` | Enabled Cell configuration entities for the current page; not rendered HTML. |

Use the active Cell configuration entities to inspect the page configuration. This method does not render HTML. An empty array means no Cells are provided for this page.

```php
$cells = $this->CakeStart->cells();
foreach ($cells as $cell) {
    debug($cell);
}
```

## Collection items

| Method | Returns |
| --- | --- |
| `itemUrl(EntityInterface $item, bool $full = false): ?string` | Collection item URL via the existing Collection helper; true returns an absolute URL. |

Pass an existing collection entity from the controller. An unavailable item returns null; pass `true` for an absolute URL.

```php
$url = $this->CakeStart->itemUrl($article);
$absoluteUrl = $this->CakeStart->itemUrl($article, true);
```

## Usage and scope

URLs returned by the helper include the application base path. Use `h()` for HTML output; do not rebuild paths or add slashes manually. Missing or unavailable Sections return null from `sectionUrl()`. The language links are the core links, before any application-specific visibility filter. The API reads the existing resolved context; no additional navigation query is needed when localization is enabled. Single-language sites lazily load the reachable tree once per helper.

All ten methods are available in Section-dispatched application templates and Section layouts. Metadata and translations supplied by the controller before rendering are included. A later response change (for example by middleware) may affect the final layout. Controller and Cell APIs are not provided yet. Existing layout variables and CollectionHelper remain supported. For rendered content use the existing `$content` variable.

## IDE autocomplete

Use the type annotation below in a template, or add `@property \CakeStart\View\Helper\CakeStartHelper $CakeStart` to your AppView class.

```php
/** @var \CakeStart\View\Helper\CakeStartHelper $cms */
$cms = $this->CakeStart;
$section = $cms->section();
```
