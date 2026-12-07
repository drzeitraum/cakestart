# Berechtigungen (RBAC)

Jeder Benutzer hat eine Rolle. Die Systemrolle `admin` hat vollen Zugriff. Andere aktive Benutzer mit aktiven Rollen erhalten Rollenberechtigungen und individuelle Überschreibungen.

## Zugriff gewähren

Erstellen Sie unter Admin → Permissions für jede geschützte Aktion einen Berechtigungscode. Beispielsweise:

```text
admin.cakestart.sections.index
admin.products.index
admin.products.edit
admin.products.delete
```

Der Typ `url` dient Routen, `ui` ausdrücklichen Funktionsprüfungen. Der Routencode besteht aus Prefix, Plugin, Controller und Action (kleingeschrieben, durch Punkte getrennt, ohne leere Bestandteile).

Weisen Sie die Berechtigung einer Rolle oder einem Benutzer zu. `all` gewährt Zugriff, `none` verweigert ihn. Fehlt ein individueller Eintrag, gilt die Rollenregel. Deaktivierte oder fehlende Berechtigungen verweigern gewöhnlichen Benutzern den Zugriff.

## Zugriff im Code prüfen

Controller auf Basis der CakeStart-Admin-Basisklasse prüfen Routenberechtigungen automatisch in `beforeFilter()`. Rufen Sie beim Überschreiben die Elternmethode auf. Für eine ausdrückliche Prüfung:

```php
use CakeStart\Service\Permission\PermissionService;

$permissions = new PermissionService();
$allowed = $permissions->can($userId, 'admin.products.edit');
```

In einer View:

```php
<?php if ($this->Permission->canRoute([
    'prefix' => 'Admin', 'plugin' => null,
    'controller' => 'Products', 'action' => 'edit',
])) { ?>
    <?= $this->element('CakeStart.btn/edit', ['url' => [$product->id]]) ?>
<?php } ?>
```

Geben Sie `plugin => null` für Anwendungsrouten an, wenn die aktuelle Anfrage zu CakeStart gehört. Der Helper stellt auch `can()`, `scope()` und `isAdmin()` bereit. Verborgene Schaltflächen sind keine Sicherheitsprüfung.

## Section-Berechtigungen

| Code nach `admin.cakestart.` | Typ | Zugriff |
| --- | --- | --- |
| `sections.index` | url | Arbeitsbereich |
| `sections.edit` | url | Struktureinstellungen |
| `sections.editcontent` | ui | Inhalt |
| `sections.editseo` | ui | SEO |
| `sections.copy` | url | Sections und Zweige kopieren |
| `tools.sitemap` | url | Sitemap-Status |
| `tools.generatesitemap` | url | Sitemap erzeugen |

Collection- und Cell-Aktionen haben eigene Berechtigungen. Es gibt keine ACL pro Section. Section-Löschung löscht verknüpfte Datensätze kaskadierend; gewähren Sie diese Berechtigung nur vertrauenswürdigen Benutzern. Siehe [Sicherheit](security.md).

Zum Kopieren sind außerdem `sections.add`, `sections.editcontent`, `sections.editseo` und `sectioncells.add` erforderlich. Die Migration registriert die Berechtigung, ohne sie bestehenden Rollen zuzuweisen.

## Lesender Zugriff auf RBAC

Diese Funktion ist in der Arbeitsversion nach RC1 verfügbar.

Folgende `url`-Berechtigungen ermöglichen Nichtadministratoren die Einsicht (nur GET/HEAD):

| Code nach `admin.cakestart.` | Zugriff |
| --- | --- |
| `users.index` | Benutzerliste |
| `users.permissions` | Individuelle Berechtigungszuordnungen |
| `roles.index` | Rollenliste |
| `roles.view` | Rollenberechtigungszuordnungen |
| `permissions.index` | Berechtigungskatalog |

Gewähren Sie nur benötigte Routen. Die Migration registriert diese Berechtigungen, ohne sie bestehenden Rollen zuzuweisen. Kontobearbeitung, Passwort- und Login-Key-Änderungen, Berechtigungsänderungen und alle Schreibvorgänge bleiben Administratoren vorbehalten, auch wenn eine passende Schreibroute im Katalog hinzugefügt wird. Aktionsspalten und Bearbeitungselemente werden Nichtadministratoren mit Leserechten nicht angezeigt. Kontoliste und Zuordnungsansicht selektieren keine Passworthashes oder Login-Keys.

Verwenden Sie eine separate `ui`-Berechtigung für optionale Darstellung (zum Beispiel `admin.products.index.actions`), mit `$this->Permission->can('admin.products.index.actions')` um Tabellenüberschrift und Zellen. Prüfen Sie tatsächliche Aktionsrouten stets separat; UI-Prüfungen autorisieren keine Anfragen.
