<?php
declare(strict_types=1);

namespace CakeStart\Service;

use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use CakeStart\Model\Table\SectionsTable;
use RuntimeException;

class LocalizationService
{
    public function __construct(private SectionsTable $sections)
    {
    }

    /** Resolve the closest explicit language, or the configured default. */
    public function localeFor(EntityInterface $section): string
    {
        $defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
        if (!Configure::read('CakeStart.Localization.enabled', false)) {
            return $defaultLocale;
        }

        $visited = [];
        while (true) {
            if (isset($visited[$section->id])) {
                throw new RuntimeException('Circular section hierarchy.');
            }
            $visited[$section->id] = true;
            if ($section->locale !== null && $section->locale !== '') {
                return $section->locale;
            }
            if ($section->parent_id === null) {
                return $defaultLocale;
            }
            $section = $this->sections->find()->select(['id', 'parent_id', 'locale'])
                ->where(['id' => $section->parent_id])->first();
            if (!$section) {
                throw new RuntimeException('Missing parent section.');
            }
        }
    }

    /** Build the reachable public tree, including non-menu pages. */
    public function publicTree(iterable $sections): array
    {
        $children = [];
        foreach ($sections as $section) {
            if ($section->parent_id === null && SectionsTable::isReservedRootSlug((string)$section->slug)) {
                continue;
            }
            if ($section->is_enabled && preg_match('/^[a-z0-9-]+$/D', (string)$section->slug)) {
                $children[(int)$section->parent_id][] = $section;
            }
        }

        $tree = [];
        $walk = function (int $parentId, string $locale, string $path) use (&$walk, &$tree, $children): void {
            foreach ($children[$parentId] ?? [] as $section) {
                $id = (int)$section->id;
                if (isset($tree[$id])) {
                    continue;
                }
                $effectiveLocale = $section->locale ?: $locale;
                $sectionPath = $path . '/' . $section->slug;
                $tree[$id] = ['section' => $section, 'locale' => $effectiveLocale, 'path' => $sectionPath];
                $walk($id, $effectiveLocale, $sectionPath);
            }
        };
        $walk(0, (string)Configure::read('CakeStart.Localization.defaultLocale', 'en'), '');

        return $tree;
    }

    /** Find a unique published system page for a language. */
    public function systemPage(array $tree, string $locale, string $type): ?array
    {
        $matches = array_filter($tree, static fn(array $entry): bool =>
            $entry['locale'] === $locale && $entry['section']->page_type === $type);

        return count($matches) === 1 ? reset($matches) : null;
    }


    /** Return unambiguous published members of the explicit translation group. */
    public function translations(array $tree, EntityInterface $section): array
    {
        if ($section->page_type === '404' || !isset($tree[$section->id])) {
            return [];
        }
        $sourceId = (int)($section->translation_parent_id ?: $section->id);
        $groups = [];
        foreach ($tree as $entry) {
            $candidate = $entry['section'];
            if ((int)($candidate->translation_parent_id ?: $candidate->id) !== $sourceId
                || $candidate->page_type !== $section->page_type) {
                continue;
            }
            $groups[$entry['locale']][] = $this->publicPage($entry);
        }
        $result = [];
        foreach ($groups as $locale => $members) {
            if (count($members) === 1) {
                $result[$locale] = $members[0];
            }
        }
        $currentLocale = $tree[$section->id]['locale'];

        return isset($result[$currentLocale]) ? $result : [];
    }

    /** Published language homes are navigation fallbacks, not SEO equivalents. */
    public function languageHomes(array $tree): array
    {
        $result = [];
        foreach (array_unique(array_column($tree, 'locale')) as $locale) {
            $home = $this->systemPage($tree, $locale, 'home');
            if ($home !== null) {
                $result[$locale] = $this->publicPage($home);
            }
        }

        return $result;
    }

    private function publicPage(array $entry): array
    {
        $section = $entry['section'];
        $defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');

        return [
            'section' => $section,
            'url' => $section->page_type === 'home' && $entry['locale'] === $defaultLocale
                ? '/' : $entry['path'] . '/',
            'is_indexable' => (bool)$section->is_indexable,
        ];
    }

    /** Validate system roles against the prospective hierarchy, including disabled sections. */
    public function hasUniqueSystemPages(array $sections): bool
    {
        $roles = [];
        $defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
        foreach ($sections as $section) {
            $type = $section->page_type;
            if (!in_array($type, ['home', '404'], true)) {
                continue;
            }
            if ($type === 'home' && $section->parent_id !== null) {
                return false;
            }

            $current = $section;
            $visited = [];
            while (!$current->locale && $current->parent_id !== null) {
                $parentId = (int)$current->parent_id;
                if (isset($visited[$parentId]) || !isset($sections[$parentId])) {
                    return false;
                }
                $visited[$parentId] = true;
                $current = $sections[$parentId];
            }
            $locale = $current->locale ?: $defaultLocale;
            if (isset($roles[$locale][$type])) {
                return false;
            }
            $roles[$locale][$type] = true;
        }

        return true;
    }

}
