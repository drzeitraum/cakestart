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
| `Dashboard` | Widget configuration |
| `Sitemap` | Default frequency and priority |
| `VisitorFlags` | Optional signed visitor flags |

`Debug.enabled = true` enables debug globally. When false, `Debug.userId` can enable it for a matching authenticated administrator. For production set false/null: `DEBUG=false` alone is not sufficient because the plugin applies its own debug settings.

## Dashboard widgets

```php
'Dashboard' => [
    'widgets' => [
        'statistics' => ['enabled' => false],
        'my_summary' => ['enabled' => true, 'cell' => 'MySummary', 'params' => []],
    ],
],
```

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
