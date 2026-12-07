<?php
declare(strict_types=1);

// Standalone template test with request, route and permission doubles.
function __(string $value): string { return $value; }
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

final class MenuView
{
    public object $Permission;
    public object $Html;

    public function __construct(private string $controller, array $allowed, private ?string $plugin = 'CakeStart')
    {
        $this->Permission = new class($allowed) {
            public function __construct(private array $allowed) {}
            public function canRoute(array $url): bool
            {
                return in_array($url['controller'], $this->allowed, true);
            }
        };
        $this->Html = new class {
            public function link(string $title, array|string $url, array $options): string
            {
                $url = is_array($url) ? '/admin/' . strtolower($url['controller']) : $url;
                $attributes = '';
                foreach ($options as $key => $value) {
                    $attributes .= ' ' . h($key) . '="' . h($value) . '"';
                }
                return '<a href="' . h($url) . '"' . $attributes . '>' . h($title) . '</a>';
            }
        };
    }

    public function getRequest(): object
    {
        return new class($this->controller, $this->plugin) {
            public function __construct(private string $controller, private ?string $plugin) {}
            public function getParam(string $name): ?string
            {
                return $name === 'controller' ? $this->controller : ($name === 'plugin' ? $this->plugin : null);
            }
        };
    }

    public function render(bool $collectionWorkspace = false): string
    {
        ob_start();
        require dirname(__DIR__, 2) . '/templates/element/admin/menu.php';
        return (string)ob_get_clean();
    }
}

$checks = 0;
$check = static function (bool $result, string $message) use (&$checks): void {
    ++$checks;
    if (!$result) {
        throw new RuntimeException($message);
    }
};
$all = ['Sections', 'Layouts', 'Users', 'Roles', 'Permissions', 'Tools'];
$html = (new MenuView('Users', $all))->render();
foreach ($all as $name) {
    $check(str_contains($html, 'href="/admin/' . strtolower($name) . '"'), 'Missing route: ' . $name);
}
$check(str_contains($html, 'dropdown-toggle active'), 'Users group not highlighted');
$check(str_contains($html, 'href="/admin/users" class="dropdown-item active"'), 'Users item not highlighted');
$html = (new MenuView('Roles', ['Roles']))->render();
$check(str_contains($html, 'href="/admin/roles" class="dropdown-item active"'), 'Role-only grant not accessible');
foreach (array_diff($all, ['Roles']) as $name) {
    $check(!str_contains($html, 'href="/admin/' . strtolower($name) . '"'), 'Unauthorized route: ' . $name);
}
$check(str_contains($html, 'dropdown-toggle active'), 'Roles group not highlighted');
$html = (new MenuView('Permissions', ['Permissions']))->render();
$check(str_contains($html, 'href="/admin/permissions" class="dropdown-item active"'), 'Permission-only grant not accessible');
$html = (new MenuView('SectionCells', ['Sections']))->render();
$check(str_contains($html, 'href="/admin/sections" class="nav-link active"'), 'Cell workspace not highlighted');
$html = (new MenuView('Products', ['Sections'], null))->render(true);
$check(str_contains($html, 'href="/admin/sections" class="nav-link active"'), 'Collection workspace not highlighted');
$html = (new MenuView('Sections', ['Sections'], null))->render();
$check(!str_contains($html, 'nav-link active'), 'Unrelated application controller highlighted');
$html = (new MenuView('Tools', ['Tools']))->render();
$check(str_contains($html, 'href="/admin/tools" class="dropdown-item active"'), 'Sitemap not highlighted');
$html = (new MenuView('Dashboard', []))->render();
$check(!str_contains($html, '/admin/'), 'Restricted menu has internal links');
$check(str_contains($html, 'https://cakestart.dev/docs/'), 'Help unavailable');
echo "Admin menu smoke passed ($checks checks).\n";
