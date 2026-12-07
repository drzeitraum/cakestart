<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use Cake\View\Helper;
use CakeStart\Model\Entity\Section;
use CakeStart\Service\LocalizationService;

/** Public developer API for rendered Section pages. */
class CakeStartHelper extends Helper
{
    use LocatorAwareTrait;

    /** @var array<int, array{section: Section, url: string}>|null */
    private ?array $legacyPages = null;

    /** Return the current Section, including on a collection detail page. */
    public function section(): ?Section
    {
        $section = $this->getView()->getRequest()->getAttribute('section') ?? $this->getView()->get('section');

        return $section instanceof Section ? $section : null;
    }

    /** Return the effective language of the current Section, or null outside a Section page. */
    public function locale(): ?string
    {
        return $this->section() ? $this->context('sectionLocale') : null;
    }

    /** Return the current language's public home URL, including the application base path. */
    public function homeUrl(): ?string
    {
        $home = $this->context('sectionHome');

        return $this->section() && isset($home['url']) ? Router::url($home['url']) : null;
    }

    /** Return a reachable Section URL in the current language, including non-menu pages. */
    public function sectionUrl(int $id): ?string
    {
        $page = $this->pages()[$id] ?? null;

        return $page ? Router::url($page['url']) : null;
    }

    /**
     * Return the main menu, or the direct menu children of a specified Section.
     * Active includes ancestors; current identifies the current Section, not a resource detail.
     *
     * @return list<array{id: int, name: string, url: string, section: Section, active: bool, current: bool}>
     */
    public function navigation(?int $parentId = null): array
    {
        $current = $this->section();
        if (!$current) {
            return [];
        }

        $pages = $this->pages();
        if ($parentId !== null && !isset($pages[$parentId])) {
            return [];
        }

        $home = $this->context('sectionHome');
        $homeId = isset($home['id']) ? (int)$home['id'] : null;
        $root = isset($home['url']) && $home['url'] !== '/' ? $homeId : null;
        $activeIds = array_column($this->breadcrumbs(), 'id');
        $result = [];

        foreach ($pages as $page) {
            $section = $page['section'];
            $id = (int)$section->id;
            $parent = $section->parent_id === null ? null : (int)$section->parent_id;
            $mainHome = $parentId === null && $id === $homeId;
            if (!$section->is_in_menu || (!$mainHome && $parent !== ($parentId ?? $root))) {
                continue;
            }

            $result[] = [
                'id' => $id,
                'name' => (string)$section->name,
                'url' => Router::url($page['url']),
                'section' => $section,
                'active' => $id === (int)$current->id || ($id !== $homeId && in_array($id, $activeIds, true)),
                'current' => $id === (int)$current->id,
            ];
        }

        usort($result, static fn(array $a, array $b): int =>
            [$a['section']->priority, $a['id']] <=> [$b['section']->priority, $b['id']]);

        return $result;
    }

    /** @return list<array{id: int|null, title: string, url: string, current: bool}> */
    public function breadcrumbs(): array
    {
        $result = [];
        if ($this->section()) {
            $crumbs = $this->pageContext()['breadcrumbs'] ?? [];
            $last = array_key_last($crumbs);
            foreach ($crumbs as $index => $crumb) {
                $result[] = [
                    'id' => $crumb['id'] === null ? null : (int)$crumb['id'],
                    'title' => (string)$crumb['title'],
                    'url' => Router::url($crumb['url']),
                    'current' => $index === $last,
                ];
            }
        }

        return $result;
    }

    /**
     * Return resolved page metadata, including canonical and hreflang when present.
     *
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return $this->pageContext()['pageMeta'] ?? [];
    }

    /** @return array<string, array{label: string, url: string, current: bool}> */
    public function languages(): array
    {
        $links = $this->pageContext()['languageLinks'] ?? [];
        foreach ($links as &$link) {
            $link['url'] = Router::url($link['url']);
        }
        unset($link);

        return $links;
    }

    /**
     * Return the enabled Cells provided for the current page.
     *
     * @return list<\CakeStart\Model\Entity\SectionCell>
     */
    public function cells(): array
    {
        return $this->section() ? ($this->context('sectionCells', 'sectionCellConfigs') ?? []) : [];
    }

    /** Return the public URL of a saved collection item using the existing Collection helper. */
    public function itemUrl(EntityInterface $item, bool $full = false): ?string
    {
        /** @var CollectionHelper $collection */
        $collection = $this->getView()->loadHelper('CakeStart.Collection');

        return $collection->url($item, $full);
    }

    /** Resolve the host template context using the same rules as the final layout. */
    private function pageContext(): array
    {
        if (!$this->section()) {
            return [];
        }

        $view = $this->getView();
        if ($this->isFragment()) {
            $resolve = $view->getRequest()->getAttribute('sectionPageContext');
            if ($resolve instanceof \Closure) {
                return $resolve((array)$view->get('pageMeta', []), $view->get('pageBreadcrumb'), $view->getResponse());
            }

            return ['breadcrumbs' => $view->getRequest()->getAttribute('sectionBreadcrumbs', [])];
        }

        return [
            'breadcrumbs' => $view->get('breadcrumbs', []),
            'pageMeta' => $view->get('pageMeta', []),
            'languageLinks' => $view->get('languageLinks', []),
        ];
    }

    /** The host template is rendered before the final Section layout. */
    private function isFragment(): bool
    {
        return $this->getView()->getRequest()->getAttribute('section') instanceof Section;
    }

    private function context(string $name, ?string $attribute = null): mixed
    {
        if ($this->isFragment()) {
            return $this->getView()->getRequest()->getAttribute($attribute ?? $name);
        }

        return $this->getView()->get($name);
    }

    /** Reuse the resolved public pages; load the reachable tree once for legacy single-language sites. */
    private function pages(): array
    {
        if (!$this->section()) {
            return [];
        }

        $pages = $this->getView()->getRequest()->getAttribute('sectionPages');
        if (is_array($pages)) {
            return $pages;
        }
        if ($this->legacyPages === null) {
            $sections = $this->fetchTable('CakeStart.Sections');
            $rows = $this->getView()->getRequest()->getAttribute('sectionEnabledRows');
            $tree = (new LocalizationService($sections))->publicTree(is_array($rows) ? $rows : $sections->find()
                ->where(['is_enabled' => true])->all());
            $this->legacyPages = [];
            foreach ($tree as $id => $entry) {
                $section = $entry['section'];
                if ($section->parent_id === null && $section->slug === '404') {
                    continue;
                }
                $this->legacyPages[$id] = [
                    'section' => $section,
                    'url' => $section->parent_id === null && $section->slug === 'home' ? '/' : $entry['path'] . '/',
                ];
            }
        }

        return $this->legacyPages;
    }
}
