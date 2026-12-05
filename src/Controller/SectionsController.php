<?php
declare(strict_types=1);

namespace CakeStart\Controller;

use Cake\Core\App;
use Cake\Core\ContainerInterface;
use Cake\Controller\Exception\InvalidParameterException;
use Cake\Http\Exception\NotFoundException;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Core\Configure;
use Cake\Routing\Router;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;

class SectionsController extends AppController
{
    private ?ContainerInterface $applicationContainer = null;

    public function home(?ContainerInterface $container = null)
    {
        $this->applicationContainer = $container;
        return $this->loadSection('home') ?? $this->render('view');
    }

    public function view(string $path, ?ContainerInterface $container = null): ?ResponseInterface
    {
        $this->applicationContainer = $container;
        try {
            $response = $this->loadSection($path);
        } catch (NotFoundException | RecordNotFoundException | InvalidParameterException $e) {
            if (Configure::read('debug')) throw $e;

            if (trim($path, '/') === '404') throw $e;

            $response = $this->loadSection('404');
            return $this->notFoundResponse($response);
        }

        if (trim($path, '/') === '404') {
            return $this->notFoundResponse($response);
        }

        return $response;
    }

    private function notFoundResponse(?ResponseInterface $response): ?ResponseInterface
    {
        if ($response !== null) {
            return $response->withStatus(404)->withoutHeader('Location')->withHeader('X-Robots-Tag', 'noindex');
        }

        $this->setResponse($this->getResponse()->withStatus(404)->withHeader('X-Robots-Tag', 'noindex'));
        return null;
    }

    public function sitemap(?string $file = null)
    {
        $this->request->allowMethod(['get', 'head']);
        if ($file !== null && !preg_match('/^sitemap-[a-f0-9]{64}\.xml$/D', $file)) throw new NotFoundException();
        $path = WWW_ROOT . ($file ?? 'sitemap.xml');
        if (!is_file($path) || !is_readable($path)) throw new NotFoundException();

        // Static file fallback for requests forwarded to PHP.
        return $this->response->withFile($path)->withType('xml');
    }

    private function loadSection(string $path): ?ResponseInterface
    {
        $path = trim($path, '/');

        if ($path === '') {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        $sections = $this->fetchTable('CakeStart.Sections');

        $parts = explode('/', $path);
        $parentId = null;
        $section = null;
        $actionArgs = [];
        $sectionPath = [];
        $applicationAction = null;
        $isItemView = false;

        foreach ($parts as $i => $slug) {
            $found = null;

            if (preg_match('/^[a-z0-9-]+$/', $slug)) {
                $where = [
                    'slug' => $slug,
                    'is_enabled' => true,
                ];

                if ($parentId === null) {
                    $where['parent_id IS'] = null;
                } else {
                    $where['parent_id'] = $parentId;
                }

                $found = $sections->find()->where($where)->first();
            }

            if (!$found) {
                if (!$section || !$section->controller) {
                    throw new \Cake\Http\Exception\NotFoundException();
                }

                // Explicit action with positional arguments.
                if ($section->action) {
                    $applicationAction = $section->action;
                    $actionArgs = array_slice($parts, $i);
                    break;
                }

                // Resource mode: /section/item.html -> view($slug).
                if ($i !== count($parts) - 1) {
                    throw new \Cake\Http\Exception\NotFoundException();
                }

                $itemSlug = $slug;
                $suffix = trim((string)$section->item_suffix);

                if ($suffix !== '') {
                    if (!str_ends_with($itemSlug, $suffix)) {
                        throw new \Cake\Http\Exception\NotFoundException();
                    }

                    $itemSlug = substr($itemSlug, 0, -strlen($suffix));
                }

                if ($itemSlug === '' || !preg_match('/^[a-z0-9-]+$/', $itemSlug)) {
                    throw new \Cake\Http\Exception\NotFoundException();
                }

                $applicationAction = 'view';
                $actionArgs = [$itemSlug];
                $isItemView = true;
                break;
            }

            $section = $found;
            $parentId = $section->id;

            $sectionPath[] = [
                'id' => $section->id,
                'title' => $section->name,
                'url' => $section->slug === 'home' && $section->parent_id === null
                    ? '/'
                    : '/' . implode('/', array_slice($parts, 0, $i + 1)),
            ];
        }

        if ($section && $section->controller && $applicationAction === null) {
            $applicationAction = $section->action ?: 'index';
        }

        $breadcrumbs = [];

        $home = $sections->find()
            ->where([
                'slug' => 'home',
                'parent_id IS' => null,
                'is_enabled' => true,
            ])
            ->first();

        if ($home) {
            $breadcrumbs[] = [
                'id' => $home->id,
                'title' => $home->name,
                'url' => '/',
            ];
        }

        foreach ($sectionPath as $item) {
            if ($home && $item['id'] === $home->id) continue;
            $breadcrumbs[] = $item;
        }

        $navigation = $sections->find()
            ->where(['is_enabled' => true, 'is_in_menu' => true])
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])
            ->all()
            ->toArray();

