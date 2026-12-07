<?php
declare(strict_types=1);

namespace CakeStart\Controller;

use Cake\Core\App;
use Cake\Core\ContainerInterface;
use Cake\Controller\Exception\InvalidParameterException;
use Cake\Controller\Exception\MissingActionException;
use Cake\Http\Exception\MissingControllerException;
use Cake\Http\Exception\NotFoundException;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Core\Configure;
use Cake\Routing\Router;
use Cake\Http\Response;
use Cake\I18n\I18n;
use CakeStart\Service\LocalizationService;
use CakeStart\Model\Table\SectionsTable;
use Psr\Http\Message\ResponseInterface;
use function Cake\I18n\__d;

class SectionsController extends AppController
{
    private ?ContainerInterface $applicationContainer = null;

    private ?array $sectionRows = null;
    private ?array $publicTree = null;
    private ?string $resolvedLocale = null;

    private function localizationEnabled(): bool
    {
        return (bool)Configure::read('CakeStart.Localization.enabled', false);
    }

    private function defaultLocale(): string
    {
        return (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
    }

    private function sectionRows(): array
    {
        return $this->sectionRows ??= $this->fetchTable('CakeStart.Sections')->publicSnapshot();
    }

    private function publicTree(): array
    {
        if ($this->publicTree === null) {
            $sections = $this->fetchTable('CakeStart.Sections');
            $this->publicTree = (new LocalizationService($sections))->publicTree($this->sectionRows());
        }

        return $this->publicTree;
    }

    private function systemPage(string $locale, string $type): ?array
    {
        return (new LocalizationService($this->fetchTable('CakeStart.Sections')))
            ->systemPage($this->publicTree(), $locale, $type);
    }

    public function home(?ContainerInterface $container = null)
    {
        $this->applicationContainer = $container;
        $path = $this->localizationEnabled()
            ? ($this->systemPage($this->defaultLocale(), 'home')['path'] ?? throw new NotFoundException())
            : 'home';

        return $this->loadSection($path) ?? $this->render('view');
    }

    public function view(string $path, ?ContainerInterface $container = null): ?ResponseInterface
    {
        $this->applicationContainer = $container;
        try {
            $response = $this->loadSection($path);
        } catch (NotFoundException | RecordNotFoundException | InvalidParameterException | MissingActionException | MissingControllerException $e) {
            if (Configure::read('debug')) throw $e;

            $fallback = '404';
            if ($this->localizationEnabled()) {
                $locale = $this->resolvedLocale ?? $this->defaultLocale();
                $page = $this->systemPage($locale, '404') ?? $this->systemPage($this->defaultLocale(), '404');
                if ($page === null) {
                    throw $e;
                }
                $fallback = $page['path'];
            }
            if (trim($path, '/') === trim($fallback, '/')) {
                throw $e;
            }

            $response = $this->loadSection($fallback);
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

        $localized = $this->localizationEnabled();
        $this->resolvedLocale = $this->defaultLocale();
        $parts = explode('/', $path);
        if (SectionsTable::isReservedRootSlug($parts[0])) {
            throw new NotFoundException();
        }
        $parentId = null;
        $section = null;
        $actionArgs = [];
        $sectionPath = [];
        $applicationAction = null;
        $isItemView = false;

        foreach ($parts as $i => $slug) {
            $found = null;

            if (preg_match('/^[a-z0-9-]+$/', $slug)) {
                foreach ($this->sectionRows() as $candidate) {
                    $candidateParent = $candidate->parent_id === null ? null : (int)$candidate->parent_id;
                    if ($candidateParent === $parentId && $candidate->slug === $slug) {
                        $found = $candidate;
                        break;
                    }
                }
                if ($found && !$found->is_enabled) {
                    throw new NotFoundException();
                }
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

            $section = clone $found;
            $parentId = (int)$section->id;
            if ($localized && $section->locale) {
                $this->resolvedLocale = $section->locale;
            }

            $sectionPath[] = [
                'id' => $section->id,
                'title' => $section->name,
                'url' => $this->canonicalPath($section, array_slice($parts, 0, $i + 1), [], false),
            ];
        }

        if ($section && $section->controller && $applicationAction === null) {
            $applicationAction = $section->action ?: 'index';
        }

        $breadcrumbs = [];

        $sectionLocale = $this->resolvedLocale;
        $sectionHome = null;
        $sectionPages = null;
        $sectionTranslations = [];
        $languageHomes = [];
        if ($localized) {
            $tree = $this->publicTree();
            $localization = new LocalizationService($sections);
            $sectionTranslations = $localization->translations($tree, $section);
            $languageHomes = $localization->languageHomes($tree);
            $homeEntry = $this->systemPage($sectionLocale, 'home');
            $home = $homeEntry['section'] ?? null;
            $sectionHome = $homeEntry ? [
                'id' => $home->id,
                'url' => $sectionLocale === $this->defaultLocale() ? '/' : $homeEntry['path'] . '/',
            ] : null;
            $navigation = [];
            $sectionPages = [];
            foreach ($tree as $entry) {
                $item = $entry['section'];
                if ($entry['locale'] !== $sectionLocale || $item->page_type === '404') {
                    continue;
                }
                $sectionPages[$item->id] = [
                    'section' => $item,
                    'url' => $home && $item->id === $home->id ? $sectionHome['url'] : $entry['path'] . '/',
                ];
                if ($item->is_in_menu) {
                    $navigation[] = $item;
                }
            }
            // Preserve the global navigation ordering used by existing layouts.
            usort($navigation, static fn($a, $b): int => [$a->priority, $a->id] <=> [$b->priority, $b->id]);
            I18n::setLocale($sectionLocale);
        } else {
            $home = null;
            $navigation = [];
            $tree = $this->publicTree();
            foreach ($this->sectionRows() as $item) {
                if (!isset($tree[$item->id])) {
                    continue;
                }
                if ($item->parent_id === null && $item->slug === 'home') {
                    $home = $item;
                }
                if ($item->is_in_menu) {
                    $navigation[] = $item;
                }
            }
            $sectionHome = $home ? ['id' => $home->id, 'url' => '/'] : null;
        }

        if ($home) {
            $breadcrumbs[] = [
                'id' => $home->id,
                'title' => $localized ? __d('cake_start', 'Home') : $home->name,
                'url' => $sectionHome['url'],
            ];
        }
        foreach ($sectionPath as $item) {
            if ($home && $item['id'] === $home->id) {
                continue;
            }
            if ($localized && ($tree[$item['id']]['locale'] ?? null) !== $sectionLocale) {
                continue;
            }
            $breadcrumbs[] = $item;
        }

        $enabledRows = [];
        $allRows = [];
        $childSlugs = [];
        foreach ($this->sectionRows() as $item) {
            $allRows[$item->id] = $item;
            if ($item->parent_id !== null) {
                $childSlugs[(int)$item->parent_id][$item->slug] = true;
            }
            if ($item->is_enabled) {
                $enabledRows[$item->id] = $item;
            }
        }
        $this->setRequest($this->getRequest()->withAttribute('sectionEnabledRows', $enabledRows)
            ->withAttribute('sectionAllRows', $allRows)
            ->withAttribute('sectionChildSlugs', $childSlugs)
            ->withAttribute('sectionLocale', $sectionLocale)
            ->withAttribute('sectionHome', $sectionHome)
            ->withAttribute('sectionPages', $sectionPages)
            ->withAttribute('sectionTranslations', $sectionTranslations)
            ->withAttribute('sectionBreadcrumbs', $breadcrumbs));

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

        $this->setRequest($this->getRequest()->withAttribute('sectionCellConfigs', $sectionCells));

        $sectionSlugs = array_slice($parts, 0, count($sectionPath));
        $canonicalPath = $this->canonicalPath($section, $sectionSlugs, $actionArgs, $isItemView);

        // The host View can resolve its page context after the action sets its metadata.
        $resolveContext = function (array $metadata, mixed $breadcrumb, ResponseInterface $response) use (
            $section, $sectionSlugs, $actionArgs, $isItemView, $localized, $sectionTranslations,
            $languageHomes, $sectionLocale, $canonicalPath, $breadcrumbs
        ): array {
            $response = $this->applyPageRestrictions($section, $metadata, $response);
            $pageMeta = $this->resolvePageMeta($section, $metadata, $sectionSlugs, $actionArgs, $isItemView, $response);
            $languageLinks = [];
            if ($localized) {
                // Resource translations must be supplied by the host controller.
                $equivalents = $isItemView || $actionArgs !== []
                    ? (array)($metadata['translations'] ?? []) : $sectionTranslations;
                $languageLinks = $this->resolveLanguageLinks($languageHomes, $equivalents, $sectionLocale);
                $pageMeta['hreflang'] = $this->resolveHreflang($equivalents, $sectionLocale, $canonicalPath, $pageMeta, $response);
            }
            unset($pageMeta['translations']);

            $crumbs = $breadcrumbs;
            if ($isItemView || $actionArgs !== []) {
                // A custom label is preferred; otherwise use the supplied title or last route argument.
                $title = is_string($breadcrumb) ? trim($breadcrumb) : '';
                if ($title === '') {
                    $title = trim((string)($metadata['title'] ?? ''));
                }
                if ($title === '') {
                    $title = (string)end($actionArgs);
                }
                $crumbs[] = ['id' => null, 'title' => $title, 'url' => $canonicalPath];
            } elseif (is_string($breadcrumb) && trim($breadcrumb) !== '' && $crumbs !== []) {
                $crumbs[array_key_last($crumbs)]['title'] = trim($breadcrumb);
            }

            return ['pageMeta' => $pageMeta, 'languageLinks' => $languageLinks, 'breadcrumbs' => $crumbs];
        };
        $this->setRequest($this->getRequest()->withAttribute('sectionPageContext', $resolveContext));

        $application = $this->renderApplicationAction($section, $applicationAction, $actionArgs);
        $response = $application['response'] ?? $this->getResponse();

        $response = $this->applyPageRestrictions($section, $application['pageMeta'], $response);

        if ($application['standalone']) {
            return $response;
        }

        $redirect = $this->canonicalRedirect($response, $canonicalPath);
        if ($redirect !== null) {
            return $redirect;
        }

        // The layout changes the representation, so fragment validators are no longer valid.
        if ($application['response'] !== null) {
            foreach (['Content-Length', 'ETag', 'Content-MD5', 'Digest', 'Content-Digest', 'Repr-Digest'] as $header) {
                $response = $response->withoutHeader($header);
            }
        }
        $this->setResponse($response);
        $this->setRequest($this->getRequest()->withoutAttribute('sectionPageContext'));
        $sectionContent = $application['response'] !== null ? (string)$response->getBody() : null;
        $context = $resolveContext($application['pageMeta'], $application['pageBreadcrumb'], $response);
        $pageMeta = $context['pageMeta'];
        $languageLinks = $context['languageLinks'];
        $breadcrumbs = $context['breadcrumbs'];

        $layoutChain = $this->getLayoutChain($section->layout_id);

        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('section', 'navigation', 'breadcrumbs', 'layoutChain', 'sectionContent', 'sectionCells', 'pageMeta', 'sectionLocale', 'sectionHome', 'languageLinks'));

        return null;
    }

    private function applyPageRestrictions(object $section, array $metadata, ResponseInterface $response): ResponseInterface
    {
        if (($this->localizationEnabled() && $section->page_type === '404')
            || ($section->parent_id === null && $section->slug === '404')) {
            $response = $response->withStatus(404)->withoutHeader('Location');
        }
        if ((!$section->is_indexable || ($metadata['is_indexable'] ?? true) === false
            || $response->getStatusCode() >= 400)
            && !str_contains(strtolower($response->getHeaderLine('X-Robots-Tag')), 'noindex')) {
            $response = $response->withAddedHeader('X-Robots-Tag', 'noindex');
        }

        return $response;
    }

    protected function resolveLanguageLinks(array $homes, array $equivalents, string $locale): array
    {
        $links = [];
        $labels = (array)Configure::read('CakeStart.Localization.locales', []);
        foreach ($labels as $language => $label) {
            if (!isset($homes[$language])) {
                continue;
            }
            $entry = $equivalents[$language] ?? $homes[$language];
            $url = $this->localTranslationUrl($entry['url'] ?? null);
            if ($url !== null) {
                $links[$language] = ['label' => $label, 'url' => $url, 'current' => $language === $locale];
            }
        }

        return count($links) > 1 ? $links : [];
    }

    protected function resolveHreflang(array $equivalents, string $locale, string $currentPath, array $pageMeta, ?ResponseInterface $response = null): array
    {
        $response ??= $this->getResponse();
        if ($response->getStatusCode() >= 400
            || str_contains(strtolower($response->getHeaderLine('X-Robots-Tag')), 'noindex')
            || ($pageMeta['canonical'] ?? null) !== Router::url($currentPath, true)) {
            return [];
        }
        $links = [];
        foreach ($equivalents as $language => $entry) {
            if (!preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/D', (string)$language)
                || empty($entry['is_indexable'])) {
                continue;
            }
            $url = $this->localTranslationUrl($entry['url'] ?? null);
            if ($url !== null) {
                $links[$language] = Router::url($url, true);
            }
        }
        if (($links[$locale] ?? null) !== $pageMeta['canonical'] || count($links) < 2) {
            return [];
        }
        ksort($links);

        return $links;
    }

    private function localTranslationUrl(mixed $url): ?string
    {
        return is_string($url) && preg_match('#^/(?!/)(?:[a-zA-Z0-9._~%/-]*)$#D', $url)
            && !str_contains($url, '//') && !preg_match('#(?:^|/)\.\.?(?:/|$)#', $url) ? $url : null;
    }

    protected function resolvePageMeta(object $section, array $pageMeta, array $sectionSlugs, array $actionArgs, bool $isItemView, ?ResponseInterface $response = null): array
    {
        $response ??= $this->getResponse();
        $isDetail = $isItemView || $actionArgs !== [];
        $pageMeta['title'] = ($pageMeta['title'] ?? null) ?: $section->meta_title ?: $section->title ?: $section->name;
        $pageMeta += [
            'description' => $isDetail ? null : $section->meta_description,
            'keywords' => $isDetail ? null : $section->meta_keywords,
        ];

        // Error pages must not advertise a canonical URL.
        if (($section->parent_id === null && $section->slug === '404') || ($this->localizationEnabled() && $section->page_type === '404') || $response->getStatusCode() >= 400) {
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

        if ($this->localizationEnabled() && $section->page_type === 'home' && $this->resolvedLocale === $this->defaultLocale()) {
            return '/';
        }

        return $section->parent_id === null && $section->slug === 'home' ? '/' : $path . '/';
    }

    private function canonicalRedirect(ResponseInterface $response, string $path): ?ResponseInterface
    {
        $request = $this->getRequest();
        $uri = $request->getUri();
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)
            || $response->getStatusCode() !== 200 || !$this->isLayoutResponse($response)
            || $uri->getPath() === $path) {
            return null;
        }

        // CakePHP removes the application base from the request URI path.
        $location = Router::url($path);
        if ($uri->getQuery() !== '') {
            $location .= '?' . $uri->getQuery();
        }

        $response = $response->withStatus(301)->withHeader('Location', $location)->withStringBody('');
        foreach (['Content-Length', 'ETag', 'Content-MD5', 'Digest', 'Content-Digest', 'Repr-Digest'] as $header) {
            $response = $response->withoutHeader($header);
        }

        return $response;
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
