<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class SectionCellsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cs_section_cells');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');

        $this->belongsTo('Sections', [
            'className' => 'CakeStart.Sections',
            'foreignKey' => 'section_id',
        ]);
    }

    public function afterSave(EventInterface $event, EntityInterface $entity): void
    {
        $this->touchSections($entity);
    }

    public function afterDelete(EventInterface $event, EntityInterface $entity): void
    {
        $this->touchSections($entity);
    }

    private function touchSections(EntityInterface $entity): void
    {
        $sections = $this->getAssociation('Sections')->getTarget();
        $ids = array_unique([(int)$entity->get('section_id'), (int)$entity->getOriginal('section_id')]);
        foreach ($ids as $id) $sections->touchContent($id);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('section_id')->greaterThan('section_id', 0)->notEmptyString('section_id')
            ->scalar('cell')->maxLength('cell', 100)->notEmptyString('cell')
            ->regex('cell', '/^[A-Z][A-Za-z0-9]*$/D', __('Use a valid Cell name.'))
            ->scalar('action')->maxLength('action', 100)->notEmptyString('action')
            ->regex('action', '/^[A-Za-z][A-Za-z0-9_]*$/D', __('Use a valid Cell action name.'))
            ->scalar('template')
            ->maxLength('template', 100)
            ->allowEmptyString('template')
            ->integer('priority')->range('priority', [-2147483648, 2147483647])->notEmptyString('priority')
            ->boolean('is_enabled')->notEmptyString('is_enabled');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['section_id'], 'Sections', __('The selected section does not exist.')));

        return $rules;
    }
}
