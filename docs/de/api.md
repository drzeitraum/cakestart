# Entwickler-API

CakeStart bietet in Section-Templates und -Layouts über `$this->CakeStart` eine kleine typisierte PHP-API. Sie liefert Daten statt HTML; das Markup bleibt unter Kontrolle der Anwendung. Keine zusätzliche Dienstkonfiguration oder HTTP-API erforderlich. Verfügbar im RC3-Entwicklungsstand, noch nicht im öffentlichen RC1-Paket.

## Navigation und Brotkrumennavigation

| Methode | Ergebnis |
| --- | --- |
| `navigation(?int $parentId = null): array` | Hauptmenü oder direkte Menüunterpunkte der angegebenen Section. |
| `breadcrumbs(): array` | Vollständiger Pfad bis zur aktuellen Seite; Einträge enthalten `current`. |

Der Helper wird automatisch in den von einer Section aufgerufenen Anwendungstemplates (z. B. `templates/Documentation/index.php`) und in Section-Layouts geladen. Keine manuelle Registrierung erforderlich.

```php
<?php foreach ($this->CakeStart->navigation() as $item): ?>
    <a href="<?= h($item['url']) ?>"<?= $item['current'] ? ' aria-current="page"' : '' ?>>
        <?= h($item['name']) ?>
    </a>
<?php endforeach; ?>
```

Jeder Menüeintrag enthält `id`, `name`, `url`, `section` (Section-Entity), `active` (aktuelle Section oder Breadcrumb-Vorfahr außer Home) und `current` (aktuelle Section, auch bei Collection-Details). Nur erreichbare, aktive Menüseiten der aktuellen Sprache werden berücksichtigt. Mit einer Eltern-ID, etwa `navigation(12)`, erhalten Sie direkte Menüunterpunkte. Das Hauptmenü verwendet die Sprachwurzel; Home erscheint nur mit gesetztem Menüflag.

### Brotkrumennavigation

```php
<?php foreach ($this->CakeStart->breadcrumbs() as $crumb): ?>
    <?php if ($crumb['current']): ?>
        <span aria-current="page"><?= h($crumb['title']) ?></span>
    <?php else: ?>
        <a href="<?= h($crumb['url']) ?>"><?= h($crumb['title']) ?></a>
    <?php endif; ?>
<?php endforeach; ?>
```

Einträge enthalten `id` (null für eine Ressource), `title`, `url` und `current` (boolesch). Nur der letzte Eintrag hat `current = true`. Für eine Ressource kann der Controller `pageBreadcrumb` setzen; andernfalls wird der explizite `pageMeta.title` oder das letzte Routenargument verwendet. Section-URLs behalten den abschließenden Schrägstrich, Ressourcen-URLs den konfigurierten Suffix. Bei mehrsprachigen Websites verwendet der erste Breadcrumb die Übersetzung von `Home` aus der gettext-Domain `cake_start`. Einsprachige Websites behalten den konfigurierten Namen der Startseiten-Section.

## Sections und URLs

| Methode | Ergebnis |
| --- | --- |
| `section(): ?Section` | Aktuelle Section-Entity. |
| `homeUrl(): ?string` | Startseiten-URL der aktuellen Sprache. |
| `sectionUrl(int $id): ?string` | Öffentliche URL einer erreichbaren Section der aktuellen Sprache, auch ohne Menüeintrag. |

`section()` liefert auch auf einer Ressourcendetailseite die zugehörige Section. `sectionUrl()` liefert URLs erreichbarer Sections, auch ohne Menüeintrag.

```php
$section = $this->CakeStart->section();
$home = $this->CakeStart->homeUrl();
$url = $section ? $this->CakeStart->sectionUrl((int)$section->id) : null;
```

## Sprachen und Lokalisierung

| Methode | Ergebnis |
| --- | --- |
| `locale(): ?string` | Effektiver Sprachcode. |
| `languages(): array` | Links zu veröffentlichten Sprachversionen nach Sprachcode; Felder label, url und current. |

