# Administration

CakeStart stellt eine Bootstrap-Administrationsoberfläche mit gemeinsamen Formularen, Schaltflächen, Filtern, Modalfenstern und Sortierung bereit.

Die obere Navigation markiert den aktuellen Bereich. Sections und Layouts sind direkt erreichbar; Users bündelt Benutzer, Rollen und Berechtigungen, Tools enthält Sitemap, Help verlinkt Dokumentation und Fehlerberichte. Menüeinträge werden anhand der Routenberechtigungen gefiltert. Die Fußzeile zeigt die installierte CakeStart-Version aus `VERSION.txt`.

Die Administrations- und Login-Layouts verwenden ein eigenes blaues CS-Favicon (`webroot/img/admin-favicon.ico` im CakeStart-Plugin), unabhängig vom Favicon der öffentlichen Anwendung. Für das öffentliche Symbol ist die Anwendung verantwortlich. Das Admin-Stylesheet definiert `--cs-framework-accent: #d33c43` als CakePHP-inspirierten Akzent; die Navigationsleiste bleibt blau.

## Anwendungscontroller hinzufügen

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

Erstellen Sie `templates/Admin/Examples/index.php`. Registrieren Sie `admin.examples.index` unter Permissions. Registrieren Sie die Admin-Routen der Anwendung separat; siehe [Admin-Routen](routing.md#admin-routen). Der Basiscontroller stellt Authentifizierung, RBAC, Admin-View und -Layout sowie die Komponenten Modal und Action bereit. Gehören Datensätze zu Sections, verwenden Sie statt einer unabhängigen Liste die [Collection-Schnittstelle](collections.md).

## Gemeinsame Elemente

In einer Listenvorlage:

```php
<?= $this->element('CakeStart.btn/add') ?>
<?= $this->element('CakeStart.btn/edit', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.btn/delete', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.paginator') ?>
```

Verwenden Sie für gemeinsame SEO-Felder `CakeStart.admin/seo_fields` innerhalb eines an eine Entity gebundenen Formulars. Die gemeinsame Modal-Logik öffnet den Tab mit ungültigen Feldern.

## Modale Formulare

Links mit `data-cs-modal` öffnen ein Bootstrap-Modalfenster. Kennzeichnen Sie das Formular mit `data-cs-modal-form`. Geben Sie nach erfolgreichem Speichern Folgendes zurück:

```php
return $this->Modal->success(['action' => 'index']);
```

Rufen Sie bei Validierungsfehlern `$this->Modal->invalid()` auf und rendern Sie das Formular mit seinen Fehlern. Fehlgeschlagene Modal-Validierung liefert 422; ein erfolgreicher Vorgang liefert eine Weiterleitung. Normale Anfragen verwenden die gewöhnliche Weiterleitung.

## Status und Sortierung

Die Komponente Action bietet `toggle($table, $id, $field = 'is_enabled', $where = [])` und `priority($table, $where = [], $field = 'priority')`. Erzwingen Sie POST und begrenzen Sie Änderungen an Collections ausdrücklich:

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

Die flache Sortierung verwendet `data-cs-sortable`, `data-cs-sort-handle`, `tr[data-id]` und eine `data-action`-URL; der Paginator liefert den Seitenoffset. Die Products-Liste der Demo enthält ein vollständiges Beispiel. Die Sortierung verschachtelter Sections hat einen eigenen Endpunkt.

## Dashboard und Berechtigungen

Konfigurieren Sie Dashboard-Widgets unter [Konfiguration](configuration.md). Gemeinsame Schaltflächen berücksichtigen Routenberechtigungen; eigene Aktionen müssen dennoch Berechtigungen, Datensatzumfang und HTTP-Methoden prüfen. Siehe [Berechtigungen](permissions.md).
