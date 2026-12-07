<?php
declare(strict_types=1);

use Cake\Event\Event;
use Cake\ORM\RulesChecker;
use CakeStart\Model\Entity\Section;
use CakeStart\Model\Table\SectionsTable;

require getcwd() . '/vendor/autoload.php';
if (!function_exists('__')) {
    require getcwd() . '/vendor/cakephp/cakephp/src/I18n/functions_global.php';
}
\Cake\Cache\Cache::setConfig('_cake_translations_', ['className' => 'Array']);

// Exercise ORM callbacks without a database connection.
$table = (new ReflectionClass(SectionsTable::class))->newInstanceWithoutConstructor();

foreach (['home', '404'] as $slug) {
    $section = static fn () => new Section([
        'id' => 42, 'slug' => $slug, 'parent_id' => null, 'is_enabled' => true,
    ], ['markNew' => false, 'markClean' => true]);

    foreach (['slug' => 'changed', 'parent_id' => 3, 'is_enabled' => false] as $field => $value) {
        $entity = $section();
        $entity->set($field, $value);
        $event = new Event('Model.beforeSave');
        $table->beforeSave($event, $entity, new ArrayObject());
        if (!$event->isStopped() || !$entity->getError($field)) {
            throw new RuntimeException('System section change accepted: ' . $field);
        }
    }

    $entity = $section();
    $entity->set('title', 'Updated title');
    $entity->set('priority', 2);
    $event = new Event('Model.beforeSave');
    $table->beforeSave($event, $entity, new ArrayObject());
    if ($event->isStopped()) {
        throw new RuntimeException('Allowed system section edit rejected.');
    }

    $event = new Event('Model.beforeDelete');
    $table->beforeDelete($event, $section(), new ArrayObject());
    if (!$event->isStopped() || $event->getResult() !== false) {
        throw new RuntimeException('System section deletion accepted.');
    }
}

foreach ([['slug' => 'catalog', 'parent_id' => null], ['slug' => 'home', 'parent_id' => 3]] as $data) {
    $entity = new Section($data, ['markNew' => false, 'markClean' => true]);
    if ($entity->isSystem()) {
        throw new RuntimeException('Ordinary section marked as system.');
    }
    $entity->set('is_enabled', false);
    $event = new Event('Model.beforeSave');
    $table->beforeSave($event, $entity, new ArrayObject());
    if ($event->isStopped()) {
        throw new RuntimeException('Ordinary section edit rejected.');
    }
}

// Isolate the registered ORM rule while keeping its real error handling.
class ReservedRootRulesSmoke extends RulesChecker
{
    public function add(callable $rule, array|string|null $name = null, array $options = [])
    {
        return $name === 'reservedRootSlug' ? parent::add($rule, $name, $options) : $this;
    }
}
$rules = $table->buildRules(new ReservedRootRulesSmoke());
foreach ([[null, 'admin', false], [3, 'admin', true], [null, 'about', true]] as [$parent, $slug, $allowed]) {
    foreach (['create', 'update'] as $mode) {
        $entity = new Section(['parent_id' => $parent, 'slug' => $slug], ['guard' => false]);
        if ($rules->check($entity, $mode) !== $allowed || (!$allowed && !$entity->getError('slug'))) {
            throw new RuntimeException('Unexpected reserved-root rule result: ' . $mode);
        }
    }
}
$entity = new Section(['parent_id' => 3, 'slug' => 'admin'], ['guard' => false, 'markNew' => false]);
$entity->set('parent_id', null);
if ($rules->checkUpdate($entity)) {
    throw new RuntimeException('Move to reserved root accepted.');
}
$entity->set('slug', 'renamed');
$entity->setErrors([]);
if (!$rules->checkUpdate($entity)) {
    throw new RuntimeException('Repair of reserved root rejected.');
}
echo "System sections smoke test passed.\n";