Die Sprachlinks sind nach Sprachcode indiziert und enthalten `label`, `url` und `current`. Ohne veröffentlichtes Seitenäquivalent führt der Link zur jeweiligen Startseite. Einsprachige Websites liefern ein leeres Array.

```php
<?php
$locale = $this->CakeStart->locale();
$links = $this->CakeStart->languages();
?>
<?php foreach ($links as $language => $link): ?>
    <a lang="<?= h($language) ?>" href="<?= h($link['url']) ?>"<?= $link['current'] ? ' aria-current="true"' : '' ?>>
        <?= h($link['label']) ?>
    </a>
<?php endforeach; ?>
```

## SEO-Metadaten

| Methode | Ergebnis |
| --- | --- |
| `meta(): array` | Aufgelöste Metadaten: title, description, keywords, canonical und optional hreflang. |

Der Controller kann `pageMeta` vor dem Rendern setzen. Der Helper ermittelt dieselben Metadaten wie das Section-Layout, einschließlich Canonical-URL und zulässiger hreflang-Links. Fehlende Werte können null sein. Fehlerseiten haben keine Canonical-URL; noindex-Seiten keine hreflang-Links.

```php
$meta = $this->CakeStart->meta();
$title = $meta['title'] ?? '';
$description = $meta['description'] ?? '';
$canonical = $meta['canonical'] ?? null;
$alternates = $meta['hreflang'] ?? [];
```

## Cells

| Methode | Ergebnis |
| --- | --- |
| `cells(): array` | Aktive Cell-Konfigurationen der aktuellen Seite, kein gerendertes HTML. |

Die Methode liefert aktive Cell-Konfigurationsentitäten, kein HTML. Ein leeres Array bedeutet, dass für diese Seite keine Cells bereitgestellt werden.

```php
$cells = $this->CakeStart->cells();
foreach ($cells as $cell) {
    debug($cell);
}
```

## Collection-Einträge

| Methode | Ergebnis |
| --- | --- |
| `itemUrl(EntityInterface $item, bool $full = false): ?string` | Collection-URL über den vorhandenen Collection-Helper; true liefert eine absolute URL. |

Übergeben Sie eine vorhandene Collection-Entity aus dem Controller. Für nicht verfügbare Einträge wird null geliefert; `true` liefert eine absolute URL.

```php
$url = $this->CakeStart->itemUrl($article);
$absoluteUrl = $this->CakeStart->itemUrl($article, true);
```

## Verwendung und Grenzen

Die URLs enthalten den Basispfad der Anwendung. HTML-Ausgabe mit `h()` escapen; Pfade und Schrägstriche nicht manuell zusammensetzen. `sectionUrl()` liefert null für fehlende oder nicht erreichbare Sections. `languages()` liefert die Links des Kerns vor anwendungsspezifischen Filtern. Bei aktivierter Lokalisierung werden die bereits aufgelösten Daten ohne zusätzliche Navigationsabfrage verwendet. Einsprachige Websites laden den erreichbaren Baum bei Bedarf einmal je Helper.

Alle zehn Methoden stehen in den von Sections aufgerufenen Anwendungstemplates und in Section-Layouts zur Verfügung. Vor dem Rendern gesetzte Metadaten und Übersetzungen werden berücksichtigt. Spätere Änderungen der Response (etwa durch Middleware) können die endgültigen Layoutdaten beeinflussen. Eine API für Controller oder Cells folgt später. Bestehende Layoutvariablen und CollectionHelper bleiben verfügbar. Für gerenderte Inhalte verwenden Sie weiterhin `$content`.

## IDE-Autovervollständigung

Verwenden Sie diese Typannotation im Template oder ergänzen Sie Ihre AppView-Klasse um `@property \CakeStart\View\Helper\CakeStartHelper $CakeStart`.

```php
/** @var \CakeStart\View\Helper\CakeStartHelper $cms */
$cms = $this->CakeStart;
$section = $cms->section();
```
