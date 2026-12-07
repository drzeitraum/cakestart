<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Core\Configure;
use Cake\Core\Plugin;
use CakeStart\Service\Permission\PermissionService;

class DashboardController extends AppController
{
    public function index(): void
    {
        $user = $this->Authentication->getIdentity();
        $userId = (int)$user->getIdentifier();
        $request = $this->getRequest();
        $permission = new PermissionService();
        $isAdmin = $permission->isAdmin($userId);
        $canRoute = fn(array $url): bool => $permission->canRoute($userId, $url, $request);
        $route = static fn(string $controller, string $action = 'index'): array => ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => $controller, 'action' => $action];

        $widgets = array_replace_recursive([
            'statistics' => ['enabled' => true],
            'system' => ['enabled' => true],
            'links' => ['enabled' => true],
        ], (array)Configure::read('CakeStart.Dashboard.widgets', []));

        $statistics = $system = $customWidgets = [];
        $sitemapUrl = null;
        $sitemapAvailable = null;

        if (!empty($widgets['statistics']['enabled'])) {
            $sectionsUrl = $route('Sections');
            $layoutsUrl = $route('Layouts');
            if ($canRoute($sectionsUrl)) {
                $statistics[] = ['title' => __('Sections'), 'icon' => 'list-rich', 'count' => $this->fetchTable('CakeStart.Sections')->find()->count(), 'url' => $sectionsUrl];
            }
            if ($canRoute($layoutsUrl)) {
                $statistics[] = ['title' => __('Layouts'), 'icon' => 'layers', 'count' => $this->fetchTable('CakeStart.Layouts')->find()->count(), 'url' => $layoutsUrl];
            }
            if ($canRoute($sectionsUrl) && $canRoute($route('SectionCells'))) {
                $statistics[] = ['title' => __('Cells'), 'icon' => 'grid-three-up', 'count' => $this->fetchTable('CakeStart.SectionCells')->find()->count()];
            }
            if ($canRoute($route('Users'))) {
                $statistics[] = ['title' => __('Users'), 'icon' => 'people', 'count' => $this->fetchTable('CakeStart.Users')->find()->count(), 'url' => $route('Users')];
            }
        }

        if (!empty($widgets['system']['enabled'])) {
            if ($isAdmin) {
                $versionFile = Plugin::path('CakeStart') . 'VERSION.txt';
                $version = is_readable($versionFile) ? trim((string)file_get_contents($versionFile)) : '';
                $system = [
                    'CakeStart' => $version !== '' ? $version : __('Unknown'),
                    'CakePHP' => Configure::version(),
                    'PHP' => PHP_VERSION,
                    __('Debug mode') => Configure::read('debug') ? __('Enabled') : __('Disabled'),
                ];
            }
            if ($canRoute($route('Tools', 'sitemap'))) {
                $sitemapUrl = $route('Tools', 'sitemap');
                $sitemapAvailable = is_file(WWW_ROOT . 'sitemap.xml');
            }
        }

        // Application widgets are administrator-only by default.
        if ($isAdmin) {
            foreach ($widgets as $name => $widget) {
                if (in_array($name, ['statistics', 'system', 'links'], true) || !is_array($widget) || empty($widget['enabled']) || empty($widget['cell'])) continue;
                $customWidgets[$name] = $widget;
            }
        }

        $showLinks = !empty($widgets['links']['enabled']);
        $this->set(compact('user', 'statistics', 'system', 'sitemapUrl', 'sitemapAvailable', 'customWidgets', 'showLinks'));
    }
}
