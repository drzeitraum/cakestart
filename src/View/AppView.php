<?php
declare(strict_types=1);

namespace CakeStart\View;

use Cake\View\View;

class AppView extends View
{
    public function initialize(): void
    {
        parent::initialize();

        $config = dirname(__DIR__, 2) . '/config/';

        $this->addHelper('Form', ['templates' => require $config . 'form.php']);
        $this->addHelper('Paginator', ['templates' => require $config . 'paginator.php']);
        $this->addHelper('Text', ['className' => 'CakeStart.Text']);
        $this->addHelper('CakeStart.Icon');
        $this->addHelper('CakeStart.VisitorFlags');
        $this->addHelper('CakeStart.Permission');
        $this->addHelper('CakeStart.Collection');
    }
}
