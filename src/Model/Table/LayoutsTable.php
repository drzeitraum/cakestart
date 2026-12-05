<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use Cake\Core\App;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class LayoutsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cs_layouts');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('ParentLayouts', [
            'className' => 'CakeStart.Layouts',
            'foreignKey' => 'parent_id',
        ]);

        $this->hasMany('ChildLayouts', [
            'className' => 'CakeStart.Layouts',
            'foreignKey' => 'parent_id',
        ]);

        $this->hasMany('Sections', [
            'foreignKey' => 'layout_id',
            'className' => 'CakeStart.Sections',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->integer('parent_id')->greaterThan('parent_id', 0)->allowEmptyString('parent_id');
        $validator->scalar('name')->maxLength('name', 255)->requirePresence('name', 'create')->notEmptyString('name');
        $validator->scalar('template')
            ->maxLength('template', 100)
            ->requirePresence('template', 'create')
            ->notEmptyString('template')
            ->add('template', 'availableTemplate', [
                'rule' => fn ($value): bool => is_string($value) && array_key_exists($value, $this->getTemplateOptions()),
                'message' => __('Select an existing layout template.'),
            ]);
        $validator->boolean('is_enabled')->notEmptyString('is_enabled');
        return $validator;
    }

    public function getTemplateOptions(): array
    {
        $paths = [];
        foreach (App::path('templates') as $path) {
            $path = rtrim($path, '/\\');
            $paths[] = $path . '/plugin/CakeStart/element/layouts';
            $paths[] = $path . '/element/layouts';
        }
        $paths[] = dirname(__DIR__, 3) . '/templates/element/layouts';

        $options = [];
        foreach ($paths as $path) {
            $directory = realpath($path);
            if ($directory === false || !is_dir($directory) || !is_readable($directory)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                $realPath = $file->getRealPath();
                if (!$file->isFile() || !$file->isReadable() || $file->getExtension() !== 'php' || $realPath === false
                    || !str_starts_with($realPath, $directory . DIRECTORY_SEPARATOR)) {
                    continue;
                }

                $name = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($directory) + 1, -4));
                if ($name !== '' && strlen($name) <= 100) {
                    $options[$name] = $name;
                }
            }
        }
        ksort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(function ($layout): bool {
            return is_string($layout->template) && array_key_exists($layout->template, $this->getTemplateOptions());
        }, 'availableTemplate', [
            'errorField' => 'template',
            'message' => __('Select an existing layout template.'),
        ]);
        $rules->add($rules->existsInNullable(['parent_id'], 'ParentLayouts'), ['errorField' => 'parent_id']);
        $rules->add(function ($layout): bool {
            $parentId = $layout->parent_id;
            $visited = [];
            while ($parentId !== null) {
                $id = (int)$parentId;
                if (($layout->id !== null && $id === (int)$layout->id) || isset($visited[$id])) return false;
                $visited[$id] = true;
                $parent = $this->find()->select(['parent_id'])->where(['id' => $id])->first();
                if (!$parent) return false;
                $parentId = $parent->parent_id;
            }
            return true;
        }, 'validParentChain', [
            'errorField' => 'parent_id',
            'message' => __('A layout cannot be placed inside itself or its descendants.'),
        ]);
        $rules->addDelete($rules->isNotLinkedTo('ChildLayouts', 'id', __('Remove child layouts first.')), 'noChildLayouts');
        $rules->addDelete($rules->isNotLinkedTo('Sections', 'id', __('Remove section assignments first.')), 'noAssignedSections');

        return $rules;
    }
}
