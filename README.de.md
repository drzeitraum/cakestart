# CakeStart

[English](README.md) · [日本語](README.ja.md) · **Deutsch**

CakeStart ist ein schlankes CMS-Plugin für CakePHP 5.4. Es stellt wiederverwendbare Infrastruktur für Websites und deren Administration bereit, ohne die Host-Anwendung in ein anderes Framework zu verwandeln. Entwickler arbeiten mit den üblichen Controllern, Tables, Entities, Views und Cells von CakePHP; CakeStart übernimmt die gemeinsamen CMS-Funktionen.

## Funktionen

- Hierarchische Sections, dynamisches öffentliches Routing, Collections mit Listen- und Detailansichten sowie konfigurierbare URL-Endungen.
- Wiederverwendbare CakePHP-Cells der Anwendung, benannte Parameter und Layout-Vererbung.
- Administration mit Dashboard, Sections-Arbeitsbereich, modalem CRUD, Filtern, Statusschaltern und Sortierung per Drag-and-drop.
- Standard-, gemeinsame und persönliche Login-Modi, erneute Prüfung von Datenbanksitzungen, Begrenzung von Login-Versuchen und RBAC.
- HTML-Bereinigung, Prüfung sicherer Links, Schutz der System-Sections und Wiederherstellung inaktiver Collections.
- Metadaten, kanonische URLs, Indexierungseinstellungen und statische XML-Sitemap (CLI und Administration).
- Initiales Datenbankschema, Seeds und CLI-Installer; optionale Starter-Routen für eine neue Anwendung.

## Schnellstart

### Demo ausprobieren

Eine leere MySQL-Datenbank vorbereiten und `webroot/` der neuen Anwendung als Document Root des Webservers konfigurieren.

```sh
composer create-project drzeitraum/cakestart-demo my-demo
```

Die interaktive Einrichtung konfiguriert die Datenbank und legt einen Administrator an. Die Demo enthält einen Produktkatalog und Nachrichtenbeispiele.

### CMS installieren

In einer konfigurierten CakePHP-Anwendung ab 5.4.5 (5.4-Zweig) mit PHP ab 8.2 und MySQL:

```sh
composer require drzeitraum/cakestart
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

Bei eigenen Anwendungsrouten `--routes` weglassen. Beide Installationswege sind unter [Installation](docs/installation.md) beschrieben. Für die Arbeit am Plugin siehe [Development](docs/development.md).

## Entwickler-API

Eine Collection besteht aus anwendungseigenen Datensätzen, die über `section_id` einer Section zugeordnet sind. Zur Integration in die Administration dient `SectionCollectionInterface`; `COLLECTION_TABLE` wird für Zählungen und kaskadierendes Löschen deklariert. Der Kern bereitet den Section-Kontext und die Oberfläche im Controller-Lebenszyklus vor. Anwendungsabfragen bleiben explizit.

[Collections and developer API](docs/collections.md) enthält ein minimales Listenbeispiel, URL-Helper, Filter und CRUD mit begrenztem Section-Kontext. Products und News im separaten Demo-Projekt dienen als Referenzimplementierungen.

## Dokumentation

Die maßgebliche technische Dokumentation ist auf Englisch verfasst.

- [Installation](docs/installation.md) · [Configuration](docs/configuration.md)
- [Architecture](docs/architecture.md) · [Database](docs/database.md)
- [Sections](docs/sections.md) · [Routing](docs/routing.md) · [Layouts](docs/layouts.md) · [Cells](docs/cells.md)
- [Admin](docs/admin.md) · [Collections](docs/collections.md) · [Development](docs/development.md)
- [Authentication](docs/authentication.md) · [Permissions](docs/permissions.md) · [Security](docs/security.md)
- [SEO and Sitemap](docs/seo.md) · [Demo](docs/demo.md)
- [Compatibility and scope](docs/current_state.md)

## Projekt

- Dokumentationswebsite: https://cakestart.dev/ (in Entwicklung)
- Live-Demo: https://demo.cakestart.dev/
- Kern: https://github.com/drzeitraum/cakestart
- Demo-Quellcode: https://github.com/drzeitraum/cakestart-demo

## Über den Autor und Zusammenarbeit

Mein Name ist Vyacheslav Kotlyarov. Ich bin Softwareentwickler und der Autor von CakeStart.

Ich bin offen für Remote-Projekte im Bereich PHP und für eine langfristige Zusammenarbeit. Ich unterstütze Sie bei der CakePHP-Entwicklung, der Modernisierung bestehender Anwendungen, PHP- und CakePHP-Upgrades, Website- und CMS-Migrationen sowie der Entwicklung individueller Geschäftsanwendungen.

**Suchen Sie einen PHP-Entwickler für Ihr Projekt oder Ihr Team?**

Kontaktieren Sie mich und erzählen Sie mir von Ihrem Projekt. Ich freue mich darauf, eine mögliche Zusammenarbeit zu besprechen.

**E-Mail:** [contact@cakestart.dev](mailto:contact@cakestart.dev) · [GitHub — drzeitraum](https://github.com/drzeitraum).

## Lizenz

CakeStart steht unter der [MIT-Lizenz](LICENSE), auch für kommerzielle Nutzung. Mitgelieferte Drittanbieterkomponenten behalten ihre eigenen Urheberrechts- und Lizenzhinweise; siehe [Third-party notices](THIRD-PARTY-NOTICES.md).
