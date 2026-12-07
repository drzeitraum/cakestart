# Sections

Eine Section ist ein Knoten im Seitenbaum. Ihr Slug ist ein URL-Segment, kein vollständiger Pfad.

## Seite erstellen

Fügen Sie unter Admin → Sections eine Section mit diesen Einstellungen hinzu:

| Feld | Beispiel |
| --- | --- |
| Name | About |
| Slug | about |
| Layout | Default |
| Controller / Action / Prefix | Leer |
| Content | `<h1>About us</h1>` |

Die Seite ist unter `/about/` erreichbar. Fügen Sie Kindknoten hinzu, um URLs wie `/services/seo/` zu erstellen. Slugs müssen unter Geschwistern eindeutig sein. Ein passender Kindknoten hat Vorrang vor Controller-Argumenten.

## Controller verbinden

Erstellen Sie für einen Katalog eine Section mit `controller = Products`, leerer `action` und `item_suffix = .html`.

```text
/catalog/             → ProductsController::index()
/catalog/laptop.html  → ProductsController::view('laptop')
```

Setzen Sie `action` ausdrücklich, um eine bestimmte Action mit den übrigen Pfadargumenten aufzurufen. Setzen Sie `prefix`, um einen Anwendungscontroller mit Prefix anzusprechen. Siehe [Routing](routing.md) und [Collections](collections.md).

## Section verwalten

- Settings: Elternknoten, Name, Slug, Layout, Controller und Inhalt.
- Cells: Inhaltsblöcke hinzufügen oder sortieren.
- SEO: Metadaten, Indexierung und Sitemap-Einstellungen.
- Collection: Anwendungsdatensätze, sofern eine Collection verbunden ist.

Bei Auswahl einer Section werden ihr Vorfahrenpfad und ihre direkten Kinder aufgeklappt. Andere Zweige laden ihre direkten Kinder erst beim ersten Aufklappen. Dieses Verhalten ist in der Arbeitsversion nach RC1 verfügbar.

Der Baum unterstützt Sortierung und Verschiebung von Zweigen. `is_enabled` steuert die öffentliche Verfügbarkeit; `is_in_menu` die Sichtbarkeit in der Navigation. Deaktivierte Vorfahren machen ihre Nachkommen unerreichbar. Pfadänderungen erzeugen nicht automatisch Weiterleitungen.

Die Root-Section `home` repräsentiert `/`; die Root-Section `404` stellt die Fehlerseite bereit. Diese Knoten können über gewöhnliche Admin-/ORM-Vorgänge nicht gelöscht, deaktiviert, umgehängt oder per Slug umbenannt werden.

Beim Löschen einer Section werden auch ihre Kinder, Cells und registrierten Collection-Datensätze einschließlich inaktiver Datensätze gelöscht. Siehe [Datenbank](database.md).

## Sections kopieren

Diese Funktion ist in der Arbeitsversion nach RC1 verfügbar.

Klicken Sie im Kopfbereich der ausgewählten Section auf Copy section. Wählen Sie Ziel-Elternknoten, Name und Slug. Mit **Include subsections** kopieren Sie den gesamten Zweig. Kopien erhalten neue IDs, übernehmen Einstellungen, Inhalt, SEO und Cells und sind zunächst deaktiviert. Collection-Datensätze und hochgeladene Dateien werden nicht dupliziert; Verweise im Inhalt und in Cell-Parametern bleiben unverändert. Prüfen Sie diese vor der Veröffentlichung. Schlägt ein Speichervorgang fehl, wird die gesamte Operation zurückgerollt.

## Sprachmetadaten (Entwicklungsstand)

In der Arbeitsversion nach RC1 zeigt die optionale Einstellung `Localization.enabled` drei zusätzliche Felder in Settings: `locale` (Language), `page_type` (Regular page, Home page, 404) und `translation_parent_id` (Translation source ID). Eine leere Sprache übernimmt die nächste explizite Sprache eines Vorfahren oder die konfigurierte Standardsprache. Die Quell-ID verweist optional auf eine Original-Section, nicht auf den Baum-Elternknoten. Beim normalen Kopieren werden diese drei Felder nicht übernommen.

Bei aktivierter Lokalisierung wählt **Copy as translation** eine andere Zielsprache. Die kopierte Wurzel erhält diese Sprache explizit, ihre Kinder erben sie. Seitentypen bleiben erhalten; jede Kopie verweist direkt auf das vorhandene Original (oder auf die Quelle, wenn sie das Original ist). Übersetzungskopien sind zunächst deaktiviert, noindex und von der Sitemap ausgeschlossen. Der Quellzweig muss einsprachig sein; vorhandene Übersetzungen in der Zielsprache werden abgelehnt. Inhalte, Links und Cells müssen geprüft und übersetzt werden; Collection-Datensätze werden nicht kopiert.

Bei aktivierter Lokalisierung darf jede Sprache höchstens eine Home- und eine 404-Seite haben (auch deaktivierte Sections zählen). Home muss auf der Wurzelebene liegen. Ein Sprachzweig wie `de` ist selbst seine Home-Seite; seine Nachfahren erben die Sprache, sofern sie nicht ausdrücklich überschrieben wird. Nur erreichbare, aktivierte Sections werden für Navigation und Fehlerseiten berücksichtigt. Unbekannte Pfade verwenden die 404-Seite der zuletzt aufgelösten Sprache, ersatzweise die Standardsprache. Fehlerseiten liefern HTTP 404 und werden von Indexierung und Sitemap ausgeschlossen.

Verweisen Sie bei jeder gleichwertigen Übersetzung direkt auf dieselbe Original-Section. Das Original darf deaktiviert sein. Berücksichtigt werden nur erreichbare, aktivierte Übersetzungen desselben Seitentyps; mehrdeutige Sprachen werden ausgelassen. Das Layout kann `languageLinks` und `pageMeta['hreflang']` ausgeben. Passen Sie Links und Inhalte vor der Veröffentlichung an. Automatische Inhaltsvererbung ist noch nicht implementiert.

Der Root-Slug `admin` ist für die CMS-Administration reserviert. Verschachtelte Adressen wie `/about/admin/` bleiben zulässig. Bereits kollidierende Root-Sections und ihre Nachkommen werden aus öffentlichen URLs, Navigation und Sitemap ausgeschlossen; benennen Sie die Section um oder verschieben Sie sie in der Administration. Nachkommen deaktivierter Sections fehlen auch im bisherigen `$navigation`-Array.
