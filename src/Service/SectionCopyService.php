<?php
declare(strict_types=1);

namespace CakeStart\Service;

use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use CakeStart\Model\Table\SectionsTable;
use CakeStart\Model\Table\SectionCellsTable;
use DomainException;

class SectionCopyService
{
    private const SECTION_FIELDS = [
        'layout_id', 'name', 'slug', 'title', 'content', 'controller', 'action', 'prefix',
        'item_suffix', 'meta_title', 'meta_description', 'meta_keywords', 'is_in_menu',
        'is_indexable', 'is_in_sitemap', 'sitemap_changefreq', 'sitemap_priority', 'priority',
    ];

    private const CELL_FIELDS = ['cell', 'action', 'template', 'priority', 'is_enabled'];

    public function __construct(
        private SectionsTable $sections,
        private SectionCellsTable $cells,
    ) {
    }

    public function copy(
        int $sourceId,
        ?int $parentId,
        string $name,
        string $slug,
        bool $includeChildren = false,
        ?string $translationLocale = null,
    ): EntityInterface
    {
        $connection = $this->sections->getConnection();
        if ($this->cells->getConnection() !== $connection) {
            throw new \RuntimeException('Sections and Cells must share a database connection.');
        }

        return $connection->transactional(function () use ($sourceId, $parentId, $name, $slug, $includeChildren, $translationLocale): EntityInterface {
            $source = $this->sections->get($sourceId);
            $this->validateDestination($sourceId, $parentId);

            $siblings = $parentId === null ? ['parent_id IS' => null] : ['parent_id' => $parentId];
            if (($parentId === null && (in_array($slug, ['home', '404'], true) || SectionsTable::isReservedRootSlug($slug)))
                || $this->sections->exists($siblings + ['slug' => $slug])) {
                throw new DomainException(__('A section with this URL already exists in the destination.'));
            }
            $last = $this->sections->find()->select(['priority'])->where($siblings)
                ->orderBy(['priority' => 'DESC'])->first();
            $priority = $last ? (int)$last->priority + 1 : 0;

            // Snapshot the source before writing any copies.
            $sources = $this->sourceTree($source, $includeChildren);
            if ($translationLocale !== null) {
                $this->validateTranslationCopy($sources, $parentId, $translationLocale);
            }
            $sourceCells = [];
            foreach (array_chunk(array_keys($sources), 500) as $ids) {
                foreach ($this->cells->find()->where(['section_id IN' => $ids])->all() as $cell) {
                    $sourceCells[(int)$cell->section_id][] = $cell;
                }
            }

            $copiedIds = [];
            $root = null;
            foreach ($sources as $id => $section) {
                $data = $section->extract(self::SECTION_FIELDS);
                $data['is_enabled'] = false;
                if ($translationLocale !== null) {
                    $data['locale'] = $id === $sourceId ? $translationLocale : null;
                    $data['page_type'] = $section->page_type ?? 'regular';
                    $data['translation_parent_id'] = (int)($section->translation_parent_id ?: $id);
                    $data['is_indexable'] = false;
                    $data['is_in_sitemap'] = false;
                }
                if ($id === $sourceId) {
                    $data['parent_id'] = $parentId;
                    $data['name'] = $name;
                    $data['slug'] = $slug;
                    $data['priority'] = $priority;
                } else {
                    $data['parent_id'] = $copiedIds[(int)$section->parent_id];
                }

                $copy = $this->sections->newEntity($data, ['associated' => []]);
                $this->sections->saveOrFail($copy, ['atomic' => false, 'associated' => []]);
                $copiedIds[$id] = (int)$copy->id;
                $root ??= $copy;

                foreach ($sourceCells[$id] ?? [] as $cell) {
                    $cellData = $cell->extract(self::CELL_FIELDS);
                    $cellData['section_id'] = $copy->id;
                    $cellCopy = $this->cells->newEntity($cellData, ['associated' => []]);
                    $cellCopy->set('params', $cell->params);
                    $this->cells->saveOrFail($cellCopy, ['atomic' => false, 'associated' => []]);
                }
            }

            return $root;
        });
    }

    private function validateTranslationCopy(array $sources, ?int $parentId, string $locale): void
    {
        $locales = (array)Configure::read('CakeStart.Localization.locales', []);
        $defaultLocale = (string)Configure::read('CakeStart.Localization.defaultLocale', 'en');
        if (!Configure::read('CakeStart.Localization.enabled', false)
            || ($locale !== $defaultLocale && !array_key_exists($locale, $locales))) {
            throw new DomainException(__('Select a configured translation language.'));
        }

        $localization = new LocalizationService($this->sections);
        $sourceLocale = $localization->localeFor(reset($sources));
        if ($sourceLocale === $locale) {
            throw new DomainException(__('Select a different translation language.'));
        }
        if ($parentId !== null && $localization->localeFor($this->sections->get($parentId)) !== $locale) {
            throw new DomainException(__('The destination parent must use the translation language.'));
        }

        $originals = [];
        foreach ($sources as $id => $section) {
            if ($localization->localeFor($section) !== $sourceLocale) {
                throw new DomainException(__('A translation copy must contain only one source language.'));
            }
            $originalId = (int)($section->translation_parent_id ?: $id);
            if (isset($originals[$originalId])) {
                throw new DomainException(__('The source branch contains duplicate translation sources.'));
            }
            $originals[$originalId] = true;
            $original = $this->sections->get($originalId);
            if ($localization->localeFor($original) === $locale) {
                throw new DomainException(__('A translation already exists in the destination language.'));
            }
        }
        foreach (array_chunk(array_keys($originals), 500) as $ids) {
            $translations = $this->sections->find()->where(['translation_parent_id IN' => $ids])->all();
            foreach ($translations as $translation) {
                if ($localization->localeFor($translation) === $locale) {
                    throw new DomainException(__('A translation already exists in the destination language.'));
                }
            }
        }
    }

    private function validateDestination(int $sourceId, ?int $parentId): void
    {
        $visited = [$sourceId => true];
        while ($parentId !== null) {
            if (isset($visited[$parentId])) {
                throw new DomainException(__('A section cannot be copied into itself or its descendants.'));
            }
            $visited[$parentId] = true;
            $parent = $this->sections->find()->select(['parent_id'])->where(['id' => $parentId])->first();
            if (!$parent) {
                throw new DomainException(__('The selected parent section does not exist.'));
            }
            $parentId = $parent->parent_id === null ? null : (int)$parent->parent_id;
        }
    }

    private function sourceTree(EntityInterface $source, bool $includeChildren): array
    {
        $sources = [(int)$source->id => $source];
        if (!$includeChildren) {
            return $sources;
        }

        $level = [(int)$source->id];
        while ($level) {
            $next = [];
            foreach (array_chunk($level, 500) as $ids) {
                $children = $this->sections->find()->where(['parent_id IN' => $ids])
                    ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->all();
                foreach ($children as $child) {
                    $id = (int)$child->id;
                    if (isset($sources[$id])) {
                        throw new DomainException(__('Circular section hierarchy.'));
                    }
                    $sources[$id] = $child;
                    $next[] = $id;
                }
            }
            $level = $next;
        }

        return $sources;
    }
}
