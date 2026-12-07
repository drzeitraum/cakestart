<?php
declare(strict_types=1);

namespace CakeStart\Model\Entity;

use Cake\ORM\Entity;

class Section extends Entity
{
    public function isSystem(): bool
    {
        return !$this->isNew()
            && $this->getOriginal('parent_id') === null
            && in_array($this->getOriginal('slug'), ['home', '404'], true);
    }

    protected array $_accessible = [
        'parent_id' => true,
        'locale' => true,
        'page_type' => true,
        'translation_parent_id' => true,
        'layout_id' => true,
        'name' => true,
        'slug' => true,
        'title' => true,
        'content' => true,
        'controller' => true,
        'action' => true,
        'prefix' => true,
        'meta_title' => true,
        'meta_description' => true,
        'is_enabled' => true,
        'is_in_menu' => true,
        'priority' => true,
        'item_suffix' => true,
        'is_indexable' => true,
        'is_in_sitemap' => true,
        'sitemap_changefreq' => true,
        'sitemap_priority' => true,
        'meta_keywords' => true,
    ];
}
