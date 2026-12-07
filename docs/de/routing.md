# Routing

CakeStart leitet `/` zu Home, `/sitemap.xml` zur statischen Sitemap und andere öffentliche Pfade durch den Section-Baum.

## Öffentliche Controller

Eine Section ohne Controller zeigt ihren HTML-Inhalt. Eine Section mit Controller ohne Action ruft `index()` an der Section-URL und `view($slug)` für ein zusätzliches Pfadsegment auf. Ein konfiguriertes Suffix ist erforderlich. Bei expliziter Action werden verbleibende Segmente als Positionsargumente übergeben.

Der Anwendungscontroller erhält die aufgelöste Section:

```php
$section = $this->getRequest()->getAttribute('section');
```

Wenn `Localization.enabled` aktiv ist, erhalten Host-Controller und Layouts außerdem die effektive `sectionLocale` und `sectionHome` (Array mit `id` und `url`, oder `null`, wenn keine veröffentlichte Home-Seite vorhanden ist). Controller lesen sie aus den Request-Attributen; Layouts erhalten sie als View-Variablen. Die CakePHP-Locale wird vor dem Host-Dispatch gesetzt. Der vorhandene Section-Baum bleibt der Router.

Bei aktivierter Lokalisierung enthält das Request-Attribut `sectionPages` veröffentlichte, erreichbare Sections der aktuellen Sprache (ohne 404), indiziert nach Section-ID. Jeder Eintrag enthält `section` (die Entity) und `url` (eine website-relative Section-URL, einschließlich `/` für die Standard-Home-Seite). Auch im Menü ausgeblendete Seiten sind enthalten. Verwenden Sie dieses Attribut für Layout-Links, statt Sprachpräfixe zu erraten. Bei deaktivierter Lokalisierung ist es `null`.

Eine normale automatisch gerenderte HTML-View wird in das Section-Layout eingebettet. Explizite Responses (einschließlich `return $this->render()`), Weiterleitungen, JSON, Downloads und deaktiviertes Auto-Rendering umgehen das CMS-Layout. Setzen Sie View-Variablen und lassen Sie CakePHP normal rendern, wenn Sie das CMS-Layout wünschen.

Controller-Middleware läuft vor der Action, einschließlich `only`- und `except`-Regeln. Registrierte Anwendungsdienste können wie in CakePHP in Controller und Aktionsparameter injiziert werden. Eine Middleware-Response, die Dispatch stoppt oder Body oder Status der Response ersetzt, umgeht das CMS-Layout. Anwendungsweite Middleware läuft nicht ein zweites Mal.

Überzählige Positionsargumente werden mit HTTP 404 abgewiesen, statt stillschweigend ignoriert zu werden. Optionale und variadische Action-Parameter sowie Dependency Injection werden unterstützt. Im Produktivbetrieb verwenden unbekannte Section-Pfade, fehlende Controller-Actions und fehlende Datensätze die aktivierte 404-Section der ermittelten Sprache, ersatzweise die Standardsprache. Jede 404-Section muss aktiviert, aber von Navigation, Indexierung und Sitemap ausgeschlossen sein.

Bei erfolgreichen, automatisch gerenderten CMS-HTML-Seiten werden GET- und HEAD-Anfragen per HTTP 301 auf die Standard-URL weitergeleitet: `/section/` für Sections, `/section/item` (oder `/section/item.html` bei konfiguriertem Suffix) für Ressourcen und `/` für die Standard-Home-Seite. Query-Strings bleiben erhalten. Fehlerantworten, andere HTTP-Methoden, eigenständige Controller-Antworten und eigene Anwendungsrouten werden durch diese Regel nicht normalisiert. Eine individuelle SEO-Canonical-URL ändert das Routing nicht.

Die Section-URLs in `$breadcrumbs` folgen demselben Standard, sodass Breadcrumb-Links keine Weiterleitung benötigen.

## Eigene Routen

Registrieren Sie explizite Anwendungsrouten vor dem CMS-Catch-all und laden Sie CMS-Routen vor generischen öffentlichen Fallbacks. Beispielsweise:

```php
$routes->connect('/lead', ['controller' => 'Leads', 'action' => 'add'])
    ->setMethods(['POST']);
```

## Admin-Routen

Der Installer stellt Start-Routen bereit. Verwenden Sie bei eigener Routenkonfiguration `Cake\Routing\RouteBuilder` und `DashedRoute` wie in der Demo. Reservieren Sie CakeStart-Controller vor den Admin-Fallbacks der Anwendung:

```php
$routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $routes): void {
    $routes->connect('/{controller}', [
        'plugin' => 'CakeStart',
        'action' => 'index',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->connect('/{controller}/{action}/*', [
        'plugin' => 'CakeStart',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->fallbacks();
});

$routes->scope('/', function (RouteBuilder $builder): void {
    $builder->loadPlugin('CakeStart');
    $builder->fallbacks();
});
```

Behalten Sie die Login-/Logout- und öffentlichen Routen des Plugins bei. Die vollständige Routenkonfiguration steht in `config/routes.php` der Demo.

Unbekannte Pfade und ungültige Ressourcensuffixe liefern HTTP 404. Siehe [Authentifizierung](authentication.md) für geschützte Admin-Routen.
