<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\I18n\I18n;
use Cake\Utility\Inflector;
use Cake\View\Helper\TextHelper as CakeTextHelper;

class TextHelper extends CakeTextHelper
{
    public function actionEntityTitle(?string $action = null, ?string $controller = null): string
    {
        $request = $this->getView()->getRequest();

        $action ??= $request->getParam('action');
        $controller ??= $request->getParam('controller');

        $actionText = $this->sentence($action);

        $entityText = Inflector::underscore($controller);
        $entityText = Inflector::singularize($entityText);
        $entityText = Inflector::humanize($entityText);
        $entityText = mb_strtolower($entityText);

        return I18n::getTranslator()->translate(trim($actionText . ' ' . $entityText));
    }

    public function sentence(?string $value): string
    {
        if (!$value) return '';

        $text = mb_strtolower(Inflector::humanize(Inflector::underscore($value)));

        return ucfirst($text);
    }
}
