<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use Cake\ORM\Table;
use Cake\ORM\RulesChecker;
use Cake\Validation\Validator;

class RolesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('cs_roles');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->scalar('code')->maxLength('code', 100)->requirePresence('code', 'create')->notEmptyString('code')->regex('code', '/^[a-z][a-z0-9_-]*$/D');
        $validator->scalar('name')->maxLength('name', 100)->requirePresence('name', 'create')->notEmptyString('name');
        $validator->scalar('description')->allowEmptyString('description');
        $validator->boolean('is_enabled')->notEmptyString('is_enabled');
        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['code']), ['errorField' => 'code', 'message' => __('This code is already in use')]);
        return $rules;
    }
}