        $sectionCells = [];

        if (!$isItemView) {
            $sectionCells = $this->fetchTable('CakeStart.SectionCells')->find()
                ->where([
                    'section_id' => $section->id,
                    'is_enabled' => true,
                ])
                ->orderBy([
                    'priority' => 'ASC',
                    'id' => 'ASC',
                ])
                ->all()
                ->toArray();
        }

        $application = $this->renderApplicationAction($section, $applicationAction, $actionArgs);
        $response = $application['response'] ?? $this->getResponse();

        // Preserve host headers and enforce the Section's indexing restriction.
        if (!$section->is_indexable || ($application['pageMeta']['is_indexable'] ?? true) === false
            || $response->getStatusCode() >= 400) {
            $response = $response->withAddedHeader('X-Robots-Tag', 'noindex');
        }

        if ($application['standalone']) {
            return $response;
        }

        // The layout changes the representation, so fragment validators are no longer valid.
        if ($application['response'] !== null) {
            foreach (['Content-Length', 'ETag', 'Content-MD5', 'Digest', 'Content-Digest', 'Repr-Digest'] as $header) {
                $response = $response->withoutHeader($header);
            }
        }
        $this->setResponse($response);
        $sectionContent = $application['response'] !== null ? (string)$response->getBody() : null;
        $pageMeta = $this->resolvePageMeta($section, $application['pageMeta'], array_slice($parts, 0, count($sectionPath)), $actionArgs, $isItemView);

        // The host controller supplies the resource breadcrumb.
        $pageBreadcrumb = $application['pageBreadcrumb'] ?? null;
        if (is_string($pageBreadcrumb) && trim($pageBreadcrumb) !== '') {
            $breadcrumbs[] = [
                'id' => null,
                'title' => trim($pageBreadcrumb),
                'url' => '/' . $path,
            ];
        }

