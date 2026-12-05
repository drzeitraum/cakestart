<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use Cake\Core\App;
use Cake\Utility\Inflector;
use Cake\View\Cell;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

class SectionCellsController extends AppController
{
    public array $paginate = [
        'order' => ['priority' => 'ASC', 'id' => 'ASC'],
    ];

    public function index()
    {
        $sectionId = (int)$this->request->getQuery('section_id');

        if (!$sectionId) {
            return $this->redirect(['controller' => 'Sections', 'action' => 'index']);
        }

        $section = $this->fetchTable('CakeStart.Sections')->get($sectionId);

        $cells = $this->paginate(
            $this->fetchTable('CakeStart.SectionCells')->find()
                ->where(['section_id' => $sectionId])
        );

        $this->set(compact('section', 'cells'));
    }

    public function add()
    {
        $sectionId = (int)$this->request->getQuery('section_id');

        if (!$sectionId) {
            return $this->redirect(['controller' => 'Sections', 'action' => 'index']);
        }

        $section = $this->fetchTable('CakeStart.Sections')->get($sectionId);
        $table = $this->fetchTable('CakeStart.SectionCells');
        $cellOptions = $this->getCellOptions();

        if (!$cellOptions) {
            $this->Flash->error(__('No application Cells found. Create a Cell class in src/View/Cell first.'));

            return $this->Modal->success($this->returnToList($sectionId));
        }

        $cell = $table->newEmptyEntity();
        $cell->section_id = $sectionId;
        $cell->cell = (string)array_key_first($cellOptions);
        $actions = $this->getCellActions($cell->cell);
        $cell->action = isset($actions['display']) ? 'display' : (string)array_key_first($actions);
        $templates = $this->getCellTemplates($cell->cell);
        $defaultTemplate = Inflector::underscore($cell->action);
        $cell->template = isset($templates[$defaultTemplate]) ? $defaultTemplate : (string)array_key_first($templates);
        $cell->priority = $table->find()->where(['section_id' => $sectionId])->count();
        $cell->is_enabled = true;

        $paramValues = [];

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $paramValues = is_array($data['params'] ?? []) ? ($data['params'] ?? []) : [];
            $invalidParams = isset($data['params']) && !is_array($data['params']);
            unset($data['params'], $data['is_enabled']);

            $cell = $table->patchEntity($cell, $data, ['fields' => ['cell', 'action', 'template', 'priority']]);
            $cell->section_id = $sectionId;
            if ($invalidParams) $cell->setError('params', [__('Invalid parameters')]);

            if (!isset($cellOptions[$cell->cell])) {
                $cell->setError('cell', [__('Invalid Cell')]);
            } else {
                $actions = $this->getCellActions($cell->cell);

                if (!isset($actions[$cell->action])) {
                    $cell->setError('action', [__('Invalid action')]);
                }

                $templates = $this->getCellTemplates($cell->cell);

                if (!$cell->template) {
                    $cell->template = Inflector::underscore($cell->action);
                }
                if (!isset($templates[$cell->template])) {
                    $cell->setError('template', [__('Invalid template')]);
                }

                if (!$cell->hasErrors()) {
                    $params = $this->buildParams($cell, $paramValues);
                    if (!$cell->hasErrors()) $cell->params = $params ?: (object)[];
                }
            }

            if (!$cell->hasErrors() && $table->save($cell)) {
                $this->Flash->success(__('The cell has been added'));

                return $this->Modal->success($this->returnToList($sectionId));
            }

            $this->Modal->invalid();
        }

        $actions = isset($cellOptions[$cell->cell]) ? $this->getCellActions($cell->cell) : [];
        $templates = isset($cellOptions[$cell->cell]) ? $this->getCellTemplates($cell->cell) : [];
        $paramMeta = isset($actions[$cell->action]) ? $this->getCellParameters($cell->cell, $cell->action) : [];

        if (!$paramValues && !$this->request->is('post')) {
            foreach ($paramMeta as $parameter) {
                $paramValues[$parameter['name']] = $parameter['default'] ?? '';
            }
        }

        $this->set(compact(
            'cell',
            'section',
            'cellOptions',
            'actions',
            'templates',
            'paramMeta',
            'paramValues'
        ));

