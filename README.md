# CakeStart

**English** · [日本語](README.ja.md) · [Deutsch](README.de.md)

CakeStart is a lightweight CMS plugin for CakePHP 5.4. It provides reusable site and administration infrastructure while keeping the host application a normal CakePHP project. The developer writes ordinary controllers, Tables, Entities, views and Cells; CakeStart handles common CMS mechanics.

## Features

- Nested Sections, dynamic public routing, list/detail Collections and configurable URL suffixes.
- Reusable host CakePHP Cells, named parameters and Layout inheritance.
- Administration with Dashboard, Sections workspace, modal CRUD, filters, status switches and drag-and-drop ordering.
- Standard, shared and personal login modes, revalidated database sessions, throttling and RBAC.
- HTML sanitization, safe link validation, protected system Sections and inactive Collection recovery.
- Metadata, canonical URLs, indexing flags and static XML Sitemap (CLI and Admin).
- Initial schema, seed and CLI installer; optional starter routes for a clean application.

## Quick start

The current public release is `1.0.0-RC1` (pre-release). Specify the version explicitly when installing with Composer.

### Try the demo

Prepare an empty MySQL database and a web server pointing to the new application's `webroot/`. Run:

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

Omit `--no-dev` if you need development tools.

Follow the interactive setup to configure the database and create an administrator. The demo includes a product catalog and news.

### Install the CMS

In a configured CakePHP 5.4.5+ (5.4 branch) application with PHP 8.2+ and MySQL:

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

CakeStart does not require DebugKit or other development-only packages. For a production installation and troubleshooting, see [Installation](docs/installation.md).

Omit `--routes` if your application has custom routes. See [Installation](docs/installation.md) for both installation methods and [Development](docs/development.md) to work on the plugin itself.

## Developer API

A Collection is ordinary application-owned data linked to a Section by `section_id`. Opt in to the Admin integration with `SectionCollectionInterface` and declare `COLLECTION_TABLE` for counts and cascade deletion. The core prepares the Section context and interface through the controller lifecycle; application queries remain explicit.

See [Collections and developer API](docs/collections.md) for a complete minimal list example, URL helper, filters and scoped CRUD. The separate demo has Products and News as reference implementations.

## Documentation

- [PHP Developer API](docs/api.md) (RC3 development build)
- [Installation](docs/installation.md) · [Configuration](docs/configuration.md)
- [Architecture](docs/architecture.md) · [Database](docs/database.md)
- [Sections](docs/sections.md) · [Routing](docs/routing.md) · [Layouts](docs/layouts.md) · [Cells](docs/cells.md)
- [Admin](docs/admin.md) · [Collections](docs/collections.md) · [Development](docs/development.md)
- [Authentication](docs/authentication.md) · [Permissions](docs/permissions.md) · [Security](docs/security.md)
- [SEO and Sitemap](docs/seo.md) · [Demo](docs/demo.md)
- [Compatibility and scope](docs/current_state.md)

## Project

- Documentation website: https://cakestart.dev/
- Live demo: https://demo.cakestart.dev/
- Core: https://github.com/drzeitraum/cakestart
- Demo source: https://github.com/drzeitraum/cakestart-demo

## About the author & collaboration

My name is Vyacheslav Kotlyarov. I am a software developer and the creator of CakeStart.

I am open to remote PHP development opportunities and long-term collaboration. I can help with CakePHP development, legacy application modernization, PHP and CakePHP upgrades, website migrations, and custom business applications.

**Looking for a PHP developer for your project or team?**

Get in touch and tell me about your project. I'd be happy to discuss how we can work together.

**Email:** [contact@cakestart.dev](mailto:contact@cakestart.dev) · [GitHub — drzeitraum](https://github.com/drzeitraum).

## License

CakeStart is licensed under the [MIT License](LICENSE), including commercial use. Bundled third-party components retain their own copyright and license notices; see [Third-party notices](THIRD-PARTY-NOTICES.md).