        $layoutChain = $this->getLayoutChain($section->layout_id);

        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('section', 'navigation', 'breadcrumbs', 'layoutChain', 'sectionContent', 'sectionCells', 'pageMeta'));

        return null;
    }

    protected function resolvePageMeta(object $section, array $pageMeta, array $sectionSlugs, array $actionArgs, bool $isItemView): array
    {
        $isDetail = $isItemView || $actionArgs !== [];
        $pageMeta['title'] = ($pageMeta['title'] ?? null) ?: $section->meta_title ?: $section->title ?: $section->name;
        $pageMeta += [
            'description' => $isDetail ? null : $section->meta_description,
            'keywords' => $isDetail ? null : $section->meta_keywords,
        ];

        // Error pages must not advertise a canonical URL.
        if (($section->parent_id === null && $section->slug === '404') || $this->getResponse()->getStatusCode() >= 400) {
            $pageMeta['canonical'] = null;
        } else {
            $pageMeta['canonical'] = $this->resolveCanonicalUrl($pageMeta, $section, $sectionSlugs, $actionArgs, $isItemView);
        }

        return $pageMeta;
    }

    protected function resolveCanonicalUrl(array $pageMeta, object $section, array $sectionSlugs, array $actionArgs, bool $isItemView): ?string
    {
        $url = array_key_exists('canonical', $pageMeta) ? $pageMeta['canonical'] : $this->canonicalPath($section, $sectionSlugs, $actionArgs, $isItemView);
        if (!is_string($url) || $url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return null;

        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) $url = Router::url($url, true);
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) return null;

        return $url;
    }

    protected function canonicalPath(object $section, array $sectionSlugs, array $actionArgs, bool $isItemView): string
    {
        $path = '/' . implode('/', array_map('rawurlencode', $sectionSlugs));
        if ($isItemView) return $path . '/' . rawurlencode($actionArgs[0] . trim((string)$section->item_suffix));
        if ($actionArgs) return $path . '/' . implode('/', array_map('rawurlencode', $actionArgs));

        return $section->parent_id === null && $section->slug === 'home' ? '/' : $path . '/';
    }

    private function renderApplicationAction($section, ?string $action, array $args = []): array
    {
        if (!$section->controller && !$action) {
            return ['response' => null, 'standalone' => false, 'pageMeta' => [], 'pageBreadcrumb' => null];
        }

        if (!$section->controller || !$action) {
            throw new \RuntimeException('Section controller/action configuration is incomplete.');
        }

        if (
            !preg_match('/^[A-Z][A-Za-z0-9]*$/', $section->controller) ||
            !preg_match('/^[a-z][A-Za-z0-9]*$/', $action)
        ) {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        $prefix = trim((string)$section->prefix, '/');

        if ($prefix && !preg_match('#^[A-Z][A-Za-z0-9]*(?:/[A-Z][A-Za-z0-9]*)*$#', $prefix)) {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        $type = $prefix ? 'Controller/' . $prefix : 'Controller';
        $class = App::className($section->controller, $type, 'Controller');

        if (!$class) {
            throw new \Cake\Http\Exception\NotFoundException('Controller not found: ' . $section->controller);
        }

        $request = $this->getRequest()
            ->withParam('plugin', null)
            ->withParam('prefix', $prefix ?: null)
            ->withParam('controller', $section->controller)
            ->withParam('action', $action)
            ->withParam('pass', $args)
            ->withAttribute('section', $section);

        // Direct error-page rendering has no application container; do not dispatch a host controller without it.
        if ($this->applicationContainer === null) {
            throw new NotFoundException('Section controller requires the application container.');
        }

        $factory = new SectionControllerFactory($this->applicationContainer);
        $application = $factory->dispatch($request);
        $application['standalone'] = $application['standalone'] || !$this->isLayoutResponse($application['response']);

        return $application;
    }

    private function isLayoutResponse(ResponseInterface $response): bool
    {
        $status = $response->getStatusCode();
        $type = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]));

        return $response instanceof Response
            && $type === 'text/html'
            && $status >= 200
            && !in_array($status, [204, 205, 206], true)
            && ($status < 300 || $status >= 400)
            && !$response->hasHeader('Location')
            && !$response->hasHeader('Content-Disposition')
            && !$response->hasHeader('Content-Encoding')
            && !$response->hasHeader('Content-Range')
            && !$response->hasHeader('Accept-Ranges');
    }

    private function getLayoutChain(?int $layoutId): array
    {
        if (!$layoutId) return [];

        $items = $this->fetchTable('CakeStart.Layouts')->find()
            ->where(['is_enabled' => true])
            ->all()
            ->indexBy('id')
            ->toArray();

        $chain = [];
        $used = [];

        while ($layoutId && isset($items[$layoutId])) {
            if (isset($used[$layoutId])) {
                throw new \RuntimeException('Layout recursion detected.');
            }

            $used[$layoutId] = true;
            $layout = $items[$layoutId];
            $chain[] = $layout;
            $layoutId = $layout->parent_id;
        }

        return array_reverse($chain);
    }
}
