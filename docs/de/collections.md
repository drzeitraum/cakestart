# Collections

Eine Collection verbindet gewöhnliche Anwendungsdatensätze, etwa Produkte oder Nachrichten, mit einer Section. CakeStart stellt Routing und Admin-Integration bereit; die Anwendung besitzt die Daten und das CRUD.

## 1. Modell und Section erstellen

Erstellen Sie eine Tabelle `products`, `ProductsTable` und die Entity `Product`. Nehmen Sie für den folgenden Controller `section_id`, `slug`, `title`, `is_enabled`, `meta_title`, `meta_description` und `is_indexable` auf. Ergänzen Sie `priority` für die Sortierung; Sitemap-Felder siehe [SEO](seo.md). Erstellen Sie eine Section namens Catalog mit Controller `Products`, leerer Action und leerem Prefix sowie optionalem Suffix `.html`.

## 2. Öffentlicher Controller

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

Erstellen Sie wie gewohnt `templates/Products/index.php` und `view.php`. Der Section-Kontext wird in der Anfrage bereitgestellt; begrenzen Sie Abfragen auf dessen ID.

## 3. Admin-Controller

`src/Controller/Admin/ProductsController.php` (minimale Liste):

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

Registrieren Sie die Berechtigungen und Routen der Anwendungsaktionen (siehe [Berechtigungen](permissions.md) und [Routing](routing.md)). Öffnen Sie den Products-Tab in Sections. Der Basiscontroller liefert `$this->section`, `$collectionQuery` und den Arbeitsbereich; die Listenansicht muss nur Datensätze und Filter rendern. Der Kontext erfordert `section_id` und `from=sections` in der URL. Unabhängige Admin-Controller benötigen die Collection-Schnittstelle nicht.

`COLLECTION_TABLE` ermöglicht Zählungen und kaskadierendes Löschen. Alle Collection-Abfragen und Änderungen müssen ausdrücklich durch `section_id` begrenzt werden; weisen Sie beim Anlegen die zugehörige ID zu. Verwenden Sie dieselbe Datenbankverbindung wie Sections. Es gibt keine ACL pro Section.

## Abfrage-Helper

| Methode | Ergebnis |
| --- | --- |
| `q($key)` | Bereinigter String oder null |
| `q($key, 'int')` | Positive Ganzzahl oder null |
| `q($key, 'bool')` | 0/1 als false/true oder null |
| `q($key, 'number')` | Endliche nichtnegative Zahl oder null |
| `q($key, 'like')` | `%value%` oder null |
| `af($conditions)` | Entfernt null und leere Strings, behält 0 und false |

Array-Abfragewerte in `q()` liefern HTTP 400. LIKE-Platzhalter bleiben wirksam. Verwenden Sie bei GET-Formularen `valueSources => ['query']`; behalten Sie `section_id` und `from` in Links und Formularen bei.

## Öffentliche Links

```php
$url = $this->Collection->url($product);
$path = $this->Collection->url($product, false);
```

Laden Sie `CakeStart.Collection` in einer eigenen View. Verwenden Sie im Backend `$this->fetchTable('CakeStart.Sections')->itemUrl($product)`. Der Helper liefert null, wenn die Entity oder ihre Section nicht veröffentlicht werden kann, auch bei Slug-Konflikten. Absolute URLs benötigen eine Website-Origin.

Eine untergeordnete Section reserviert ihr URL-Segment auch im deaktivierten Zustand. Bei einer Kollision liefert die URL des Collection-Datensatzes 404, solange die Section deaktiviert ist; `itemUrl()` liefert null und die Sitemap lässt den kollidierenden Datensatz aus. Verwenden Sie einen anderen Slug oder ein Suffix wie `.html`. Dies gilt mit und ohne Lokalisierung.

## Datensätze bearbeiten und verschieben

Eine Änderung des Section-Controllers erhält alte Datensätze als inaktive Collection. Bestehende Datensätze können bearbeitet oder gelöscht werden, aber Hinzufügen, Umschalten und Sortieren erfordern die aktive Collection. `$collectionActive` steht in Views zur Verfügung.

Um Verschiebungen zu erlauben, verhindern Sie Mass Assignment von `section_id`, begrenzen Sie die Entity-Abfrage auf die aktuelle Section und validieren Sie das Ziel vor dem Speichern:

```php
$sectionOptions = $this->collectionSectionOptions();
if ($this->moveCollectionItem($entity) && $table->save($entity)) {
    return $this->Modal->success($this->collectionReturnUrl(true));
}
```

Übergeben Sie `$sectionOptions` an ein Section-Auswahlfeld. Es werden nur kompatible Ziele angeboten. `collectionReturnUrl()` führt zu Settings zurück, wenn der letzte inaktive Datensatz entfernt wurde; `true` setzt die Seitennummerierung zurück.

Verwenden Sie [Admin](admin.md) für gemeinsame CRUD-Bedienelemente. Products und News der Demo enthalten vollständige Beispiele. Halten Sie registrierte Controller verfügbar, bis ihre Datensätze entfernt oder migriert wurden: Beim Löschen einer Section werden alle registrierten Collections einschließlich inaktiver Datensätze kaskadierend gelöscht.
