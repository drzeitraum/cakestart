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

The tree supports reordering and moving branches. `is_enabled` controls public availability; `is_in_menu` controls navigation visibility. Disabled ancestors make their descendants unavailable. Changing paths does not create redirects automatically.

The root `home` Section represents `/`; root `404` supplies the error page. These nodes cannot be deleted, disabled, reparented or renamed by slug through normal Admin/ORM operations.

Deleting a Section also deletes its children, Cells and registered Collection records, including inactive records. See [Database](database.md).
