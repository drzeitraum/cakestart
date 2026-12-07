# Authentication

CakeStart uses `cakephp/authentication`, hashed passwords and database sessions.

## Choose a login mode

In `config/cakestart.php`:

```php
return [
    'Auth' => ['loginMode' => 'personal'],
];
```

| Mode | URL |
| --- | --- |
| `standard` | `/admin/login` |
| `shared` | `/admin/login/{key}` |
| `personal` (default) | `/admin/login/{token}` |

All modes require username and password. Shared mode requires a 48-character (or an existing 64-character) lowercase hexadecimal `CAKESTART_LOGIN_KEY` in `config/.env`. Personal mode uses a 64-character account-specific token derived from the user's random selector and the application salt. A `null` mode uses the legacy `loginKeyEnabled` option.

## Personal links

Administrators can view and regenerate personal links in Users → Edit. Regeneration invalidates the old URL and existing sessions at their next check. Changing `Security.salt` invalidates all personal links. Store the links securely; they are not MFA.

In shared and personal modes, invalid login links and unauthorized guest requests to Admin return 404 without a login redirect. Standard mode redirects protected guests to login. Logout requires POST; personal mode returns to the home page.

## Sessions and throttling

Sessions use `CakeStart.Sessions` (`cs_sessions`). The authenticator reloads the enabled user and role and checks a keyed identity fingerprint. Password changes, regenerated selectors and disabled users/roles invalidate existing authentication on the next request.

After successfully changing their own password or regenerating their personal link, administrators are signed out and sent to the correct login form with a confirmation message. Editing another user does not sign out the acting administrator. Guest requests still never disclose secret login URLs.

Login throttling allows ten attempts per 900-second window by default, using the remote address (IPv6 prefix). Blocked attempts return 429; limiter failure returns 503. Configure trusted proxies properly; forwarded client headers are not trusted by default. Keep the authentication middleware registered once and retain the host CSRF middleware. See [Security](security.md) and [Permissions](permissions.md).
