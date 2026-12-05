<?php
declare(strict_types=1);

namespace CakeStart\Controller\Component;

use Cake\Controller\Component;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Routing\Router;

class ModalComponent extends Component
{
    public function isRequest(): bool
    {
        $request = $this->getController()->getRequest();

        return $request->getQuery('_modal') === '1'
            || $request->getData('_modal') === '1'
            || $request->getHeaderLine('X-CakeStart-Modal') === '1';
    }

    public function beforeRender(EventInterface $event): void
    {
        if ($this->isRequest()) $this->getController()->viewBuilder()->disableAutoLayout();
    }

    public function invalid(): void
    {
        $controller = $this->getController();
        $controller->setResponse($controller->getResponse()->withStatus(422));
    }

    public function success(array|string $url): Response
    {
        $controller = $this->getController();

        if (!$this->isRequest()) return $controller->redirect($url);

        return $controller->getResponse()
            ->withType('application/json')
            ->withStringBody(json_encode(['redirect' => Router::url($url)], JSON_THROW_ON_ERROR));
    }
}
