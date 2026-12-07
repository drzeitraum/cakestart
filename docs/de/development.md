# CakeStart entwickeln

Installieren Sie das Plugin für gewöhnliche Websites wie unter [Installation](installation.md) beschrieben über Composer. Der folgende Ablauf richtet sich an Entwickler, die das Plugin selbst innerhalb einer Anwendung bearbeiten möchten.

## Editierbarer Checkout

Aus dem Anwendungsverzeichnis:

```sh
git clone https://github.com/drzeitraum/cakestart.git plugins/CakeStart
composer config repositories.cakestart '{"type":"path","url":"plugins/CakeStart","options":{"symlink":true}}'
composer require "drzeitraum/cakestart:@dev"
```

Das Beispiel verwendet POSIX-Shell-Quoting. Composer verknüpft `vendor/drzeitraum/cakestart` mit dem Checkout; prüfen Sie die Verknüpfung auf Ihrer Plattform. Bearbeiten Sie `plugins/CakeStart`, nicht die installierten Vendor-Dateien. Erstellt Composer stattdessen eine Kopie, werden Änderungen nicht automatisch sichtbar.

Registrieren Sie das Plugin und installieren Sie das CMS nur bei Bedarf. Überschreiben Sie keine vorhandenen eigenen Routen und initialisieren Sie keine befüllte Datenbank erneut.

Verwenden Sie einen separaten Checkout pro Anwendung. Schließen Sie das verschachtelte Plugin aus dem Git-Repository der Anwendung aus. Quellcodeänderungen werden über den Link verfügbar; Abhängigkeits- und Autoload-Änderungen können Composer-Updates erfordern, Schemaänderungen benötigen Migrationen.

## Smoke-Tests ausführen

Aus dem Anwendungsverzeichnis in einer POSIX-Shell:

```sh
for f in plugins/CakeStart/tests/smoke/*.php; do php "$f" || exit 1; done
```

Bei gewöhnlicher Composer-Installation verwenden Sie `vendor/drzeitraum/cakestart/tests/smoke/`. Für JavaScript-Smoke-Tests führen Sie die `.mjs`-Dateien im selben Verzeichnis mit Node.js aus. Testen Sie die Anwendung auch mit ihrer realen Datenbank und ihrem HTTP-Stack.
