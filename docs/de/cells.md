# Section Cells

Cells sind wiederverwendbare Seitenblöcke, die mit der normalen CakePHP-Cell-API implementiert werden.

## Block erstellen

Erstellen Sie in der Anwendung `src/View/Cell/HeroCell.php`:

```php
<?php
namespace App\View\Cell;

use Cake\View\Cell;

class HeroCell extends Cell
{
    public function display(string $title, string $text = ''): void
    {
        $this->set(compact('title', 'text'));
    }
}
```

Erstellen Sie `templates/cell/Hero/display.php`:

```php
<h2><?= h($title) ?></h2>
<p><?= h($text) ?></p>
```

Öffnen Sie eine Section → Cells → Add. Wählen Sie `Hero`, Aktion `display`, Vorlage `display` und geben Sie Titel und Text ein. CakeStart ermittelt die Parameter anhand der Methodensignatur.

## Parameter und Vorlagen

Neue Parameterwerte werden als benanntes JSON gespeichert:

```json
{"title": "Welcome", "text": "Our website"}
```

Unterstützte Admin-Parametertypen: string, int, float und bool. Optionale Werte können PHP-Standardwerte verwenden. Cells ohne Parameter werden unterstützt. Das Umbenennen von Parametern oder Hinzufügen erforderlicher Parameter kann eine Aktualisierung gespeicherter Konfigurationen verlangen. Ältere positionale Arrays müssen vor dem Umsortieren der Argumente migriert werden.

Fügen Sie alternative Vorlagen unter `templates/cell/Hero/` hinzu, um die Darstellung ohne Änderung der Cell-Klasse anzupassen. Aktive Cells werden nach Priorität nach dem Hauptinhalt und vor dem Layout gerendert. Auf Detailseiten von Ressourcen werden sie übersprungen.

Stellen Sie nur vertrauenswürdige Cell-Methoden bereit: Redakteure können deren Aufruf konfigurieren.
