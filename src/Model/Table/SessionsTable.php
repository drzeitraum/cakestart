<?php
declare(strict_types=1);

namespace CakeStart\Model\Table;

use Cake\ORM\Table;

class SessionsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('cs_sessions');
        $this->setPrimaryKey('id');
    }
}
