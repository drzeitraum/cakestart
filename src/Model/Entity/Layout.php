<?php
declare(strict_types=1);

namespace CakeStart\Model\Entity;

use Cake\ORM\Entity;

class Layout extends Entity
{
    protected array $_accessible = [
        'parent_id' => true,
        'name' => true,
        'template' => true,
        'is_enabled' => true,
        'created' => true,
        'modified' => true,
        'parent_layout' => true,
        'child_layouts' => true,
        'sections' => true,
    ];
}
