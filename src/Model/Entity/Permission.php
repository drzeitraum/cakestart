<?php
declare(strict_types=1);

namespace CakeStart\Model\Entity;

use Cake\ORM\Entity;

class Permission extends Entity
{
    protected array $_accessible = ['code' => true, 'description' => true, 'is_enabled' => true, 'type' => true];
}
