<?php
declare(strict_types=1);

namespace CakeStart\Model\Behavior;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Behavior;
use CakeStart\Utility\HtmlSanitizer;

class HtmlSanitizerBehavior extends Behavior
{
    protected array $_defaultConfig = ['fields' => []];

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        foreach ($this->getConfig('fields') as $field) {
            if (!$entity->isDirty($field)) {
                continue;
            }

            $value = $entity->get($field);
            if ($value === null || $value === '') {
                continue;
            }

            if (!is_string($value) || strlen($value) > HtmlSanitizer::MAX_INPUT_LENGTH) {
                $entity->setError($field, [__('Invalid HTML or content exceeds the maximum size.')]);
                $event->stopPropagation();
                return;
            }

            $entity->set($field, HtmlSanitizer::sanitize($value));
        }
    }
}
