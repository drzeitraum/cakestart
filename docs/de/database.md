# Datenbank

CakeStart-Tabellen verwenden das Präfix `cs_`. Anwendungstabellen wie `products` verwenden eigene Namen und Migrationen.

| Tabelle | ORM-Alias / Zweck |
| --- | --- |
| `cs_sections` | `CakeStart.Sections` — Seitenbaum |
| `cs_section_cells` | `CakeStart.SectionCells` — Inhaltsblöcke |
| `cs_layouts` | `CakeStart.Layouts` — Layout-Hierarchie |
| `cs_users` | `CakeStart.Users` — Konten |
| `cs_sessions` | `CakeStart.Sessions` — Sitzungen |
| `cs_login_attempts` | Zähler der Login-Versuchslimitierung |
| `cs_roles` | `CakeStart.Roles` — Rollen |
| `cs_permissions` | `CakeStart.Permissions` — Berechtigungskatalog |
| `cs_roles_permissions` | Rollenberechtigungen |
| `cs_users_permissions` | Individuelle Überschreibungen |

## Beziehungen

```text
Sections.parent_id → Sections.id
Sections.layout_id → Layouts.id
SectionCells.section_id → Sections.id
Layouts.parent_id → Layouts.id
Users.role_id → Roles.id
Products.section_id → Sections.id
```

Products ist ein Beispiel einer Anwendungstabelle. Der Slug einer Section ist unter Geschwistern durch ORM-Regeln eindeutig, nicht durch einen Unique Constraint der Datenbank. Collection-Tabellen definieren eigene Validierung und Slug-Eindeutigkeit.

## Migrationen und Löschen

Verwenden Sie `bin/cake cakestart install`, um das Core-Schema und die Anfangsdaten zu installieren. Wenden Sie Initialmigrationen nicht auf vorhandene manuell erstellte CMS-Tabellen an, ohne die Migrationshistorie abzugleichen.

CakeStart verwendet ORM-Assoziationen und Callbacks für das kaskadierende Löschen von Inhalten. Löschen Sie Sections über `delete()` oder `deleteOrFail()` der Table: Kinder, Cells und registrierte Collection-Datensätze werden gemeinsam gelöscht. Registrierte Tabellen müssen für atomares Löschen dieselbe Verbindung verwenden. Direktes SQL und `deleteAll()` umgehen diese Callbacks und Validierungsregeln.

Verteilen Sie keine befüllten Konto-, Sitzungs- oder Login-Versuchstabellen. Das vollständige Schema steht in `config/Migrations/20261126000000_InitialCakeStartSchema.php`; beispielhafte Anwendungstabellen finden Sie in den Demo-Migrationen.

In der Arbeitsversion nach RC1 ergänzt die Migration `20261206020000_AddSectionLocalizationFields` die optionalen Felder `locale` und `translation_parent_id` sowie `page_type` (Standard `regular`). Der Quellverweis hat einen Fremdschlüssel mit `ON DELETE SET NULL`; er ist kein Baum-Elternknoten. Die Migration weist den bisherigen Root-Sections Home und 404 ihre Rollen zu.
