# SEO und Sitemap

## Seitenmetadaten

Bearbeiten Sie den SEO-Tab einer Section, um Titel, Beschreibung, Keywords und Indexierungsoptionen festzulegen. Ein Ressourcencontroller kann datensatzspezifische Metadaten liefern:

```php
$this->set('pageBreadcrumb', $product->title);
$this->set('pageMeta', [
    'title' => $product->meta_title ?: $product->title,
    'description' => $product->meta_description ?: '',
    'is_indexable' => (bool)$product->is_indexable,
]);
```

CakeStart ermittelt die Metadaten und eine absolute kanonische URL. Setzen Sie `App.fullBaseUrl` auf die Website-Origin. Das Anwendungslayout rendert die Tags, zum Beispiel:

```php
<title><?= h($pageMeta['title']) ?></title>
<?php if (!empty($pageMeta['description'])) { ?>
    <meta name="description" content="<?= h($pageMeta['description']) ?>">
<?php } ?>
<?php if (!empty($pageMeta['canonical'])) { ?>
    <link rel="canonical" href="<?= h($pageMeta['canonical']) ?>">
<?php } ?>
```

Überschreiben Sie `pageMeta['canonical']` mit einer HTTP(S)-URL oder einem Root-relativen Pfad; `null` unterdrückt die Ausgabe. Eine nicht indexierbare Section oder ein nicht indexierbarer Datensatz fügt `X-Robots-Tag: noindex` hinzu. Die Anwendung verwaltet `webroot/robots.txt`. Die Demo blockiert standardmäßig jegliches Crawling; prüfen Sie diese Datei vor dem Start einer indexierbaren Website.

## Sitemap erzeugen

Verwenden Sie Tools → Sitemap → Generate oder führen Sie aus dem Anwendungsverzeichnis aus:

```sh
bin/cake cakestart sitemap
```

Der Befehl schreibt `webroot/sitemap.xml`. Wenn keine Website-Origin konfiguriert ist, geben Sie `--base-url https://example.com` an. Erzeugen Sie die Sitemap regelmäßig per Cron, beispielsweise:

```cron
0 */12 * * * cd /path/to/my-site && bin/cake cakestart sitemap
```

Führen Sie den Befehl als Anwendungskonto mit beschreibbaren Ausgabe- und temporären Verzeichnissen aus. Gewöhnliche HTTP-Anfragen und Bearbeitungen erzeugen die Sitemap nicht erneut.

## Collection-Datensätze aufnehmen

Für normales Ressourcenrouting benötigt der öffentliche Controller `view()` und eine passende Table mit `section_id`, `slug`, `is_enabled`, `is_indexable` und `is_in_sitemap`. Der Generator begrenzt Datensätze auf ihre Section. Ein eigener Finder `findSitemap($query, $section)` kann stattdessen die Zugehörigkeit bestimmen. Vorhandene Flags gelten weiterhin. Die Root-Section 404 wird ausgeschlossen; deaktivierte Vorfahren werden nicht durchlaufen.

Frequenz und Priorität werden von Datensatz → Section → übergeordneten Sections → Konfiguration vererbt. `null` bedeutet Vererbung; 0 ist eine gültige explizite Priorität. Optionale Datensatzfelder sind `sitemap_changefreq` und `sitemap_priority`. `lastmod` verwendet verfügbare Inhaltszeitstempel; unbekannte Daten werden ausgelassen. Große Sitemaps werden bei 50.000 URLs oder 50 MiB aufgeteilt. Ein Ausgabepfad repräsentiert eine öffentliche Website-URL einschließlich Basispfad.

## Ressourcen ohne Datenbank aufnehmen

Diese Funktion ist in der Arbeitsversion nach RC1 verfügbar.

Registrieren Sie für einen Ressourcencontroller mit `view($slug)` und ohne explizite Section-Action einen Provider in `config/cakestart.php` der Anwendung:

```php
'Sitemap' => [
    'providers' => [
        'Documentation' => [\App\Service\DocumentationPages::class, 'sitemap'],
    ],
],
```

Das Callable erhält die Section-Entity und gibt ein Iterable aus Arrays oder Objekten zurück. Ein Anwendungsdienst kann beispielsweise Folgendes zurückgeben:

```php
public static function sitemap(object $section): iterable
{
    yield ['slug' => 'installation'];
    yield ['slug' => 'configuration', 'modified' => '2026-01-15'];
}
```

Geben Sie nur öffentliche, kanonische, vorhandene Elemente mit eindeutigen Slugs zurück. Optionale Felder: `created`, `modified`, `is_enabled`, `is_indexable`, `is_in_sitemap`, `sitemap_changefreq`, `sitemap_priority`. Die drei Flags sind bei Auslassung standardmäßig true. Unbekannte Änderungsdaten können ausgelassen werden. Section-SEO-Flags, Suffix und Kollisionsprüfungen mit Kind-Sections gelten weiterhin. Der Provider ersetzt die ORM-Ermittlung für diesen Controller; nicht konfigurierte Controller behalten ihr Verhalten. Verwenden Sie für Controller mit Prefix Schlüssel wie `Public/Documentation`. Registrieren Sie keine privaten Dateien.

Bei lokalisierten Ressourcen kann ein Provider die effektive Sprache seiner Section mit `LocalizationService::localeFor($section)` ermitteln. Geben Sie nur Elemente zurück, die in dieser Sprache verfügbar sind. Die Sitemap verwendet den vorhandenen Section-Pfad; stellen Sie den Element-Slugs kein Sprachpräfix voran.

## Sprachalternativen (Arbeitsversion nach RC1)

Bei aktivierter Lokalisierung enthält `pageMeta['hreflang']` die Sprachcodes und absoluten URLs verknüpfter Section-Übersetzungen. Geben Sie diese im Layout als `link rel="alternate"` mit `hreflang` aus. Es werden nur erreichbare, indexierbare Entsprechungen mit Selbstreferenz und mindestens zwei Sprachen berücksichtigt. Fehlerseiten, noindex-Antworten und Seiten mit abweichender kanonischer URL erhalten keine Alternativen. Bei Ressourcendetails muss der Anwendungscontroller `pageMeta['translations']` explizit als Zuordnung von Sprachcodes zu `['url' => '/section/item', 'is_indexable' => true]` einschließlich des aktuellen Eintrags liefern. Prüfen Sie Verfügbarkeit, Canonical, Sprache und Gegenseitigkeit. Die Section allein identifiziert keine übersetzte Ressource. Das Request-Attribut `sectionTranslations` enthält passende Sections (`section`, `url`, `is_indexable`). Die View-Variable `languageLinks` kann auf veröffentlichte Sprach-Startseiten zurückfallen; diese sind keine hreflang-Entsprechungen.

## Installation in einem Unterverzeichnis

Für eine Anwendung unter `https://example.com/cms/` mit normalem CakePHP URL-Rewriting konfigurieren Sie Origin und Basispfad getrennt in der Anwendungskonfiguration. `App.fullBaseUrl` enthält keinen Basispfad. Login-Weiterleitung, VisitorFlags-Token-Bereinigung und Sitemap-Erzeugung im Admin verwenden den Basispfad des Requests; CLI-Installation und Sitemap verwenden `App.base`. `--base-url` überschreibt beide Werte nur für die Sitemap. Konfigurieren Sie den Webserver für diesen Pfad. Ein vollständiger Deployment-Test im Unterverzeichnis steht noch aus.

```php
'App' => [
    'fullBaseUrl' => 'https://example.com',
    'base' => '/cms',
],
```

```bash
bin/cake cakestart sitemap --base-url https://example.com/cms
```
