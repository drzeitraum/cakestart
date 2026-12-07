<?php
declare(strict_types=1);

namespace CakeStart\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Core\Configure;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\ConnectionManager;
use Cake\Utility\Security;
use CakeStart\Utility\LoginKey;
use CakeStart\Utility\PublicUrl;
use Migrations\Command\MigrateCommand;
use Migrations\Command\SeedCommand;

class InstallCommand extends Command
{
    public static function defaultName(): string
    {
        return 'cakestart install';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return parent::buildOptionParser($parser)
            ->setDescription('Install CakeStart into a configured CakePHP application.')
            ->addOption('routes', ['boolean' => true, 'help' => 'Install starter routes for a clean CakePHP application (backs up existing routes).']);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        try {
            $salt = trim(Security::getSalt());
            if ($salt === '' || $salt === '__SALT__') {
                throw new \RuntimeException('Configure a unique Security.salt before installation.');
            }

            foreach ([TMP, LOGS] as $path) {
                if (!is_dir($path) || !is_writable($path)) {
                    throw new \RuntimeException('Directory must be writable: ' . $path);
                }
            }
            $db = ConnectionManager::get('default');
            if (!$db->getDriver() instanceof Mysql) {
                throw new \RuntimeException('CakeStart requires MySQL or MariaDB.');
            }
            $db->execute('SELECT 1');

            $io->out('Installing CakeStart database schema...');
            if (($this->executeCommand(MigrateCommand::class, ['-p', 'CakeStart', '--no-lock'], $io) ?? 0) !== 0) {
                return static::CODE_ERROR;
            }
            $io->out('Installing initial data...');
            if (($this->executeCommand(SeedCommand::class, ['CakeStartInitialSeed', '-p', 'CakeStart'], $io) ?? 0) !== 0) {
                return static::CODE_ERROR;
            }

            $this->installLayout($io);
            if ($args->getOption('routes')) {
                $this->installRoutes($io);
            }

            $roles = $this->fetchTable('CakeStart.Roles');
            $users = $this->fetchTable('CakeStart.Users');
            $role = $roles->find()->where(['code' => 'admin', 'is_enabled' => true])->firstOrFail();
            if ($users->exists(['role_id' => $role->id, 'is_enabled' => true])) {
                $io->success('CakeStart is installed. Existing administrator preserved.');
                return static::CODE_SUCCESS;
            }
            if ($users->exists([])) {
                throw new \RuntimeException('Users already exist but no enabled administrator was found. Restore administrative access separately.');
            }

            $baseUrl = Configure::read('App.fullBaseUrl') ? PublicUrl::siteBase() : PublicUrl::mountPath();
            $username = $io->ask('Administrator username', 'admin');
            if ($username === '' || mb_strlen($username) > 100) {
                throw new \RuntimeException('Invalid administrator username.');
            }
            // Generate a password without putting secrets in command arguments or input history.
            $password = bin2hex(random_bytes(16));
            $user = $users->newEntity(['username' => $username, 'password' => $password, 'role_id' => $role->id, 'is_enabled' => true]);
            if (!$users->save($user)) {
                throw new \RuntimeException('Unable to create the administrator. Check user validation and database access.');
            }

            $loginPath = match (LoginKey::mode()) {
                'personal' => LoginKey::path(LoginKey::token($user->login_key)),
                'shared' => LoginKey::path((string)Configure::read('CakeStart.Auth.loginKey')),
                default => LoginKey::path(),
            };
            $io->success('CakeStart installed successfully.');
            $io->out('Save these credentials securely. They will not be displayed again.');
            if (Configure::read('App.fullBaseUrl')) {
                $io->out('Login URL: ' . $baseUrl . $loginPath);
            } else {
                $io->out('Login path: ' . $baseUrl . $loginPath);
            }
            $io->out('Username: ' . $user->username);
            $io->out('Password: ' . $password);
            $io->out('Change the generated password after signing in.');

            return static::CODE_SUCCESS;
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            return static::CODE_ERROR;
        }
    }

    private function installRoutes(ConsoleIo $io): void
    {
        $source = dirname(__DIR__, 2) . '/config/install/routes.php';
        $target = CONFIG . 'routes.php';
        $backup = CONFIG . 'routes.cakestart-backup.php';
        $contents = file_get_contents($source);
        if ($contents === false) {
            throw new \RuntimeException('Unable to read starter routes: ' . $source);
        }
        if (is_file($target)) {
            $current = file_get_contents($target);
            if ($current === false) {
                throw new \RuntimeException('Unable to read application routes: ' . $target);
            }
            if ($current === $contents) return;
            if (file_exists($backup)) {
                if (file_get_contents($backup) !== $current) {
                    throw new \RuntimeException('Routes backup already exists. Review application routes and backup before proceeding.');
                }
            } elseif (!copy($target, $backup)) {
                throw new \RuntimeException('Unable to back up application routes: ' . $target);
            }
        }

        // Replace routes atomically after preserving the original file.
        if (!is_writable(CONFIG)) {
            throw new \RuntimeException('Directory must be writable: ' . CONFIG);
        }
        $temporary = tempnam(CONFIG, 'cakestart-routes-');
        if ($temporary === false) {
            throw new \RuntimeException('Unable to create a temporary routes file.');
        }
        try {
            $mode = is_file($target) ? fileperms($target) & 0777 : 0644;
            if (file_put_contents($temporary, $contents) !== strlen($contents) || !chmod($temporary, $mode) || !rename($temporary, $target)) {
                throw new \RuntimeException('Unable to install starter routes: ' . $target);
            }
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
        $io->out('Starter routes installed.');
        if (is_file($backup)) $io->out('Original routes backup: ' . $backup);
    }

    private function installLayout(ConsoleIo $io): void
    {
        $paths = (array)Configure::read('App.paths.templates', [ROOT . DS . 'templates' . DS]);
        foreach ($paths as $path) {
            if (is_file(rtrim($path, '/\\') . DS . 'element' . DS . 'layouts' . DS . 'default.php')) return;
        }
        $directory = rtrim($paths[0], '/\\') . DS . 'element' . DS . 'layouts';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create directory: ' . $directory);
        }
        $source = dirname(__DIR__, 2) . '/config/install/default.php';
        if (!copy($source, $directory . DS . 'default.php')) {
            throw new \RuntimeException('Unable to install the starter layout: ' . $directory);
        }
        $io->out('Starter layout installed.');
    }
}
