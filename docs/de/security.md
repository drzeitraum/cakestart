# Sicherheit

## Bereitstellung

- Verwenden Sie HTTPS und eine vertrauenswürdige Host-/Origin-Konfiguration. Halten Sie `config/app_local.php`, Umgebungsgeheimnisse und Signatur-Salts geheim.
- Setzen Sie den Document Root auf `webroot/`; erlauben Sie keine beliebige PHP-Ausführung in beschreibbaren Datenverzeichnissen.
- Setzen Sie `Debug.enabled = false` und `Debug.userId = null` in der CakeStart-Konfiguration der Anwendung.
- Halten Sie Login-Links geheim, rotieren Sie offengelegte Geheimnisse und machen Sie betroffene Sitzungen ungültig. Führen Sie bei Abhängigkeitsupdates `composer audit` aus.

## Autorisierung

Die CakeStart-Admin-Basisklasse prüft Routenberechtigungen serverseitig. Behalten Sie CSRF bei und validieren Sie HTTP-Methoden. Begrenzen Sie Lese- und Schreibzugriffe auf Collections durch `section_id`. Routenberechtigungen sind keine ACL pro Datensatz oder Section. Nur vertrauenswürdige Redakteure sollten Controller und Cells konfigurieren dürfen. Siehe [Berechtigungen](permissions.md).

Berechtigungsverweigerungen für authentifizierte Admin-Anfragen werden intern als 403 protokolliert und als 404 ausgegeben. Dies ersetzt keine Autorisierung. Siehe [Authentifizierung](authentication.md).

## HTML und Links

CakeStart bereinigt gespeichertes Section-HTML mit Symfony HTML Sanitizer und erneut beim Rendern. Vertrauenswürdige von der Anwendung erzeugte Views werden an dieser Grenze nicht bereinigt. Aktivieren Sie für editierbares HTML in Anwendungsmodellen das ORM-Behavior in `initialize()`:

```php
$this->addBehavior('CakeStart.HtmlSanitizer', ['fields' => ['content']]);
```

Die Standardrichtlinie erlaubt sichere Elemente, class-Attribute und zugelassene URL-Schemata, entfernt `id` und `name` und begrenzt Eingaben auf 1.000.000 Bytes. Escapen Sie Klartext mit `h()`. Verwenden Sie für konfigurierbare Links `CakeStart\Utility\SafeUrl::isAllowed()` und escapen Sie die Attributausgabe. Direktes SQL umgeht die Validierung und Bereinigung beim Speichern.

Testen Sie anwendungsspezifische Zugriffskontrolle, ungültige Eingaben und Rollback bei Löschungen vor der Bereitstellung. Smoke-Tests allein sind kein Sicherheitsaudit.
