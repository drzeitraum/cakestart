# Konfiguration

Überschreiben Sie CakeStart-Einstellungen in `config/cakestart.php` der Anwendung. Das Plugin führt diese Datei mit seinen Standardwerten zusammen. Die resultierenden Einstellungen sind unter `Configure::read('CakeStart')` verfügbar.

## Beispiel

```php
<?php
return [
    'Auth' => [
        'loginMode' => 'personal',
        'throttle' => ['enabled' => true, 'maxAttempts' => 10, 'windowSeconds' => 900],
    ],
    'Debug' => ['enabled' => false, 'userId' => null],
    'Sitemap' => ['changefreq' => 'monthly', 'priority' => '0.5'],
];
```

| Schlüssel | Zweck |
| --- | --- |
| `Session` | CakePHP-Sitzungseinstellungen; standardmäßig Datenbanksitzungen |
| `Auth` | Login-Modus und Versuchslimit |
| `Debug` | Globale oder administratorspezifische Debug-Einstellungen |
| `Dashboard` | Hinweis und Widget-Konfiguration |
| `Localization` | Optionale Sprachmetadaten (Entwicklungsstand) |
| `Sitemap` | Standardfrequenz, Priorität und Ressourcenanbieter |
| `VisitorFlags` | Optionale signierte Besucherflags |

`Debug.enabled = true` aktiviert Debug global. Bei false kann `Debug.userId` Debug für einen passenden authentifizierten Administrator aktivieren. Setzen Sie in Produktion false/null: `DEBUG=false` allein reicht nicht, da das Plugin eigene Debug-Einstellungen anwendet.

## Dashboard-Hinweis und Widgets

```php
'Dashboard' => [
    'notice' => 'Scheduled maintenance at 22:00 UTC.',
    'widgets' => [
        'statistics' => ['enabled' => false],
        'my_summary' => ['enabled' => true, 'cell' => 'MySummary', 'params' => []],
    ],
],
```

`Dashboard.notice` (Standard `null`) zeigt oberhalb der Dashboard-Widgets einen optionalen Hinweis als HTML-escapten Klartext an. Verfügbar in der Arbeitsversion nach RC1.

Integrierte Widgets sind `statistics`, `system` und `links`. Eigene Cells stehen nur Administratoren zur Verfügung.

## Besucherflags

Optionale tokenbasierte Flags für Anwendungsintegrationen (standardmäßig deaktiviert):

```php
'VisitorFlags' => [
    'enabled' => true,
    'queryParam' => 'token',
    'signingKey' => env('CAKESTART_VISITOR_FLAGS_KEY', ''),
    'rules' => [
        'preview' => [
            'token' => env('PREVIEW_TOKEN', ''),
            'cookie' => 'preview',
            'value' => '1',
            'days' => 30,
            'header' => 'X-Preview-Token',
        ],
    ],
],
```

Verwenden Sie unabhängige zufällige Geheimnisse; der Signaturschlüssel muss mindestens 32 Zeichen enthalten. Übergeben Sie diese über die Umgebung (oder aktivieren Sie das standardmäßige dotenv-Laden von CakePHP). Ein passendes URL-Token setzt ein signiertes Cookie und leitet ohne das Token weiter; der optionale Header prüft das Token, ohne ein Cookie zu setzen.

```php
$this->VisitorFlags->has('preview');
$this->VisitorFlags->hasHeader('preview');
```

Flags ersetzen weder Benutzerauthentifizierung noch Autorisierung. Siehe [Sicherheit](security.md). Eine vertrauenswürdige Anwendung kann auch einen Symfony `HtmlSanitizerConfig` über `CakeStart.HtmlSanitizer.config` bereitstellen.

## Sprachmetadaten

```php
'Localization' => [
    'enabled' => false,
    'defaultLocale' => 'en',
    'locales' => ['en' => 'English', 'de' => 'Deutsch'],
],
```

Standardmäßig deaktiviert. Die Aktivierung zeigt die Sprachfelder in Sections an und aktiviert die öffentliche Sprachauflösung, sprachspezifische Home-/404-Seiten und Navigationsdaten. Anwendungs-Layouts und Inhalte müssen die gewählte Sprache unterstützen. Siehe [Sections](sections.md).

## Sections-Cache

Öffentliches Routing, Navigation und Sprachlinks verwenden einen gemeinsamen, sortierten Sections-Snapshot pro Anfrage. Der anfrageübergreifende Cache ist standardmäßig aktiviert. Die Vorgaben lassen sich im zurückgegebenen Konfigurationsarray der Anwendung (`config/cakestart.php`) überschreiben:

```php
'SectionCache' => [
    'enabled' => true,
    'ttl' => 86400,
],
```

TTL (Time To Live) ist die maximale Lebensdauer eines Cache-Eintrags in Sekunden (standardmäßig 24 Stunden). Sie dient als Absicherung, nicht als regulärer Aktualisierungsmechanismus. Speichern, Löschen, `updateAll()` und `deleteAll()` invalidieren den Snapshot nach dem äußersten Commit. Die nächste öffentliche Anfrage erstellt ihn erneut aus der Datenbank. Kein Scheduler erforderlich.

### Entwicklung und direkte Datenbankänderungen

Direktes SQL und Query-Builder-Schreibzugriffe umgehen die Table-Callbacks. Nach dem Commit solcher Änderungen den Cache leeren:

```bash
bin/cake cache clear cake_start_sections
```

Alternativ nach erfolgreichem Schreiben `$sections->invalidatePublicSnapshot()` mit derselben Sections-Tabelle und Verbindung aufrufen (wartet bei offener Transaktion auf den Commit). Bei häufigen direkten Datenbankänderungen `enabled` auf `false` setzen oder eine kürzere positive ganzzahlige `ttl` verwenden, z. B. `120`. Der Wert null leert den Cache nicht. Nach Deployment, Datenbankwiederherstellung oder Änderungen der Cache-Konfiguration `bin/cake cache clear_all` ausführen.

Der Pool `cake_start_sections` verwendet standardmäßig den CakePHP FileEngine in `tmp/cache/`. Ein vor dem Plugin-Bootstrap konfigurierter Anwendungspool hat Vorrang, einschließlich seiner `duration`. Web- und CLI-Prozesse müssen denselben Speicher verwenden; jede Installation/Datenbank benötigt einen eigenen Namensraum. Bei anfrage- oder benutzerabhängigen Section-Abfragen den gemeinsamen Cache deaktivieren. Transaktionen und separate Lese-/Schreibtreiber umgehen ihn. Administrationslisten, Validierung, Sitemap, Collections, HTTP-Antworten, Sitzungen und RBAC sind nicht betroffen. Cache-Warnungen prüfen und bei großen Tabellen die Wirkung messen.
