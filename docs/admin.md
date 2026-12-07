# Admin

CakeStart provides a Bootstrap administration interface with shared forms, buttons, filters, modals and ordering.

The top bar highlights the current area. Sections and Layouts remain direct links; Users groups Users, Roles and Permissions, Tools contains Sitemap, and Help links to documentation and issue reporting. Menu entries are filtered by route permissions. The footer reads the installed CakeStart version from `VERSION.txt`.

The administration and login layouts use the plugin’s own blue CS favicon (`webroot/img/admin-favicon.ico` inside CakeStart), independently of the public application favicon. The application remains responsible for its public icon. The admin stylesheet defines `--cs-framework-accent: #d33c43` for the CakePHP-inspired accent; the navigation bar remains blue.

## Add an application controller

`src/Controller/Admin/ExamplesController.php`:

```php
<?php
namespace App\Controller\Admin;

use CakeStart\Controller\Admin\AppController;

class ExamplesController extends AppController
{
    public function index(): void
    {
        $examples = $this->paginate($this->fetchTable('Examples')->find());
        $this->set(compact('examples'));
    }
}
```

Create `templates/Admin/Examples/index.php`. Register `admin.examples.index` in Permissions. Register application Admin routes separately; see [Admin routes](routing.md#admin-routes). The base controller provides authentication, RBAC, Admin View/layout, Modal and Action components. If records belong to Sections, use the [Collection interface](collections.md) instead of an independent list.

## Shared elements

In a list template:

```php
<?= $this->element('CakeStart.btn/add') ?>
<?= $this->element('CakeStart.btn/edit', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.btn/delete', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.paginator') ?>
```

For shared SEO fields, use `CakeStart.admin/seo_fields` inside an entity-bound form. Shared modal logic opens the tab with invalid fields.

## Modal forms

Links with `data-cs-modal` open a Bootstrap modal. Mark the form with `data-cs-modal-form`. After successful saving, return:

```php
return $this->Modal->success(['action' => 'index']);
```

On validation failure call `$this->Modal->invalid()` and render the form with its errors. Modal validation returns 422; successful submission supplies a redirect. Normal requests use the regular redirect.

## Status and ordering

The Action component provides `toggle($table, $id, $field = 'is_enabled', $where = [])` and `priority($table, $where = [], $field = 'priority')`. Enforce POST and pass an explicit scope for Collection mutations:

```php
public function toggle(int $id)
{
    $this->request->allowMethod(['post']);
    if (!$this->Action->toggle('Products', $id, 'is_enabled', ['section_id' => $this->section->id])) {
        return $this->response->withStatus(422);
    }
    return $this->response->withStatus(204);
}
```

Flat sorting uses `data-cs-sortable`, `data-cs-sort-handle`, `tr[data-id]` and a `data-action` URL; the paginator supplies the page offset. Use the demo Products list as a complete example. Nested Section sorting has its own endpoint.

## Dashboard and permissions

Configure Dashboard widgets in [Configuration](configuration.md). Shared buttons respect route permissions, but custom actions must still enforce authorization, record scope and HTTP methods. See [Permissions](permissions.md).