        $this->render('action');
    }

    public function edit(int $id)
    {
        $sectionId = (int)$this->request->getQuery('section_id');

        if (!$sectionId) {
            return $this->redirect(['controller' => 'Sections', 'action' => 'index']);
        }

        $section = $this->fetchTable('CakeStart.Sections')->get($sectionId);
        $table = $this->fetchTable('CakeStart.SectionCells');

        $cell = $table->find()
            ->where([
                'id' => $id,
                'section_id' => $sectionId,
            ])
            ->firstOrFail();

        $cellOptions = $this->getCellOptions();
        $paramValues = isset($cellOptions[$cell->cell]) ? $this->getParamValues($cell) : [];
        if (!$cell->template) {
            $cell->template = Inflector::underscore($cell->action);
        }

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $paramValues = is_array($data['params'] ?? []) ? ($data['params'] ?? []) : [];
            $invalidParams = isset($data['params']) && !is_array($data['params']);
            unset($data['params'], $data['is_enabled']);

            $cell = $table->patchEntity($cell, $data, ['fields' => ['cell', 'action', 'template', 'priority']]);
            $cell->section_id = $sectionId;
            if ($invalidParams) $cell->setError('params', [__('Invalid parameters')]);

            if (!isset($cellOptions[$cell->cell])) {
                $cell->setError('cell', [__('Invalid Cell')]);
            } else {
                $actions = $this->getCellActions($cell->cell);

                if (!isset($actions[$cell->action])) {
                    $cell->setError('action', [__('Invalid action')]);
                }

                $templates = $this->getCellTemplates($cell->cell);

                if (!$cell->template) {
                    $cell->template = Inflector::underscore($cell->action);
                }
                if (!isset($templates[$cell->template])) {
                    $cell->setError('template', [__('Invalid template')]);
                }

                if (!$cell->hasErrors()) {
                    $params = $this->buildParams($cell, $paramValues);
                    if (!$cell->hasErrors()) $cell->params = $params ?: (object)[];
                }
            }

            if (!$cell->hasErrors() && $table->save($cell)) {
                $this->Flash->success(__('The cell has been saved'));

                return $this->Modal->success($this->returnToList($sectionId));
            }

            $this->Modal->invalid();
        }

        $actions = isset($cellOptions[$cell->cell]) ? $this->getCellActions($cell->cell) : [];
        $templates = isset($cellOptions[$cell->cell]) ? $this->getCellTemplates($cell->cell) : [];
        $paramMeta = isset($actions[$cell->action]) ? $this->getCellParameters($cell->cell, $cell->action) : [];

        $this->set(compact(
            'cell',
            'section',
            'cellOptions',
            'actions',
            'templates',
            'paramMeta',
            'paramValues'
        ));

        $this->render('action');
    }

    public function delete(int $id)
    {
        $sectionId = (int)$this->request->getQuery('section_id');
        $table = $this->fetchTable('CakeStart.SectionCells');

        $cell = $table->find()
            ->where(['id' => $id, 'section_id' => $sectionId])
            ->firstOrFail();

        if ($this->request->is('post')) {
            if ($table->delete($cell)) {
                $this->Flash->success(__('The cell has been deleted'));

                return $this->Modal->success($this->returnToList($sectionId));
            }
        }

        $this->render('/element/action/delete');
    }

    public function toggle(int $id)
    {
        $this->request->allowMethod(['post']);

        $sectionId = (int)$this->request->getQuery('section_id');

        if (!$this->Action->toggle(
            'CakeStart.SectionCells',
            $id,
            'is_enabled',
            ['section_id' => $sectionId]
        )) {
            return $this->response->withStatus(422);
        }

        $this->fetchTable('CakeStart.Sections')->touchContent($sectionId);
        return $this->response->withStatus(204);
    }

    public function priority()
    {
        $this->request->allowMethod(['post']);

        $sectionId = (int)$this->request->getQuery('section_id');

        if (!$this->Action->priority(
            'CakeStart.SectionCells',
            ['section_id' => $sectionId]
        )) {
            return $this->response->withStatus(422);
        }

        $this->fetchTable('CakeStart.Sections')->touchContent($sectionId);
        return $this->response->withStatus(204);
    }

    private function returnToList(int $sectionId): array
    {
        if ($this->request->getQuery('from') === 'sections') {
            return ['controller' => 'Sections', 'action' => 'index', '?' => ['section_id' => $sectionId, 'tab' => 'cells']];
        }

        return ['action' => 'index', '?' => ['section_id' => $sectionId]];
    }

    private function getCellOptions(): array
    {
        $result = [];
        $path = APP . 'View' . DS . 'Cell';

        foreach (glob($path . DS . '*Cell.php') ?: [] as $file) {
            $name = basename($file, 'Cell.php');
            $class = App::className($name, 'View/Cell', 'Cell');

            if ($class && is_subclass_of($class, Cell::class) && $this->getCellActions($name)) {
                $result[$name] = $name;
            }
        }

        natcasesort($result);
        return $result;
    }

    private function getCellClass(string $cell): string
    {
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $cell)) {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        $class = App::className($cell, 'View/Cell', 'Cell');

        if (!$class || !is_subclass_of($class, Cell::class)) {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        return $class;
    }

    private function getCellActions(string $cell): array
    {
        $class = $this->getCellClass($cell);
        $reflection = new ReflectionClass($class);
        $result = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class) continue;
            if ($method->isStatic() || $method->isConstructor() || $method->getName() === 'initialize') continue;
            if (str_starts_with($method->getName(), '_')) continue;
            foreach ($method->getParameters() as $parameter) {
                $type = $parameter->getType();
                if ($parameter->isVariadic() || $parameter->isPassedByReference() ||
                    ($type !== null && (!$type instanceof ReflectionNamedType || !in_array($type->getName(), ['string', 'int', 'float', 'bool'], true)))) continue 2;
            }

            $result[$method->getName()] = $method->getName();
        }

        return $result;
    }

    private function getCellTemplates(string $cell): array
    {
        $result = [];
        $path = ROOT . DS . 'templates' . DS . 'cell' . DS . $cell;

        foreach (glob($path . DS . '*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            $result[$name] = $name;
        }

        return $result;
    }

    public function meta()
    {
        $this->request->allowMethod(['get']);

        $cell = (string)$this->request->getQuery('cell');
        $actions = $this->getCellActions($cell);
        if (!$actions) throw new \Cake\Http\Exception\NotFoundException();

        $action = (string)$this->request->getQuery('action');

        if (!$action || !isset($actions[$action])) {
            $action = isset($actions['display']) ? 'display' : (string)array_key_first($actions);
        }

        $data = [
            'actions' => array_values($actions),
            'action' => $action,
            'templates' => array_values($this->getCellTemplates($cell)),
            'defaultTemplate' => Inflector::underscore($action),
            'params' => $this->getCellParameters($cell, $action),
        ];

        return $this->response
            ->withType('application/json')
            ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function buildParams($cell, array $values): array
    {
        $result = [];
        $meta = $this->getCellParameters($cell->cell, $cell->action);
        if (array_diff_key($values, array_column($meta, null, 'name'))) {
            $cell->setError('params', [__('Unknown parameters. Select the Cell and action again.')]);
        }

        foreach ($meta as $parameter) {
            $name = $parameter['name'];
            $present = array_key_exists($name, $values);
            $value = $present ? $values[$name] : null;
            $type = $parameter['type'];

            if (!$present || $value === null || ($value === '' && (($type !== 'string' && $type !== null) || $parameter['default'] === null))) {
                if (!$parameter['required']) {
                    $result[$name] = $parameter['default'];
                    continue;
                }
                $cell->setError('params.' . $name, [__('This parameter is required')]);
                continue;
            }

            if (!is_scalar($value)) {
                $cell->setError('params.' . $name, [__('Invalid parameter value')]);
                continue;
            }

            if ($parameter['required'] && is_string($value) && trim($value) === '') {
                $cell->setError('params.' . $name, [__('This parameter is required')]);
                continue;
            }

            $converted = match ($type) {
                'int' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
                'float' => filter_var($value, FILTER_VALIDATE_FLOAT, FILTER_NULL_ON_FAILURE),
                'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
                default => (string)$value,
            };
            if ($converted === null || (is_float($converted) && !is_finite($converted))) {
                $cell->setError('params.' . $name, [__('Invalid parameter type')]);
                continue;
            }
            $result[$name] = $converted;
        }

        return $result;
    }

    private function getParamValues($cell): array
    {
        if (!$cell->cell || !$cell->action || !isset($this->getCellActions($cell->cell)[$cell->action])) return [];

        $meta = $this->getCellParameters($cell->cell, $cell->action);
        $stored = is_array($cell->params) ? $cell->params : [];
        $positional = array_is_list($stored);
        $result = [];

        foreach ($meta as $i => $parameter) {
            $key = $positional ? $i : $parameter['name'];
            $result[$parameter['name']] = array_key_exists($key, $stored) ? $stored[$key] : $parameter['default'];
        }

        return $result;
    }

    private function getCellParameters(string $cell, string $action): array
    {
        $class = $this->getCellClass($cell);

        if (!method_exists($class, $action)) {
            throw new \Cake\Http\Exception\NotFoundException();
        }

        $method = new ReflectionMethod($class, $action);
        $result = [];

        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();

            $result[] = [
                'name' => $parameter->getName(),
                'type' => $type instanceof ReflectionNamedType ? $type->getName() : null,
                'required' => !$parameter->isOptional(),
                'default' => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
            ];
        }

        return $result;
    }
}
