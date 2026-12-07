# Authentifizierung

CakeStart verwendet `cakephp/authentication`, gehashte Passwörter und Datenbanksitzungen.

## Login-Modus wählen

In `config/cakestart.php`:

```php
return [
    'Auth' => ['loginMode' => 'personal'],
];
```

| Modus | URL |
| --- | --- |
| `standard` | `/admin/login` |
| `shared` | `/admin/login/{key}` |
| `personal` (Standard) | `/admin/login/{token}` |

Alle Modi erfordern Benutzername und Passwort. Der gemeinsame Modus benötigt einen 48-stelligen (oder bereits vorhandenen 64-stelligen) kleingeschriebenen hexadezimalen `CAKESTART_LOGIN_KEY` in `config/.env`. Der persönliche Modus verwendet ein 64-stelliges kontospezifisches Token, abgeleitet vom zufälligen Selektor des Benutzers und dem Anwendungssalt. Der Modus `null` verwendet die ältere Option `loginKeyEnabled`.

## Persönliche Links

Administratoren können persönliche Links unter Users → Edit einsehen und neu erzeugen. Das Neuerzeugen macht die alte URL und bestehende Sitzungen bei ihrer nächsten Prüfung ungültig. Eine Änderung von `Security.salt` macht alle persönlichen Links ungültig. Bewahren Sie Links sicher auf; sie sind keine MFA.

In den Modi shared und personal liefern ungültige Login-Links und unberechtigte Gastanfragen an Admin den Status 404 ohne Login-Weiterleitung. Der Standardmodus leitet Gäste bei geschützten Seiten zum Login weiter. Logout erfordert POST; der persönliche Modus führt zur Startseite zurück.

## Sitzungen und Versuchslimit

Sitzungen verwenden `CakeStart.Sessions` (`cs_sessions`). Der Authenticator lädt den aktiven Benutzer und die aktive Rolle erneut und prüft einen schlüsselgebundenen Identitätsfingerabdruck. Passwortänderungen, neu erzeugte Selektoren und deaktivierte Benutzer oder Rollen machen die bestehende Authentifizierung bei der nächsten Anfrage ungültig.

Nach dem erfolgreichen Ändern des eigenen Passworts oder Neuerzeugen des eigenen persönlichen Links werden Administratoren abgemeldet und mit einer Bestätigung zum richtigen Login-Formular weitergeleitet. Das Bearbeiten anderer Benutzer beendet die eigene Sitzung nicht. Gastanfragen legen weiterhin keine geheimen Login-URLs offen.

Standardmäßig sind zehn Login-Versuche pro 900-Sekunden-Zeitfenster erlaubt, anhand der Remote-Adresse (IPv6-Präfix). Blockierte Versuche liefern 429; ein Ausfall der Limitierung liefert 503. Konfigurieren Sie vertrauenswürdige Proxys korrekt; weitergeleitete Client-Header werden standardmäßig nicht vertraut. Registrieren Sie die Authentifizierungs-Middleware nur einmal und behalten Sie die CSRF-Middleware der Anwendung bei. Siehe [Sicherheit](security.md) und [Berechtigungen](permissions.md).
