<?php
declare(strict_types=1);

namespace CakeStart\View\Helper;

use Cake\View\Helper;

class IconHelper extends Helper
{
    protected array $helpers = ['Url'];

    public function svg(string $name, string $class = 'cs-icon'): string
    {
        $name = preg_replace('/[^a-z0-9_-]/i', '', $name);
        $href = $this->Url->assetUrl('CakeStart.assets/open-iconic/sprite.min.svg') . '#' . $name;

        return sprintf(
            '<svg class="%s"><use href="%s"></use></svg>',
            h($class),
            h($href)
        );
    }
}
