# Database

CakeStart tables use the `cs_` prefix. Application tables, such as `products`, use their own names and migrations.

| Table | ORM alias / purpose |
| --- | --- |
| `cs_sections` | `CakeStart.Sections` — page tree |
| `cs_section_cells` | `CakeStart.SectionCells` — content blocks |
| `cs_layouts` | `CakeStart.Layouts` — Layout hierarchy |
| `cs_users` | `CakeStart.Users` — accounts |
| `cs_sessions` | `CakeStart.Sessions` — sessions |
| `cs_login_attempts` | Login rate-limit buckets |
| `cs_roles` | `CakeStart.Roles` — roles |
| `cs_permissions` | `CakeStart.Permissions` — permission catalog |
| `cs_roles_permissions` | Role permissions |
| `cs_users_permissions` | Individual overrides |

## Relationships

```text
Sections.parent_id → Sections.id
Sections.layout_id → Layouts.id
SectionCells.section_id → Sections.id
Layouts.parent_id → Layouts.id
Users.role_id → Roles.id
Products.section_id → Sections.id
```

Products is an example of an application table. A Section slug is unique among siblings through ORM rules, not a database unique constraint. Collection tables define their own validation and slug uniqueness.

## Migrations and deletion

Use `bin/cake cakestart install` to install the core schema and initial data. Do not apply initial migrations over existing manually created CMS tables without reconciling migration history.

CakeStart uses ORM associations and callbacks for cascading content deletion. Delete Sections through `delete()` or `deleteOrFail()` on the Table: children, Cells and registered Collection records are deleted together. Registered tables must use the same connection for atomic deletion. Direct SQL and `deleteAll()` bypass these callbacks and validation rules.

Do not distribute populated account, session or login-attempt tables. For the full schema see `config/Migrations/20261126000000_InitialCakeStartSchema.php`; for example application tables see the demo migrations.

In the working version after RC1, migration `20261206020000_AddSectionLocalizationFields` adds nullable `locale`, `page_type` (default `regular`), and nullable `translation_parent_id`. The source reference has a foreign key with `ON DELETE SET NULL`; it is not a tree parent. The migration assigns the legacy root Home and 404 their respective roles.
