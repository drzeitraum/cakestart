# База данных

Таблицы CakeStart имеют префикс `cs_`. Таблицы приложения, например `products`, используют собственные названия и миграции.

| Таблица | ORM alias / назначение |
| --- | --- |
| `cs_sections` | `CakeStart.Sections` — дерево страниц |
| `cs_section_cells` | `CakeStart.SectionCells` — блоки содержимого |
| `cs_layouts` | `CakeStart.Layouts` — иерархия макетов |
| `cs_users` | `CakeStart.Users` — аккаунты |
| `cs_sessions` | `CakeStart.Sessions` — сессии |
| `cs_login_attempts` | Счётчики попыток входа |
| `cs_roles` | `CakeStart.Roles` — роли |
| `cs_permissions` | `CakeStart.Permissions` — каталог разрешений |
| `cs_roles_permissions` | Разрешения ролей |
| `cs_users_permissions` | Индивидуальные переопределения |

## Связи

```text
Sections.parent_id → Sections.id
Sections.layout_id → Layouts.id
SectionCells.section_id → Sections.id
Layouts.parent_id → Layouts.id
Users.role_id → Roles.id
Products.section_id → Sections.id
```

Products — пример таблицы приложения. Уникальность slug среди соседних разделов проверяется правилами ORM, а не уникальным индексом БД. Таблицы коллекций определяют собственную валидацию и уникальность slug.

## Миграции и удаление

Используйте `bin/cake cakestart install` для установки схемы ядра и начальных данных. Не запускайте начальные миграции поверх вручную созданных таблиц CMS без согласования истории миграций.

CakeStart использует связи ORM и callbacks для каскадного удаления контента. Удаляйте разделы через `delete()` или `deleteOrFail()` объекта Table: дочерние разделы, Cells и записи зарегистрированных коллекций удаляются вместе. Для атомарного удаления таблицы должны использовать одно подключение. Прямой SQL и `deleteAll()` обходят эти callbacks и правила валидации.

Не распространяйте заполненные таблицы аккаунтов, сессий и попыток входа. Полная схема находится в `config/Migrations/20261126000000_InitialCakeStartSchema.php`, примеры таблиц приложения — в миграциях демо.

В рабочей версии после RC1 миграция `20261206020000_AddSectionLocalizationFields` добавляет nullable-поля `locale`, `translation_parent_id` и `page_type` (по умолчанию `regular`). Внешний ключ источника использует `ON DELETE SET NULL`; это не родитель в дереве. Миграция назначает типы существующим корневым Home и 404.
