# Section Cells

Cells are reusable page blocks implemented with the standard CakePHP Cell API.

## Create a block

In the application, create `src/View/Cell/HeroCell.php`:

```php
<?php
namespace App\View\Cell;

use Cake\View\Cell;

class HeroCell extends Cell
{
    public function display(string $title, string $text = ''): void
    {
        $this->set(compact('title', 'text'));
    }
}
```

Create `templates/cell/Hero/display.php`:

```php
<h2><?= h($title) ?></h2>
<p><?= h($text) ?></p>
```

Open a Section → Cells → Add. Select `Hero`, action `display`, template `display`, and enter the title and text. CakeStart discovers the parameters from the method signature.

## Parameters and templates

New parameter values are stored as named JSON:

```json
{"title": "Welcome", "text": "Our website"}
```

Supported Admin parameter types: string, int, float and bool. Optional values can use PHP defaults. Parameterless Cells are supported. Renaming parameters or adding required parameters may require updating stored configuration. Legacy positional arrays must be migrated before reordering arguments.

Add alternative templates under `templates/cell/Hero/` to change the appearance without changing the Cell class. Enabled Cells render in priority order after the main content, before the Layout. They are skipped on resource detail pages.

Only expose trusted Cell methods: editors can configure their invocation.
