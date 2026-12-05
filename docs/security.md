# Security

## Deployment

- Use HTTPS and a trusted host/origin configuration. Keep `config/app_local.php`, environment secrets and signing salts private.
- Point the document root to `webroot/`; do not allow arbitrary PHP execution in writable data directories.
- Set `Debug.enabled = false` and `Debug.userId = null` in the host CakeStart configuration.
- Keep login links private, rotate exposed secrets and invalidate affected sessions. Run `composer audit` when updating dependencies.

## Authorization

The CakeStart Admin base checks route permissions on the server. Keep CSRF enabled and validate HTTP methods. Scope Collection reads and writes by `section_id`. Route permissions are not per-record or per-Section ACLs. Only trusted editors should be allowed to configure controllers and Cells. See [Permissions](permissions.md).

Authenticated Admin permission denials are logged internally as 403 and presented as 404. This does not replace authorization. See [Authentication](authentication.md).

## HTML and links

CakeStart sanitizes stored Section HTML using Symfony HTML Sanitizer and sanitizes it again when rendering. Trusted application-generated views are not sanitized by this boundary. For editable HTML in application models, enable the ORM behavior in `initialize()`:

```php
$this->addBehavior('CakeStart.HtmlSanitizer', ['fields' => ['content']]);
```

The default policy allows safe elements, class attributes and approved URL schemes, removes `id` and `name`, and limits input to 1,000,000 bytes. Escape plain text with `h()`. For configurable links, use `CakeStart\Utility\SafeUrl::isAllowed()` and escape attribute output. Direct SQL bypasses save-time validation and sanitization.

Test application-specific access control, invalid input and deletion rollback before deployment. Smoke tests alone are not a security audit.
