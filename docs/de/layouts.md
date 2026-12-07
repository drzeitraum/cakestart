# Layouts

Ein Layout umschließt den Section-Inhalt mit einer Frontend-Vorlage. Layouts können von anderen Layouts erben.

## Layout erstellen

Erstellen Sie ein Element in der Anwendung, beispielsweise `templates/element/layouts/page.php`:

```php
<main class="page">
    <?= $content ?>
</main>
```

Erstellen Sie unter Admin → Layouts ein Layout namens Page mit Vorlage `page`. Wählen Sie es in den Section-Einstellungen aus. Die Vorlagenauswahl listet vorhandene Layout-Elemente einschließlich verschachtelter Elemente wie `shop/item` auf. Fehlende Vorlagen werden abgelehnt.

## Vererbung

Setzen Sie Default als Elternlayout von Page:

```text
Default [default]
└── Page [page]
```

CakeStart rendert die Section und ihre Cells, umschließt das Ergebnis mit `page.php` und anschließend mit `default.php`. Das äußere Element kann HTML-Dokument, Header, Navigation und Footer enthalten.

Jedes Element erhält `$section`, `$navigation`, `$breadcrumbs` und `$content`. `$pageMeta` liefert die Metadaten zur Ausgabe durch die Anwendung (siehe [SEO](seo.md)). Escapen Sie Textwerte; `$content` ist gerendertes HTML.

Zirkuläre Vererbung wird abgelehnt. Ein Layout kann nicht gelöscht werden, solange Sections oder untergeordnete Layouts darauf verweisen.

Verwenden Sie für Navigation, Breadcrumbs und Metadaten die [Entwickler-API](api.md). Die bisherigen Layoutvariablen bleiben verfügbar.
