<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\View\Helper;

class CollectionHelper extends Helper
{
    use LocatorAwareTrait;

    private ?array $sections = null;

    /** Get the public URL of a collection item. */
    public function url(EntityInterface $item, bool $full = true): ?string
    {
        $table = $this->fetchTable('CakeStart.Sections');

        // Load the section tree once per view, not once per item.
        $rows = $this->getView()->getRequest()->getAttribute('sectionAllRows');
        $this->sections ??= is_array($rows) ? $rows : $table->find()
            ->all()->indexBy('id')->toArray();

        return $table->itemUrl($item, $full, $this->sections);
    }
}
