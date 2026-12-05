# Developing CakeStart

For ordinary sites, install the plugin through Composer as described in [Installation](installation.md). The following workflow is for developers who want to edit the plugin itself inside an application.

## Editable checkout

From the application root:

```sh
git clone https://github.com/drzeitraum/cakestart.git plugins/CakeStart
composer config repositories.cakestart '{"type":"path","url":"plugins/CakeStart","options":{"symlink":true}}'
composer require "drzeitraum/cakestart:@dev"
```

The example uses POSIX shell quoting. Composer links `vendor/drzeitraum/cakestart` to the checkout; verify the link on your platform. Edit `plugins/CakeStart`, not the installed vendor files. If Composer creates a copy instead, changes will not appear automatically.

Register the plugin and install the CMS only if needed. Do not overwrite existing custom routes or reinitialize a populated database.

Keep a separate checkout per application. Exclude the nested plugin from the host Git repository. Source changes become available through the link; dependency and autoload changes may require Composer updates, schema changes require migrations.

## Run smoke tests

From the application root on a POSIX shell:

```sh
for f in plugins/CakeStart/tests/smoke/*.php; do php "$f" || exit 1; done
```

For an ordinary Composer installation, use `vendor/drzeitraum/cakestart/tests/smoke/`. For JavaScript smoke tests, run the `.mjs` files in the same directory with Node.js. Also test the application against its real database and HTTP stack.
