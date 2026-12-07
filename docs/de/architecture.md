# Architektur

CakeStart ergänzt eine gewöhnliche CakePHP-Anwendung um CMS-Funktionen. Eine Anwendung verwaltet eine Website.

| Plugin | Anwendung |
| --- | --- |
| Sections und Layout-Metadaten | Frontend-Vorlagen und Design |
| Konfiguration der Section Cells | Cell-Klassen und Vorlagen |
| Admin-Grundgerüst, Login, RBAC | Fachliche Controller, Tables und Entities |
| CMS-Routing, SEO, Sitemap | Geschäftsregeln und eigene Routen |

## Aufbau einer Seite

```text
URL → Section → content or application controller
              → Section Cells → Layout chain → response
```

Beispielsweise kann `/about/` editierbares HTML enthalten, während `/catalog/` einen Products-Controller aufruft. Beide verwenden denselben Section-Baum und können ein Layout gemeinsam nutzen.

- [Sections](sections.md) definieren die Seitenstruktur und URL-Segmente.
- [Layouts](layouts.md) umschließen die Seite mit anwendungseigenen Elementen.
- [Cells](cells.md) ergänzen wiederverwendbare Blöcke auf Basis von CakePHP-Cells.
- [Collections](collections.md) verknüpfen Anwendungsdatensätze mit einer Section und deren Admin-Arbeitsbereich.

Verwenden Sie für die Anwendung das normale CakePHP-MVC und -ORM. CakeStart ersetzt diese nicht durch eine generische Content-Type-Engine.
