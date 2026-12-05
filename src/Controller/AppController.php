<?php
declare(strict_types=1);

namespace CakeStart\Controller;

use Cake\Controller\Controller;
use Cake\Http\Exception\BadRequestException;

class AppController extends Controller
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
    }

    /**
     * Read a query parameter: string, LIKE pattern, positive int, 0/1 bool or non-negative number.
     * Missing or invalid values return null.
     */
    protected function q(string $key, string $type = 'string'): string|int|float|bool|null
    {
        $value = $this->getRequest()->getQuery($key);
        if (is_array($value)) {
            throw new BadRequestException(__('Invalid query parameters.'));
        }
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }

        return match ($type) {
            'string' => $value,
            'like' => '%' . $value . '%',
            'int' => ctype_digit($value) && (int)$value > 0 ? (int)$value : null,
            'bool' => in_array($value, ['0', '1'], true) ? $value === '1' : null,
            'number' => is_numeric($value) && is_finite((float)$value) && (float)$value >= 0 ? (float)$value : null,
            default => throw new \InvalidArgumentException('Unknown query parameter type: ' . $type),
        };
    }

    /** Remove empty conditions while preserving zero and false. */
    protected function af(array $conditions): array
    {
        return array_filter($conditions, static fn($value) => $value !== null && $value !== '');
    }
}
