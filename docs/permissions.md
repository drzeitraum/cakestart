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
| `sections.copy` | url | Copy sections and branches |
| `tools.sitemap` | url | Sitemap status |
| `tools.generatesitemap` | url | Generate Sitemap |

Collection and Cell actions have separate permissions. There is no per-Section ACL. Section deletion cascades to associated records; grant it only to trusted users. See [Security](security.md).

Copying also requires `sections.add`, `sections.editcontent`, `sections.editseo` and `sectioncells.add`. The migration registers the copy permission without granting it to existing roles.

## Read-only access to RBAC

This feature is available in the working version after RC1.

The following `url` permissions enable non-admin inspection (GET/HEAD only):

| Code after `admin.cakestart.` | Access |
| --- | --- |
| `users.index` | User list |
| `users.permissions` | Individual permission assignments |
| `roles.index` | Role list |
| `roles.view` | Role permission assignments |
| `permissions.index` | Permission catalog |

Grant only the needed routes. The migration registers these permissions without granting them to existing roles. Account editing, password and login-key changes, permission changes and all writes remain administrator-only, even if a matching write route is added to the catalog. Action columns and editing controls are hidden for non-admin readers. The account list and assignment view do not select password hashes or login keys.

Use a separate `ui` permission for optional presentation (for example, `admin.products.index.actions`), with `$this->Permission->can('admin.products.index.actions')` around the table header and cells. Always check actual action routes separately; UI checks do not authorize requests.
