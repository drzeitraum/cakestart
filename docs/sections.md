# Sections

A Section is a node in the site tree. Its slug is a URL segment, not a full path.

## Create a page

In Admin → Sections, add a Section with these settings:

| Field | Example |
| --- | --- |
| Name | About |
| Slug | about |
| Layout | Default |
| Controller / Action / Prefix | Empty |
| Content | `<h1>About us</h1>` |

The page is available at `/about/`. Add children to create URLs such as `/services/seo/`. Slugs must be unique among siblings. A matching child has priority over controller arguments.

## Connect a controller

For a catalog, create a Section with `controller = Products`, an empty `action` and `item_suffix = .html`.

```text
/catalog/             → ProductsController::index()
/catalog/laptop.html  → ProductsController::view('laptop')
```

Set `action` explicitly to call a specific action with remaining path arguments. Set `prefix` to target a prefixed host controller. See [Routing](routing.md) and [Collections](collections.md).

## Manage a Section

- Settings: parent, name, slug, Layout, controller and content.
- Cells: add or reorder content blocks.
- SEO: metadata, indexing and Sitemap settings.
- Collection: application records, if a Collection is connected.

When a section is selected, its ancestor path and immediate children are expanded. Other branches load their immediate children only on first expansion. This tree behavior is available in the working version after RC1.

The tree supports reordering and moving branches. `is_enabled` controls public availability; `is_in_menu` controls navigation visibility. Disabled ancestors make their descendants unavailable. Changing paths does not create redirects automatically.

The root `home` Section represents `/`; root `404` supplies the error page. These nodes cannot be deleted, disabled, reparented or renamed by slug through normal Admin/ORM operations.

Deleting a Section also deletes its children, Cells and registered Collection records, including inactive records. See [Database](database.md).

## Copy sections

This feature is available in the working version after RC1.

Use the Copy section button in the selected section header. Choose a destination parent, name and slug. Select **Include subsections** to copy the entire branch. The copy has new IDs, retains its settings, content, SEO and Cells, and starts disabled. Collection records and uploaded files are not duplicated; existing references in content and Cell parameters remain unchanged. Review those references before publishing. The entire copy is rolled back if any save fails.

## Language metadata (development status)

In the working version after RC1, enabling `Localization.enabled` adds three Settings fields: `locale` (Language), `page_type` (Regular page, Home page, 404), and `translation_parent_id` (Translation source ID). An empty language uses the nearest explicit ancestor language or the configured default. The optional source ID refers to an original Section, not to the tree parent. Ordinary section copying does not copy these three fields.

When localization is enabled, **Copy as translation** selects a different destination language. The copied root explicitly uses that language and its children inherit it. Page types are retained; each copy points directly to the existing original (or the source itself if it is an original). Translation copies start disabled, noindex and excluded from Sitemap. The source branch must use one language, and existing translations in the target language are rejected. Content, links and Cells still need review and translation; collection records are not copied.

With localization enabled, each language can have at most one Home and one 404 (including disabled sections). Home must be at the root. A language branch such as `de` is itself its Home; its descendants inherit the language unless explicitly overridden. Only reachable enabled sections participate in public navigation and error-page selection. An unknown path uses the 404 of the last resolved language, falling back to the default language if necessary. Error pages return HTTP 404 and are excluded from indexing and the Sitemap.

Set the same original Section as the translation source of each equivalent page. Links must be direct; an original can be disabled. Only reachable, enabled translations of the same page type are considered, and ambiguous languages are omitted. The application layout can render `languageLinks` and `pageMeta['hreflang']`. Adapt application links and content before publishing. Automatic content inheritance is not implemented.

The root slug `admin` is reserved for the CMS administration routes. It cannot be used for a root Section; nested slugs such as `/about/admin/` remain valid. Existing conflicting root sections and their descendants are excluded from public URLs, navigation and Sitemap; rename or move the conflicting section in the administration interface. Disabled ancestors also exclude their descendants from the legacy `$navigation` list.
