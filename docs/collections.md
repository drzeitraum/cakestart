# Collections

A Collection connects ordinary application records, such as products or news, to a Section. CakeStart provides routing and Admin integration; your application owns the data and CRUD.

## 1. Create the model and Section

Create a `products` table, `ProductsTable` and `Product` Entity. Include `section_id`, `slug`, `title`, `is_enabled`, `meta_title`, `meta_description` and `is_indexable` for the controller below. Add `priority` for its ordering; see [SEO](seo.md) for Sitemap fields. Add a Section named Catalog with Controller `Products`, empty Action and Prefix, and optional `.html` suffix.

## 2. Public controller

`src/Controller/ProductsController.php`:

```php
<?php
declare(strict_types=1);

namespace App\Controller;

class ProductsController extends AppController
{
    public function index(): void
    {
        $section = $this->getRequest()->getAttribute('section');
        $products = $this->fetchTable('Products')->find()
            ->where(['section_id' => $section->id, 'is_enabled' => true])
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])
            ->all()->toArray();

        $this->set(compact('section', 'products'));
    }

    public function view(string $slug): void
    {
        $section = $this->getRequest()->getAttribute('section');
        $product = $this->fetchTable('Products')->find()
            ->where(['section_id' => $section->id, 'slug' => $slug, 'is_enabled' => true])
            ->firstOrFail();

        $this->set('pageBreadcrumb', $product->title);
        $this->set('pageMeta', [
            'title' => $product->meta_title ?: $product->title,
            'description' => $product->meta_description ?: '',
            'is_indexable' => (bool)$product->is_indexable,
        ]);
        $this->set(compact('section', 'product'));
    }
}
```

Create `templates/Products/index.php` and `view.php` as usual. The Section context is supplied in the request; scope your queries by its ID.

## 3. Admin controller

`src/Controller/Admin/ProductsController.php` (minimal list):

```php
<?php
namespace App\Controller\Admin;

use CakeStart\Controller\Admin\AppController;
use CakeStart\Contract\SectionCollectionInterface;

class ProductsController extends AppController implements SectionCollectionInterface
{
    public const COLLECTION_TABLE = 'Products';

    public function index(): void
    {
        $products = $this->fetchTable('Products')->find()
            ->where(['section_id' => $this->section->id])
            ->where($this->af([
                'id' => $this->q('id', 'int'),
                'title LIKE' => $this->q('title', 'like'),
                'is_enabled' => $this->q('is_enabled', 'bool'),
            ]));

        $products = $this->paginate($products);
        $this->set(compact('products'));
    }
}
```

Register the host action permissions and routes (see [Permissions](permissions.md) and [Routing](routing.md)). Open the Products tab in Sections. The base controller supplies `$this->section`, `$collectionQuery` and the workspace; the list view need only render the records and filters. The context requires `section_id` and `from=sections` in the URL. Independent Admin controllers do not need the Collection interface.

`COLLECTION_TABLE` enables counts and cascading deletion. All Collection queries and mutations must be scoped explicitly by `section_id`; assign the owning ID on creation. Use the same database connection as Sections. There is no per-Section ACL.

## Query helpers

| Method | Result |
| --- | --- |
| `q($key)` | Trimmed string or null |
| `q($key, 'int')` | Positive integer or null |
| `q($key, 'bool')` | 0/1 as false/true, or null |
| `q($key, 'number')` | Finite nonnegative number or null |
| `q($key, 'like')` | `%value%` or null |
| `af($conditions)` | Drops null and empty strings, preserves zero and false |

Array query values passed to `q()` return HTTP 400. LIKE wildcards remain meaningful. For GET forms use `valueSources => ['query']`; preserve `section_id` and `from` in links and forms.

## Public links

```php
$url = $this->Collection->url($product);
$path = $this->Collection->url($product, false);
```

Load `CakeStart.Collection` in a custom View. In backend code use `$this->fetchTable('CakeStart.Sections')->itemUrl($product)`. The helper returns null if the entity or its Section cannot be published, including slug conflicts. Absolute URLs require a site origin.

A child Section reserves its URL segment even when disabled. A matching collection URL returns 404 while the child is disabled; `itemUrl()` returns null and Sitemap omits the conflicting item. Use a distinct slug or a suffix such as `.html` to avoid the collision. This applies with or without localization.

## Editing and moving records

Changing a Section's controller retains old records as an inactive Collection. Existing records can be edited/deleted, but add, toggle and sort require the active Collection. `$collectionActive` is available in views.

To allow moves, prevent mass assignment of `section_id`, scope the entity lookup to the current Section and validate the move before saving:

```php
$sectionOptions = $this->collectionSectionOptions();
if ($this->moveCollectionItem($entity) && $table->save($entity)) {
    return $this->Modal->success($this->collectionReturnUrl(true));
}
```

Pass `$sectionOptions` to a Section select field. Only compatible destinations are offered. `collectionReturnUrl()` returns to Settings if the final inactive record has gone; `true` resets pagination.

Use [Admin](admin.md) for shared CRUD controls. The demo Products and News contain complete working examples. Keep registered controllers available until their records are removed or migrated: deleting a Section cascades through all registered Collections, including inactive ones.
