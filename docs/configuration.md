# Configuration

Override CakeStart settings in the application's `config/cakestart.php`. The plugin merges this file over its defaults. The resulting settings are available under `Configure::read('CakeStart')`.

## Example

```php
<?php
return [
    'Auth' => [
        'loginMode' => 'personal',
        'throttle' => ['enabled' => true, 'maxAttempts' => 10, 'windowSeconds' => 900],
    ],
    'Debug' => ['enabled' => false, 'userId' => null],
    'Sitemap' => ['changefreq' => 'monthly', 'priority' => '0.5'],
];
```

| Key | Purpose |
| --- | --- |
| `Session` | CakePHP session settings; database sessions by default |
| `Auth` | Login mode and throttling |
| `Debug` | Global or administrator-specific debug |
| `Dashboard` | Notice and widget configuration |
| `Localization` | Optional language metadata (development version) |
| `Sitemap` | Default frequency, priority and resource providers |
| `VisitorFlags` | Optional signed visitor flags |

`Debug.enabled = true` enables debug globally. When false, `Debug.userId` can enable it for a matching authenticated administrator. For production set false/null: `DEBUG=false` alone is not sufficient because the plugin applies its own debug settings.

## Dashboard notice and widgets

```php
'Dashboard' => [
    'notice' => 'Scheduled maintenance at 22:00 UTC.',
    'widgets' => [
        'statistics' => ['enabled' => false],
        'my_summary' => ['enabled' => true, 'cell' => 'MySummary', 'params' => []],
    ],
],
```

`Dashboard.notice` (default `null`) displays an optional escaped plain-text notice above the Dashboard widgets. Available in the working version after RC1.

Built-in widgets are `statistics`, `system` and `links`. Custom Cells are available to administrators only.

## Visitor flags

Optional token-based flags for application integrations (disabled by default):

```php
'VisitorFlags' => [
    'enabled' => true,
    'queryParam' => 'token',
    'signingKey' => env('CAKESTART_VISITOR_FLAGS_KEY', ''),
    'rules' => [
        'preview' => [
            'token' => env('PREVIEW_TOKEN', ''),
            'cookie' => 'preview',
            'value' => '1',
            'days' => 30,
            'header' => 'X-Preview-Token',
        ],
    ],
],
```

Use independent random secrets; the signing key must contain at least 32 characters. Supply them through the environment (or enable standard CakePHP dotenv loading). A matching URL token sets a signed cookie and redirects without the token; the optional header checks the token without setting a cookie.

```php
$this->VisitorFlags->has('preview');
$this->VisitorFlags->hasHeader('preview');
```

Flags are not user authentication or authorization. See [Security](security.md). A trusted application can also supply a Symfony `HtmlSanitizerConfig` via `CakeStart.HtmlSanitizer.config`.

## Language metadata

```php
'Localization' => [
    'enabled' => false,
    'defaultLocale' => 'en',
    'locales' => ['en' => 'English', 'de' => 'Deutsch'],
],
```

Disabled by default. Enabling this setting exposes the language fields in Sections and activates public locale resolution, language-specific Home/404 and navigation data. Application layouts and content must support the selected language. See [Sections](sections.md).

## Sections cache

Public routing, navigation and language links reuse an ordered Sections snapshot per request. Cross-request caching is enabled by default. The following defaults can be overridden in the application's `config/cakestart.php` (inside the returned configuration array):

```php
'SectionCache' => [
    'enabled' => true,
    'ttl' => 86400,
],
```

TTL (Time To Live) is the maximum cache entry lifetime in seconds (24 hours by default). It is a fallback, not the normal update mechanism. Section saves, deletes, `updateAll()` and `deleteAll()` invalidate the snapshot after the outermost transaction commits. The next public request rebuilds it from the database; no scheduled task is required.

### Development and direct database writes

Direct SQL and Query Builder writes bypass the Table callbacks. After committing such changes, clear the cache:

```bash
bin/cake cache clear cake_start_sections
```

Alternatively, call `$sections->invalidatePublicSnapshot()` after a successful write using the same Sections table/connection (it waits for commit if a transaction is open). For frequent direct database edits, override `enabled` to `false` or set `ttl` to a shorter positive integer, e.g. `120`. Setting TTL to zero is not a cache reset. Run `bin/cake cache clear_all` after deployment, database restore or cache configuration changes.

By default, the `cake_start_sections` pool uses the CakePHP FileEngine in `tmp/cache/`. A pool configured by the application before plugin bootstrap takes precedence, including its own `duration`. Web and CLI workers must share storage and each installation/database needs a separate namespace. Disable shared caching for request- or user-dependent Section queries. Transactions and separate read/write drivers bypass it. Admin lists, validation, Sitemap, collection data, HTTP responses, sessions and RBAC are not cached by this mechanism. Monitor cache warnings and measure the effect on large Section tables.
