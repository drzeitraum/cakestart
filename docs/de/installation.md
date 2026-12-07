# Installation

## Voraussetzungen

- PHP 8.2+ mit `intl`, `mbstring` und `pdo_mysql`, Composer und MySQL.
- CakePHP 5.4.5 oder neuer im 5.4-Zweig (wird mit der Demo automatisch installiert).
- Ein Webserver, dessen Document Root auf `webroot/` der Anwendung zeigt.

Geprüfte Umgebungen siehe [Kompatibilität](current_state.md).

Die aktuelle öffentliche Version ist `1.0.0-RC1` (Vorabversion). Die Beispiele geben die Version ausdrücklich an, da Composer standardmäßig stabile Versionen auswählt.

## Schnellstart: Demo-Website

Erstellen Sie eine separate leere MySQL-Datenbank und führen Sie dann Folgendes aus:

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

Verwenden Sie `.` statt `my-demo`, um in das aktuelle leere Verzeichnis zu installieren. `--no-dev` lässt Entwicklungsabhängigkeiten wie DebugKit, Bake, PHPUnit und CodeSniffer aus; lassen Sie dieses Flag weg, wenn Sie die Werkzeuge benötigen.

Bestätigen Sie die Initialisierung und geben Sie die Datenbankverbindung und Website-URL an. Wählen Sie einen Administrator-Benutzernamen und speichern Sie das generierte Passwort und die Login-URL. Der Installer richtet CakeStart sowie Katalog- und Nachrichtenbeispiele ein. Konfigurieren Sie den Webserver für `webroot/` der neuen Anwendung.

Der Installer erstellt weder die Datenbank noch konfiguriert er den Webserver. Die interaktive Einrichtung erfordert CLI-PHP mit `pdo_mysql` und `proc_open`.

Wenn Sie die interaktive Einrichtung überspringen, setzen Sie `Datasources.default`, `App.fullBaseUrl` und einen eindeutigen `Security.salt` in `config/app_local.php`. Deaktivieren Sie für öffentliche Websites die Debug-Einstellungen der Anwendung und von CakeStart. Führen Sie aus dem Anwendungsverzeichnis aus:

```sh
composer demo-install
```

Der äquivalente Befehl lautet `bin/cake demo install`. Verwenden Sie `--resume` erst nach Untersuchung einer fehlgeschlagenen Installation auf derselben Demo-Datenbank. Eine teilweise ausgeführte Migration kann manuelle Wiederherstellung erfordern. Initialisieren Sie die Demo nicht auf der Datenbank einer bestehenden Website. Gewöhnliches `composer install` und `composer update` initialisieren die Datenbank nicht.

Beispielseiten und Quellcode siehe [Demo](demo.md).

## Nur das CMS installieren

Wenn Sie noch keine CakePHP-Anwendung haben, erstellen Sie eine:

```sh
composer create-project cakephp/app my-site "5.4.*"
cd my-site
```

Erstellen Sie eine Datenbank und konfigurieren Sie `Datasources.default`, `App.fullBaseUrl` und `Security.salt` in `config/app_local.php` mit der üblichen CakePHP-Konfiguration.

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
```

Installieren Sie für Produktion nur Laufzeitabhängigkeiten:

```sh
composer install --no-dev
```

CakeStart benötigt weder DebugKit, Bake, PHPUnit noch andere reine Entwicklungsabhängigkeiten. Stellen Sie in einer Anwendung aus dem normalen CakePHP-Skeleton sicher, dass `config/plugins.php` kein nicht installiertes Entwicklungsplugin voraussetzt. Entfernen Sie beispielsweise die DebugKit-Registrierung, wenn es nicht installiert ist, oder machen Sie sie optional:

```php
'DebugKit' => ['onlyDebug' => true, 'optional' => true],
```

Meldet CakePHP `Plugin DebugKit could not be found`, prüfen Sie die Registrierung und stellen Sie sicher, dass der Debug-Modus der Anwendung deaktiviert ist. Dies ist eine Konfigurationsfrage der Anwendung, keine CakeStart-Abhängigkeit.

Registrieren und installieren Sie dann CakeStart:

```sh
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

Der Installer erstellt das CMS-Schema, die Sections Home und 404, ein Default-Layout, Rollen, Berechtigungen und den ersten Administrator. Ein vorhandener aktiver Administrator bleibt erhalten.

Bei eigenen Anwendungsrouten lassen Sie `--routes` weg und folgen [Routing](routing.md). Registrieren Sie das Plugin nur, wenn es noch nicht geladen ist. Die Option `--routes` sichert ursprüngliche Routen in `config/routes.cakestart-backup.php` und verweigert bei einer kollidierenden Sicherung die Ausführung. Gleichen Sie die Migrationshistorie ab, bevor Sie über ein manuell erstelltes CMS-Schema installieren.

## Erste Anmeldung

Öffnen Sie die vom Installer ausgegebene Login-URL. Melden Sie sich an, ändern Sie das generierte Passwort unter **Users → Ihr Konto → Edit** und halten Sie die persönliche Login-URL geheim.

Stellen Sie vor dem Livegang sicher, dass `tmp/`, `logs/` und das Sitemap-Ausgabeverzeichnis für PHP beschreibbar sind, verwenden Sie HTTPS und deaktivieren Sie sowohl CakePHP-Debug (`debug` = `false` in `config/app_local.php`) als auch CakeStart-Debug (`Debug.enabled` = `false`, `Debug.userId` = `null` in `config/cakestart.php`). Siehe [Sicherheit](security.md).

## CakeStart aktualisieren

Sichern Sie Anwendung und Datenbank. Lesen Sie die Release-Hinweise, aktualisieren Sie dann die Abhängigkeit und prüfen und übernehmen Sie erforderliche Plugin-Migrationen:

Bei einer exakt auf `1.0.0-RC1` festgelegten Abhängigkeit kann `composer update` keine neuere Version auswählen. Ändern Sie nach Veröffentlichung der stabilen Version 1.0 ausdrücklich die Versionsvorgabe:

```sh
composer require "drzeitraum/cakestart:^1.0" --with-dependencies
```

Für einen Release-Kandidaten geben Sie stattdessen dessen exakte Version an. Prüfen Sie die installierte Version, führen Sie die Plugin-Migrationen aus und leeren Sie Schema- und Laufzeit-Caches:

```sh
composer show drzeitraum/cakestart
bin/cake migrations status -p CakeStart
bin/cake migrations migrate -p CakeStart
bin/cake cache clear_all
```

Wurde die Lokalisierungsmigration `20261206020000` nach dem MySQL-DDL-Commit unterbrochen, prüfen Sie die Datenbank und wiederholen Sie die Migration. Die Datenaktualisierung wird nur bei übereinstimmenden drei Spalten, Index und Fremdschlüssel fortgesetzt. Bei einem inkompatiblen Teilschema sind Reparatur oder Wiederherstellung aus der Sicherung erforderlich. Markieren Sie die Migration nicht ungeprüft als abgeschlossen.

Führen Sie keine Demo-Initialisierung auf einer bestehenden Website aus. Zum Bearbeiten des Plugins siehe [Entwicklung](development.md).

Für eine Installation im Unterverzeichnis siehe [SEO und Sitemap](seo.md). Setzen Sie vor dem Installer `App.fullBaseUrl` auf die Origin und `App.base` auf den öffentlichen Basispfad.
