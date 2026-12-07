<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use ArrayObject;
use Cake\Core\App;
use Cake\Core\Configure;
use Cake\Datasource\EntityInterface;
use Cake\Database\Expression\QueryExpression;
use Closure;
use Cake\Event\EventInterface;
use Cake\I18n\DateTime;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\Routing\Router;
use Cake\Validation\Validator;
use CakeStart\Contract\SectionCollectionInterface;
use CakeStart\Service\LocalizationService;
use CakeStart\Service\SectionSnapshot;
use CakeStart\Controller\Admin\AppController as AdminController;
use RuntimeException;

class SectionsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cs_sections');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->addBehavior('CakeStart.HtmlSanitizer', ['fields' => ['content']]);

        $this->belongsTo('Layouts', [
            'className' => 'CakeStart.Layouts',
            'foreignKey' => 'layout_id',
        ]);

        $this->belongsTo('ParentSections', [
            'className' => 'CakeStart.Sections',
            'foreignKey' => 'parent_id',
        ]);

        $this->hasMany('ChildSections', [
            'className' => 'CakeStart.Sections',
            'foreignKey' => 'parent_id',
            'sort' => ['ChildSections.priority' => 'ASC'],
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);

        $this->hasMany('SectionCells', [
            'className' => 'CakeStart.SectionCells',
            'foreignKey' => 'section_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
    }

    /** Load one ordered snapshot for public routing and URL generation. */
    public function publicSnapshot(): array
    {
        $load = function (): array {
            return $this->find()->orderBy(['priority' => 'ASC', 'id' => 'ASC'])->all()->toArray();
        };
        if (!Configure::read('CakeStart.SectionCache.enabled', false) || !SectionSnapshot::available()) {
            return $load();
        }
        $connection = $this->getConnection();
        if ($connection->inTransaction() || $connection->getReadDriver() !== $connection->getWriteDriver()) {
            return $load();
        }

        return SectionSnapshot::remember($this->snapshotKey(), $load);
    }

    private function snapshotKey(): string
    {
        $connection = $this->getConnection();
        $config = $connection->config();

        return 'sections_v1_' . substr(hash('sha256', serialize([
            $connection->configName(), $this->getTable(), $config['database'] ?? null,
            $config['host'] ?? null, $config['port'] ?? null,
            $config['unix_socket'] ?? null, $config['schema'] ?? null, $config['url'] ?? null,
        ])), 0, 40);
    }

    /** Invalidate only after the outermost transaction commits, including branch copies and moves. */
    public function invalidatePublicSnapshot(): void
    {
        if (!SectionSnapshot::available()) {
            return;
        }
        $key = $this->snapshotKey();
        $this->getConnection()->afterCommit(static function () use ($key): void {
            SectionSnapshot::invalidate($key);
        });
    }

    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $this->invalidatePublicSnapshot();
    }

    public function afterDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $this->invalidatePublicSnapshot();
    }

    public function updateAll(
        QueryExpression|Closure|array|string $fields,
        QueryExpression|Closure|array|string|null $conditions,
    ): int {
        $count = parent::updateAll($fields, $conditions);
        if ($count > 0) {
            $this->invalidatePublicSnapshot();
        }

        return $count;
    }

    public function deleteAll(QueryExpression|Closure|array|string|null $conditions): int
    {
        $count = parent::deleteAll($conditions);
        if ($count > 0) {
            $this->invalidatePublicSnapshot();
        }

        return $count;
    }

    /** Resolve the application controller registered as a collection. */
    public function collectionClass(?object $section): ?string
    {
        if (!$section || !empty($section->prefix) || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/D', (string)$section->controller)) {
            return null;
        }

        $class = App::className($section->controller, 'Controller/Admin', 'Controller');
        if (!$class || !is_a($class, AdminController::class, true) || !is_a($class, SectionCollectionInterface::class, true)) {
            return null;
        }

        return $class;
    }

    /** Discover application collections using the existing controller contract. */
    public function collectionClasses(): array
    {
        $classes = [];
        foreach (glob(APP . 'Controller' . DS . 'Admin' . DS . '*Controller.php') ?: [] as $file) {
            $name = basename($file, 'Controller.php');
            $class = $this->collectionClass((object)['controller' => $name, 'prefix' => null]);
            if ($class && $class::COLLECTION_TABLE) {
                $classes[$name] = $class;
            }
        }
        ksort($classes);

        return $classes;
    }

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (!$entity->isSystem()) {
            return;
        }

        if ($entity->get('slug') !== $entity->getOriginal('slug')) {
            $entity->setError('slug', 'The system section slug cannot be changed.');
        }
        if ($entity->get('parent_id') !== null) {
            $entity->setError('parent_id', 'System sections must remain at the root.');
        }
        if ($entity->isDirty('page_type') && $entity->get('page_type') !== $entity->getOriginal('slug')) {
            $entity->setError('page_type', __('The system page type cannot be changed.'));
        }
        if ($entity->isDirty('locale') && $entity->get('locale') !== null) {
            $entity->setError('locale', __('The root system section uses the default language.'));
        }
        if ($entity->isDirty('translation_parent_id') && $entity->get('translation_parent_id') !== null) {
            $entity->setError('translation_parent_id', __('The root system section must remain an original.'));
        }
        if (!$entity->get('is_enabled')) {
            $entity->setError('is_enabled', 'System sections must remain enabled.');
        }

        if ($entity->hasErrors()) {
            $event->stopPropagation();
            $event->setResult(false);
        }
    }

    /** Delete collection records before the ORM cascades to children and cells. */
    public function beforeDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if ($entity->isSystem()) {
            $event->stopPropagation();
            $event->setResult(false);
            return;
        }

        $path = $options['sectionDeletePath'] ?? [];
        if (isset($path[$entity->id])) {
            throw new RuntimeException('Circular section hierarchy.');
        }
        $path[$entity->id] = true;
        $options['sectionDeletePath'] = $path;

        $classes = $this->collectionClasses();
        $active = $this->collectionClass($entity);
        if ($active && $active::COLLECTION_TABLE) {
            $classes[$entity->controller] = $active;
        }

        $processed = [];
        foreach ($classes as $class) {
            $collection = TableRegistry::getTableLocator()->get($class::COLLECTION_TABLE);
            if ($collection->getConnection() !== $this->getConnection()) {
                throw new RuntimeException('Collection must use the same database connection as sections.');
            }
            $tableName = $collection->getTable();
            if (isset($processed[$tableName])) {
                continue;
            }
            $processed[$tableName] = true;

            $records = $collection->find()->where(['section_id' => $entity->id])->all();
            foreach ($records as $record) {
                $collection->deleteOrFail($record, ['atomic' => false, '_primary' => false]);
            }
        }
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        foreach (['sitemap_changefreq', 'sitemap_priority', 'locale', 'translation_parent_id'] as $field) {
            if (($data[$field] ?? null) === '') $data[$field] = null;
        }
    }

    public function touchContent(int $sectionId): void
    {
        if ($sectionId > 0) $this->updateAll(['modified' => DateTime::now()], ['id' => $sectionId]);
    }

    /** Build a public URL for a saved, enabled collection item.
     *
     * @param array|null $sections Complete section map indexed by ID, including disabled rows.
     */
    public function itemUrl(EntityInterface $item, bool $full = true, ?array $sections = null): ?string
    {
        if ($item->isNew() || !$item->get('is_enabled') || !$item->get('section_id')) {
            return null;
        }

        $sections ??= $this->find()->all()->indexBy('id')->toArray();
        $section = $sections[$item->get('section_id')] ?? null;
        if (!$section || !$section->controller) {
            return null;
        }

        // The collection table can use a different alias than its controller.
        if ($item->getSource() !== $section->controller) {
            $class = $this->collectionClass($section);
            if (!$class || $item->getSource() !== $class::COLLECTION_TABLE) {
                return null;
            }
        }

        $path = $this->itemPath((int)$section->id, (string)$item->get('slug'), $section->controller, $sections);
        if ($path === null || ($full && !Router::fullBaseUrl())) {
            return null;
        }

        return Router::url($path, $full);
    }

    /** Build a collection item path from the section hierarchy.
     *
     * @param array|null $sections Complete section map indexed by ID, including disabled rows.
     */
    public function itemPath(int $sectionId, string $slug, string $controller, ?array $sections = null): ?string
    {
        if (!preg_match('/^[a-z0-9-]+$/D', $slug)) {
            return null;
        }

        $sections ??= $this->find()->all()->indexBy('id')->toArray();
        $section = $sections[$sectionId] ?? null;
        if (!$section || !$section->is_enabled || $section->controller !== $controller || $section->action || $section->prefix) {
            return null;
        }

        // Child sections reserve their slugs even when disabled.
        $item = $slug . trim((string)$section->item_suffix);
        foreach ($sections as $child) {
            if ((int)$child->parent_id === $sectionId && $child->slug === $item) {
                return null;
            }
        }

        $parts = [];
        $visited = [];
        while ($section) {
            if (!$section->is_enabled || isset($visited[$section->id]) || !preg_match('/^[a-z0-9-]+$/D', (string)$section->slug)) {
                return null;
            }

            $visited[$section->id] = true;
            array_unshift($parts, $section->slug);

            if ($section->parent_id === null) {
                if (self::isReservedRootSlug((string)$section->slug)) {
                    return null;
                }
                return '/' . implode('/', $parts) . '/' . rawurlencode($item);
            }

            $section = $sections[$section->parent_id] ?? null;
        }

        return null;
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('name')->maxLength('name', 255)->requirePresence('name', 'create')->notEmptyString('name')
            ->scalar('slug')->maxLength('slug', 255)->requirePresence('slug', 'create')->notEmptyString('slug')
            ->regex('slug', '/^[a-z0-9-]+$/D', __('Use lowercase letters, numbers and hyphens only.'))
            ->integer('parent_id')->greaterThan('parent_id', 0)->allowEmptyString('parent_id')
            ->integer('layout_id')->greaterThan('layout_id', 0)->allowEmptyString('layout_id')
            ->scalar('locale')->maxLength('locale', 35)->allowEmptyString('locale')
            ->regex('locale', '/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/D', __('Use a valid language code.'))
            ->add('locale', 'configuredLocale', [
                'rule' => static function ($value): bool {
                    $locales = (array)Configure::read('CakeStart.Localization.locales', []);
                    return is_string($value) && ($value === Configure::read('CakeStart.Localization.defaultLocale', 'en')
                        || array_key_exists($value, $locales));
                },
                'message' => __('Select a configured language.'),
            ])
            ->scalar('page_type')->inList('page_type', ['regular', 'home', '404'])->notEmptyString('page_type')
            ->integer('translation_parent_id')->greaterThan('translation_parent_id', 0)->allowEmptyString('translation_parent_id')
            ->scalar('title')->maxLength('title', 255)->allowEmptyString('title')
            ->scalar('content')->allowEmptyString('content')
            ->scalar('controller')->maxLength('controller', 100)->allowEmptyString('controller')
            ->regex('controller', '/^[A-Z][A-Za-z0-9]*$/D', __('Use a valid controller name.'))
            ->scalar('action')->maxLength('action', 100)->allowEmptyString('action')
            ->regex('action', '/^[a-z][A-Za-z0-9]*$/D', __('Use a valid action name.'))
            ->scalar('prefix')->maxLength('prefix', 100)->allowEmptyString('prefix')
            ->regex('prefix', '#^/?[A-Z][A-Za-z0-9]*(?:/[A-Z][A-Za-z0-9]*)*/?$#D', __('Use a valid controller prefix.'))
            ->scalar('item_suffix')->maxLength('item_suffix', 20)->allowEmptyString('item_suffix')
            ->regex('item_suffix', '/^[A-Za-z0-9._~-]+$/D', __('Use a valid URL suffix.'))
            ->scalar('meta_title')->maxLength('meta_title', 255)->allowEmptyString('meta_title')
            ->scalar('meta_description')->maxLength('meta_description', 510)->allowEmptyString('meta_description')
            ->scalar('meta_keywords')->allowEmptyString('meta_keywords')
            ->integer('priority')->range('priority', [-2147483648, 2147483647])->notEmptyString('priority')
            ->boolean('is_enabled')->notEmptyString('is_enabled')
            ->boolean('is_in_menu')->notEmptyString('is_in_menu')
            ->boolean('is_indexable')->notEmptyString('is_indexable')
            ->boolean('is_in_sitemap')->notEmptyString('is_in_sitemap')
            ->allowEmptyString('sitemap_changefreq')
            ->inList('sitemap_changefreq', ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], __('Invalid change frequency.'))
            ->allowEmptyString('sitemap_priority')
            ->regex('sitemap_priority', '/^(?:0(?:\.[0-9])?|1(?:\.0)?)$/D', __('Use a priority from 0.0 to 1.0.'));
    }

    /** The plugin owns the root /admin route, but not nested admin slugs. */
    public static function isReservedRootSlug(string $slug): bool
    {
        return $slug === 'admin';
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(static fn($section): bool =>
            $section->parent_id !== null || !self::isReservedRootSlug((string)$section->slug), 'reservedRootSlug', [
            'errorField' => 'slug',
            'message' => __('The root URL /admin is reserved for administration.'),
        ]);

        $rules->add($rules->existsInNullable(['layout_id'], 'Layouts', [
            'message' => __('The selected layout does not exist.'),
        ]));

        $rules->add($rules->isUnique(['slug', 'parent_id'], [
            'allowMultipleNulls' => false,
            'message' => 'A section with this URL already exists.',
        ]));

        $rules->add(function ($section): bool {
            $parentId = $section->parent_id;
            $visited = [];

            while ($parentId !== null) {
                $id = (int)$parentId;
                if (($section->id !== null && $id === (int)$section->id) || isset($visited[$id])) return false;
                $visited[$id] = true;

                $parent = $this->find()->select(['parent_id'])->where(['id' => $id])->first();
                if (!$parent) return false;
                $parentId = $parent->parent_id;
            }

            return true;
        }, 'validParentChain', [
            'errorField' => 'parent_id',
            'message' => 'A section cannot be placed inside itself or its descendants.',
        ]);

        $rules->add(function ($section): bool {
            if (!$section->isDirty('translation_parent_id') || $section->translation_parent_id === null) {
                return true;
            }
            $sourceId = (int)$section->translation_parent_id;
            if ($sourceId === (int)$section->id) {
                return false;
            }
            $source = $this->find()->select(['id', 'translation_parent_id'])->where(['id' => $sourceId])->first();
            if (!$source || $source->translation_parent_id !== null) {
                return false;
            }

            // Keep translation links direct: an original cannot itself become a translation.
            return $section->isNew() || !$this->exists(['translation_parent_id' => $section->id]);
        }, 'validTranslationSource', [
            'errorField' => 'translation_parent_id',
            'message' => __('Select an existing original section, not this section or another translation.'),
        ]);

        $rules->add(function ($section): bool {
            if (!Configure::read('CakeStart.Localization.enabled', false)) {
                return true;
            }
            if ($section->isNew()) {
                if (!in_array($section->page_type, ['home', '404'], true)) {
                    return true;
                }
            } elseif (!$section->isDirty('parent_id') && !$section->isDirty('locale') && !$section->isDirty('page_type')) {
                return true;
            }

            $rows = $this->find()->select(['id', 'parent_id', 'locale', 'page_type'])->all()->indexBy('id')->toArray();
            $rows[$section->isNew() ? 0 : (int)$section->id] = $section;

            return (new LocalizationService($this))->hasUniqueSystemPages($rows);
        }, 'uniqueLanguageSystemPages', [
            'errorField' => 'page_type',
            'message' => __('Each language can have only one Home and one 404 page. Home must be at the root.'),
        ]);

        return $rules;
    }
}
