<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use CakeStart\Utility\LoginKey;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class UsersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cs_users');
        $this->setDisplayField('username');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
        $this->belongsTo('Roles', ['className' => 'CakeStart.Roles', 'foreignKey' => 'role_id']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->integer('role_id')->requirePresence('role_id', 'create')->notEmptyString('role_id', __('Select a role'));

        $validator
            ->scalar('username')
            ->maxLength('username', 100, __('Username is too long'))
            ->requirePresence('username', 'create')
            ->notEmptyString('username', __('Username is required'))
            ->add('username', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => __('This username is already in use'),
            ]);

        $validator
            ->scalar('password')
            ->maxLength('password', 255)
            ->requirePresence('password', 'create')
            ->notEmptyString('password', __('Password is required'));

        $validator
            ->boolean('is_enabled')
            ->notEmptyString('is_enabled');

        return $validator;
    }

    public function validationAdd(Validator $validator): Validator
    {
        $validator = $this->validationDefault($validator);
        $validator->notEmptyString('password', __('Password is required'));

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['username']), ['errorField' => 'username']);

        $rules->add($rules->existsIn(['role_id'], 'Roles'), ['errorField' => 'role_id', 'message' => __('Select a valid role')]);

        return $rules;
    }

    public function beforeSave(EventInterface $event, EntityInterface $entity): void
    {
        if ($entity->isNew()) $entity->set('login_key', LoginKey::generate());
    }

    public function findPersonalLogin(SelectQuery $query, string $selector): SelectQuery
    {
        return $this->findActive($query)
            ->where([$this->aliasField('login_key') => $selector]);
    }

    public function findActive(SelectQuery $query): SelectQuery
    {
        return $query->where([
            $this->aliasField('is_enabled') => true,
        ])->innerJoinWith('Roles', fn(SelectQuery $q) => $q->where(['Roles.is_enabled' => true]));
    }
}
