<?php
declare(strict_types=1);

namespace CakeStart\Controller\Component;

use Cake\Controller\Component;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use CakeStart\Model\Table\SectionsTable;

class ActionComponent extends Component
{
    public function toggle(string $table, int $id, string $field = 'is_enabled', array $where = []): bool
    {
        $table = $this->getController()->fetchTable($table);
        $item = $table->find()
            ->where(['id' => $id])
            ->where($where)
            ->firstOrFail();

        return (bool)$table->updateQuery()
            ->set([$field => !(bool)$item->get($field)] + $this->modifiedFields($table))
            ->where(['id' => $id])
            ->where($where)
            ->execute()
            ->rowCount();
    }

    public function priority(string $table, array $where = [], string $field = 'priority'): bool
    {
        $request = $this->getController()->getRequest();
        $request->allowMethod(['post']);
        $sorts = $request->getData('sorts') ?? $request->getQuery('sorts') ?? [];
        $rawOffset = $request->getData('pageOffset') ?? $request->getQuery('pageOffset') ?? 0;
        $order = $this->validateOrder($sorts, $rawOffset);
        if ($order === null) {
            return false;
        }

        [$ids, $offset] = $order;
        $table = $this->getController()->fetchTable($table);

        return $table->getConnection()->transactional(function () use ($table, $ids, $offset, $where, $field): bool {
            $total = $table->find()->where($where)->count();
            if ($offset + count($ids) > $total) {
                return false;
            }

            $rows = $table->find()
                ->select(['id', $field])
                ->where($where)
                ->where(['id IN' => $ids])
                ->disableHydration()
                ->all()
                ->toArray();
            $existing = array_column($rows, $field, 'id');
            if (count($existing) !== count($ids) || array_diff($ids, array_keys($existing))) {
                return false;
            }

            $modified = $this->modifiedFields($table);
            $changed = false;
            foreach ($ids as $key => $id) {
                $value = $offset + $key;
                $previous = $existing[$id];
                if ($previous !== null && (string)$previous === (string)$value) {
                    continue;
                }

                $query = $table->updateQuery()
                    ->set([$field => $value] + $modified)
                    ->where(['id' => $id])
                    ->where($where)
                    ->where($previous === null ? [$field . ' IS' => null] : [$field => $previous]);
                if ($query->execute()->rowCount() !== 1) {
                    return false;
                }
                $changed = true;
            }

            // Query Builder writes bypass SectionsTable callbacks.
            if ($changed && $table instanceof SectionsTable) {
                $table->invalidatePublicSnapshot();
            }

            return true;
        });
    }

    private function validateOrder(mixed $sorts, mixed $rawOffset): ?array
    {
        if (!is_array($sorts) || !$sorts || !array_is_list($sorts)) {
            return null;
        }

        // The default priority column is a signed SQL INT.
        $offset = $this->unsignedInteger($rawOffset, 2147483647);
        if ($offset === null || count($sorts) - 1 > 2147483647 - $offset) {
            return null;
        }

        $ids = [];
        foreach ($sorts as $rawId) {
            $id = $this->unsignedInteger($rawId, PHP_INT_MAX);
            if ($id === null || $id === 0 || isset($ids[$id])) {
                return null;
            }
            $ids[$id] = true;
        }

        return [array_keys($ids), $offset];
    }

    private function unsignedInteger(mixed $value, int $max): ?int
    {
        if (!is_int($value) && (!is_string($value) || !preg_match('/^(0|[1-9][0-9]*)$/D', $value))) {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]);

        return $number === false ? null : $number;
    }

    private function modifiedFields(Table $table): array
    {
        if (!$table->hasBehavior('Timestamp') || !$table->getSchema()->hasColumn('modified')) return [];
        $events = $table->getBehavior('Timestamp')->getConfig('events');
        return ($events['Model.beforeSave']['modified'] ?? null) === 'always' ? ['modified' => DateTime::now()] : [];
    }

    public function toggleField(string $table, int $id, string $field, array $where = []): bool
    {
        return $this->toggle($table, $id, $field, $where);
    }
}
