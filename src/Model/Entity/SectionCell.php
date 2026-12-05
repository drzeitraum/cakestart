<?php
declare(strict_types=1);

namespace CakeStart\Model\Entity;

use Cake\ORM\Entity;

class SectionCell extends Entity
{
    protected array $_accessible = [
        'section_id' => true,
        'cell' => true,
        'action' => true,
        'params' => true,
        'priority' => true,
        'is_enabled' => true,
        'template' => true,
    ];
}
