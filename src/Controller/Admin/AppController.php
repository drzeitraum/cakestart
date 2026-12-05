<?php
declare(strict_types=1);

namespace CakeStart\Controller\Admin;

use CakeStart\Controller\AppController as BaseController;
use CakeStart\View\AppView;
use CakeStart\Contract\SectionCollectionInterface;
use Cake\Http\Exception\BadRequestException;
use CakeStart\Controller\Component\SectionWorkspaceComponent;
use Cake\Event\EventInterface;
use Cake\Datasource\EntityInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use CakeStart\Service\Permission\PermissionService;

/**
 * @property SectionWorkspaceComponent $SectionWorkspace
 */
class AppController extends BaseController
{
    protected ?object $section = null;
    protected bool $collectionActive = false;

    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Authentication.Authentication');

        $this->loadComponent('CakeStart.Modal');
        $this->loadComponent('CakeStart.Action');
        $this->loadComponent('CakeStart.SectionWorkspace');

        $this->viewBuilder()->setClassName(AppView::class)
            ->setLayout('CakeStart.admin');
    }

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $request = $this->getRequest();
        if (!$this->isAction((string)$request->getParam('action'))) throw new NotFoundException();
        $isCoreUser = $request->getParam('plugin') === 'CakeStart' && $request->getParam('controller') === 'Users';
        if ($isCoreUser && in_array($request->getParam('action'), ['login', 'logout'], true)) return;

        // AuthenticationComponent handles unauthenticated requests at startup.
        $identity = $request->getAttribute('identity');
        if (!$identity) return;

        $service = new PermissionService();
        $userId = (int)$identity->getIdentifier();
        if ($request->getParam('plugin') === 'CakeStart' && in_array($request->getParam('controller'), ['Users', 'Roles', 'Permissions'], true)) {
            if (!$service->isAdmin($userId)) throw new ForbiddenException();
            return;
        }
        if (!$service->canRequest($userId, $request)) {
            throw new ForbiddenException();
        }

        if ($this instanceof SectionCollectionInterface) {
            $this->section = $this->collectionSection();
            foreach (['filter', 'sort', 'direction', 'limit', 'page'] as $key) {
                if (is_array($request->getQuery($key))) {
                    throw new BadRequestException(__('Invalid query parameters.'));
                }
            }
        }
    }

    /** Resolve and validate the section context for a collection. */
    private function collectionSection(): object
    {
        if ($this->request->getQuery('from') !== 'sections') {
            throw new NotFoundException(__('Section not found'));
        }
        if (!$this->SectionWorkspace->canRoute(['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Sections', 'action' => 'index'])) {
            throw new ForbiddenException();
        }

        $sectionId = filter_var($this->request->getQuery('section_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$sectionId) {
            throw new NotFoundException(__('Section not found'));
        }
        $sections = $this->fetchTable('CakeStart.Sections');
        $section = $sections->get($sectionId);
        $controller = $this->request->getParam('controller');
        if (!empty($this->request->getParam('plugin')) || $this->request->getParam('prefix') !== 'Admin') {
            throw new NotFoundException(__('Collection not found'));
        }

        $this->collectionActive = $sections->collectionClass($section) === static::class;
        if (!$this->collectionActive) {
            $class = $sections->collectionClasses()[$controller] ?? null;
            if ($class !== static::class || !static::COLLECTION_TABLE
                || !in_array($this->request->getParam('action'), ['index', 'edit', 'delete'], true)
                || !$this->SectionWorkspace->canRoute(['action' => 'index'])
                || !$this->fetchTable(static::COLLECTION_TABLE)->exists(['section_id' => $sectionId])) {
                throw new NotFoundException(__('Collection not found'));
            }
        }

        return $section;
    }

    /** Destination sections for the current collection, including its original section. */
    protected function collectionSectionOptions(): array
    {
        $sections = $this->fetchTable('CakeStart.Sections');
        $options = [];
        foreach ($this->SectionWorkspace->sections() as $section) {
            if ((int)$section->id === (int)$this->section->id || $sections->collectionClass($section) === static::class) {
                $options[$section->id] = $section->name . ' (ID ' . $section->id . ')';
            }
        }

        return $options;
    }

    /** Validate an explicitly requested move before saving the entity. */
    protected function moveCollectionItem(EntityInterface $entity): bool
    {
        $value = $this->request->getData('section_id');
        if ($value === null) {
            return true;
        }
        $id = (is_int($value) || is_string($value))
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if (!$id || !isset($this->collectionSectionOptions()[$id])) {
            $entity->setError('section_id', __('Select a compatible section.'));
            return false;
        }
        $entity->set('section_id', $id);

        return true;
    }

    /** Return to Settings if the last inactive item has been moved or deleted. */
    protected function collectionReturnUrl(bool $resetPage = false): array
    {
        if (!$this->collectionActive && !$this->fetchTable(static::COLLECTION_TABLE)->exists(['section_id' => $this->section->id])) {
            return ['plugin' => 'CakeStart', 'prefix' => 'Admin', 'controller' => 'Sections', 'action' => 'index',
                '?' => ['section_id' => $this->section->id, 'tab' => 'settings']];
        }

        $query = $this->request->getQueryParams();
        unset($query['_modal']);
        if ($resetPage) {
            unset($query['page']);
        }

        return ['action' => 'index', '?' => $query];
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);

        if (!$this->section) {
            return;
        }

        $this->set('section', $this->section);
        $this->set('collectionActive', $this->collectionActive);
        $collectionQuery = ['section_id' => $this->section->id, 'from' => 'sections'];
        $this->set(compact('collectionQuery'));

        if ($this->request->getParam('action') !== 'index') {
            return;
        }

        // List controls are independent of the section workspace.
        $filters = array_diff_key($this->request->getQueryParams(), array_flip([
            'section_id', 'from', 'filter', 'page', 'limit', 'sort', 'direction', '_modal',
        ]));
        $filterActive = !empty($this->af($filters));
        $filterOpen = $filterActive || $this->request->getQuery('filter') !== null;
        $canReorder = $this->collectionActive && !$filterActive && $this->q('sort') === null
            && $this->isAction('priority') && $this->SectionWorkspace->canRoute(['action' => 'priority']);

        $this->set(compact('filterActive', 'filterOpen', 'canReorder'));
        $this->SectionWorkspace->prepare($this->section);
    }

    public array $paginate = [
        'limit' => 20,
        'maxLimit' => 1000,
    ];
}
