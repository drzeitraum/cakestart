# Installation

## Requirements

- PHP 8.2+ with `intl`, `mbstring` and `pdo_mysql`, Composer and MySQL.
- CakePHP 5.4.5 or later in the 5.4 branch (installed automatically with the demo).
- A web server pointing to the application's `webroot/`.

See [Compatibility](current_state.md) for tested environments.

The current public release is `1.0.0-RC1` (pre-release). The examples specify the version explicitly because Composer defaults to stable releases.

## Quick start: demo site

Create a separate empty MySQL database, then run:

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

Use `.` instead of `my-demo` to install into the current empty directory. The `--no-dev` flag omits development dependencies such as DebugKit, Bake, PHPUnit and CodeSniffer; omit this flag when you need these tools.

Confirm initialization and enter the database connection details and website URL. Choose an administrator username and save the generated password and login URL. The installer sets up CakeStart, the catalog and news examples. Configure the web server to serve the new application's `webroot/`.

The installer does not create the database or configure your web server. Interactive setup requires CLI PHP with `pdo_mysql` and `proc_open`.

If you skip interactive setup, set `Datasources.default`, `App.fullBaseUrl` and a unique `Security.salt` in `config/app_local.php`. Disable application and CakeStart debug settings for public sites. Run from the application root:

```sh
composer demo-install
```

The equivalent command is `bin/cake demo install`. Use `--resume` only after inspecting a failed installation on the same demo database. A partially applied migration may require manual recovery. Do not initialize the demo on an existing site's database. Ordinary `composer install` and `composer update` do not initialize the database.

See [Demo](demo.md) for the example pages and source code.

## Install the CMS only

If you do not have a CakePHP application yet, create one:

```sh
composer create-project cakephp/app my-site "5.4.*"
cd my-site
```

Create a database and configure `Datasources.default`, `App.fullBaseUrl` and `Security.salt` in `config/app_local.php` using the standard CakePHP configuration.

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
```

For production, install only runtime dependencies:

```sh
composer install --no-dev
```

CakeStart does not require DebugKit, Bake, PHPUnit or other development-only packages. In an application created from the standard CakePHP skeleton, ensure that `config/plugins.php` does not require an uninstalled development plugin. For example, remove the DebugKit registration if it is not installed, or mark it optional:

```php
'DebugKit' => ['onlyDebug' => true, 'optional' => true],
```

If CakePHP reports `Plugin DebugKit could not be found`, check this registration and ensure that application debug mode is disabled. This is a host application configuration issue, not a CakeStart dependency.

Then register and install CakeStart:

```sh
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

The installer creates the CMS schema, Home and 404 Sections, a Default Layout, roles, permissions and the first administrator. An existing enabled administrator is preserved.

If your application has custom routes, omit `--routes` and follow [Routing](routing.md). Register the plugin only if it is not already loaded. The `--routes` option backs up original routes to `config/routes.cakestart-backup.php` and refuses a conflicting backup. Reconcile migration history before installing over a manually created CMS schema.

## First sign-in

Open the login URL printed by the installer. Sign in, change the generated password under **Users → your account → Edit** and keep your personal login URL private.

Before going live, make `tmp/`, `logs/` and the Sitemap output directory writable by PHP, use HTTPS and disable both CakePHP debug (`debug` = `false` in `config/app_local.php`) and CakeStart debug (`Debug.enabled` = `false`, `Debug.userId` = `null` in `config/cakestart.php`). See [Security](security.md).

## Update CakeStart

Back up the application and database. Review the release notes, then update the dependency and check and apply any required plugin migrations:

When upgrading from an exact `1.0.0-RC1` constraint, `composer update` alone cannot select a newer release. After the stable 1.0 release is published, explicitly change the constraint:

```sh
composer require "drzeitraum/cakestart:^1.0" --with-dependencies
```

For a candidate test, require the exact candidate version instead. Verify the installed version, apply plugin migrations, then clear the schema and runtime caches:

```sh
composer show drzeitraum/cakestart
bin/cake migrations status -p CakeStart
bin/cake migrations migrate -p CakeStart
bin/cake cache clear_all
```

If localization migration `20261206020000` was interrupted after its MySQL DDL committed, retry it after checking the database. It resumes the backfill only when all three columns, the index and foreign key match; incompatible partial schemas require repair or restoration from backup. Never mark the migration complete manually without verifying its postconditions.

Do not run demo initialization on an existing site. To edit the plugin itself, see [Development](development.md).

For a subdirectory deployment, see [SEO and Sitemap — installation in a subdirectory](seo.md). Set `App.fullBaseUrl` to the origin and `App.base` to the public mount path before running the installer.
