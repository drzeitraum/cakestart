# Layouts

A Layout wraps Section content in a frontend template. Layouts can inherit from other Layouts.

## Create a Layout

Create an element in the application, for example `templates/element/layouts/page.php`:

```php
<main class="page">
    <?= $content ?>
</main>
```

In Admin → Layouts, create a Layout named Page with template `page`. Select it in the Section settings. The template dropdown lists existing layout elements, including nested elements such as `shop/item`. Missing templates are rejected.

## Inheritance

Set Default as the parent of Page:

```text
Default [default]
└── Page [page]
```

CakeStart renders the Section and its Cells, wraps the result in `page.php`, then wraps it in `default.php`. The outer element can contain the HTML document, header, navigation and footer.

Each element receives `$section`, `$navigation`, `$breadcrumbs` and `$content`. `$pageMeta` supplies the page metadata for the host to render (see [SEO](seo.md)). Escape text values; `$content` is rendered HTML.

Circular inheritance is rejected. A Layout cannot be deleted while Sections or child Layouts reference it.

For navigation, breadcrumbs and page metadata, use the [Developer API](api.md). Existing layout variables remain supported.
