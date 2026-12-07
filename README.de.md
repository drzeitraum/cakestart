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

Die aktuelle öffentliche Version ist `1.0.0-RC1` (Vorabversion). Geben Sie die Version bei der Composer-Installation ausdrücklich an.

### Demo ausprobieren

Eine leere MySQL-Datenbank vorbereiten und `webroot/` der neuen Anwendung als Document Root des Webservers konfigurieren.

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

Lassen Sie `--no-dev` weg, wenn Sie Entwicklungswerkzeuge benötigen.

Die interaktive Einrichtung konfiguriert die Datenbank und legt einen Administrator an. Die Demo enthält einen Produktkatalog und Nachrichtenbeispiele.

### CMS installieren

In einer konfigurierten CakePHP-Anwendung ab 5.4.5 (5.4-Zweig) mit PHP ab 8.2 und MySQL:

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

CakeStart benötigt weder DebugKit noch andere reine Entwicklungsabhängigkeiten. Hinweise zur produktiven Installation und Fehlerbehebung finden Sie unter [Installation](docs/de/installation.md).

Bei eigenen Anwendungsrouten `--routes` weglassen. Beide Installationswege sind unter [Installation](docs/de/installation.md) beschrieben. Für die Arbeit am Plugin siehe [Entwicklung](docs/de/development.md).

## Entwickler-API

Eine Collection besteht aus anwendungseigenen Datensätzen, die über `section_id` einer Section zugeordnet sind. Zur Integration in die Administration dient `SectionCollectionInterface`; `COLLECTION_TABLE` wird für Zählungen und kaskadierendes Löschen deklariert. Der Kern bereitet den Section-Kontext und die Oberfläche im Controller-Lebenszyklus vor. Anwendungsabfragen bleiben explizit.

[Collections und Entwickler-API](docs/de/collections.md) enthält ein minimales Listenbeispiel, URL-Helper, Filter und CRUD mit begrenztem Section-Kontext. Products und News im separaten Demo-Projekt dienen als Referenzimplementierungen.

## Dokumentation

Die englische Dokumentation ist das Original. Hier finden Sie die deutsche Übersetzung.

- [PHP-Entwickler-API](docs/de/api.md) (RC3-Entwicklungsstand)
- [Installation](docs/de/installation.md) · [Konfiguration](docs/de/configuration.md)
- [Architektur](docs/de/architecture.md) · [Datenbank](docs/de/database.md)
- [Sections](docs/de/sections.md) · [Routing](docs/de/routing.md) · [Layouts](docs/de/layouts.md) · [Cells](docs/de/cells.md)
- [Admin](docs/de/admin.md) · [Collections](docs/de/collections.md) · [Entwicklung](docs/de/development.md)
- [Authentifizierung](docs/de/authentication.md) · [Berechtigungen](docs/de/permissions.md) · [Sicherheit](docs/de/security.md)
- [SEO und Sitemap](docs/de/seo.md) · [Demo](docs/de/demo.md)
- [Kompatibilität und Funktionsumfang](docs/de/current_state.md)

## Projekt

- Dokumentationswebsite: https://cakestart.dev/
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
