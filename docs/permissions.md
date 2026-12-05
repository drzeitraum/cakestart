# Permissions (RBAC)

Each user has one role. The system role `admin` grants full access. Other enabled users with enabled roles receive permissions from their role and individual overrides.

## Grant access

In Admin → Permissions, create a permission code for each protected action. For example:

```text
admin.cakestart.sections.index
admin.products.index
admin.products.edit
admin.products.delete
```

Use type `url` for routes and `ui` for explicit capability checks. Route codes combine prefix, plugin, controller and action (lowercase, separated by dots; empty parts omitted).

Assign the permission to a role or an individual user. `all` grants access, `none` denies access. No individual row means inherit the role. Disabled or missing catalog permissions deny non-admin access.

## Check access in code

Controllers extending the CakeStart Admin base get automatic route checks in `beforeFilter()`. Call the parent callback if overriding it. For an explicit check:

```php
use CakeStart\Service\Permission\PermissionService;

$permissions = new PermissionService();
$allowed = $permissions->can($userId, 'admin.products.edit');
```

In a view:

```php
<?php if ($this->Permission->canRoute([
    'prefix' => 'Admin', 'plugin' => null,
    'controller' => 'Products', 'action' => 'edit',
])) { ?>
    <?= $this->element('CakeStart.btn/edit', ['url' => [$product->id]]) ?>
<?php } ?>
```

Specify `plugin => null` for host routes when the current request belongs to CakeStart. The helper also provides `can()`, `scope()` and `isAdmin()`. Hidden buttons are not a security check.

## Section permissions

| Code after `admin.cakestart.` | Type | Access |
| --- | --- | --- |
| `sections.index` | url | Workspace |
| `sections.edit` | url | Structural settings |
| `sections.editcontent` | ui | Content |
| `sections.editseo` | ui | SEO |
| `tools.sitemap` | url | Sitemap status |
| `tools.generatesitemap` | url | Generate Sitemap |

Collection and Cell actions have separate permissions. There is no per-Section ACL. Section deletion cascades to associated records; grant it only to trusted users. Users/Roles/Permissions administration is administrator-only. See [Security](security.md).
