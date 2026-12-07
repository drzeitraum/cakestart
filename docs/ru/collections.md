# Коллекции (Collections)

Коллекция связывает обычные записи приложения (например, товары или новости) с разделом. CakeStart предоставляет маршрутизацию и интеграцию с админкой; данные и CRUD принадлежат приложению.

## 1. Создание модели и раздела

Создайте таблицу `products`, класс `ProductsTable` и Entity `Product`. Для контроллера ниже добавьте `section_id`, `slug`, `title`, `is_enabled`, `meta_title`, `meta_description` и `is_indexable`. Для сортировки добавьте `priority`; поля Sitemap описаны в [SEO](seo.md). Создайте раздел Catalog с Controller `Products`, пустыми Action и Prefix и, при необходимости, суффиксом `.html`.

## 2. Публичный контроллер

`src/Controller/ProductsController.php`:

```php
<?php
declare(strict_types=1);

namespace App\Controller;

class ProductsController extends AppController
{
    public function index(): void
    {
        $section = $this->getRequest()->getAttribute('section');
        $products = $this->fetchTable('Products')->find()
            ->where(['section_id' => $section->id, 'is_enabled' => true])
            ->orderBy(['priority' => 'ASC', 'id' => 'ASC'])
            ->all()->toArray();

        $this->set(compact('section', 'products'));
    }

    public function view(string $slug): void
    {
        $section = $this->getRequest()->getAttribute('section');
        $product = $this->fetchTable('Products')->find()
            ->where(['section_id' => $section->id, 'slug' => $slug, 'is_enabled' => true])
            ->firstOrFail();

        $this->set('pageBreadcrumb', $product->title);
        $this->set('pageMeta', [
            'title' => $product->meta_title ?: $product->title,
            'description' => $product->meta_description ?: '',
            'is_indexable' => (bool)$product->is_indexable,
        ]);
        $this->set(compact('section', 'product'));
    }
}
```

Создайте `templates/Products/index.php` и `view.php` обычным способом. Раздел доступен в запросе; ограничивайте выборки его ID.

## 3. Контроллер админки

`src/Controller/Admin/ProductsController.php` (минимальный список):

```php
<?php
namespace App\Controller\Admin;

use CakeStart\Controller\Admin\AppController;
use CakeStart\Contract\SectionCollectionInterface;

class ProductsController extends AppController implements SectionCollectionInterface
{
    public const COLLECTION_TABLE = 'Products';

    public function index(): void
    {
        $products = $this->fetchTable('Products')->find()
            ->where(['section_id' => $this->section->id])
            ->where($this->af([
                'id' => $this->q('id', 'int'),
                'title LIKE' => $this->q('title', 'like'),
                'is_enabled' => $this->q('is_enabled', 'bool'),
            ]));

        $products = $this->paginate($products);
        $this->set(compact('products'));
    }
}
```

Зарегистрируйте разрешения и маршруты действий приложения (см. [Права доступа](permissions.md) и [Маршрутизация](routing.md)). Откройте вкладку Products в Sections. Базовый контроллер предоставляет `$this->section`, `$collectionQuery` и общую рабочую область. Шаблон списка выводит только записи и фильтры. Для контекста в URL обязательны `section_id` и `from=sections`. Независимым контроллерам админки интерфейс коллекции не нужен.

`COLLECTION_TABLE` используется для подсчёта записей и каскадного удаления. Все выборки и изменения записей нужно явно ограничивать по `section_id`; при добавлении задавайте ID владельца. Используйте одно подключение к БД с Sections. Отдельных прав на каждый раздел нет.

## Методы для фильтрации

| Метод | Результат |
| --- | --- |
| `q($key)` | Строка без крайних пробелов или null |
| `q($key, 'int')` | Положительное целое или null |
| `q($key, 'bool')` | 0/1 как false/true либо null |
| `q($key, 'number')` | Конечное неотрицательное число или null |
| `q($key, 'like')` | `%value%` или null |
| `af($conditions)` | Удаляет null и пустые строки, сохраняет ноль и false |

Если в `q()` передан массив параметров запроса, возвращается HTTP 400. Символы подстановки LIKE сохраняют своё значение. Для GET-форм используйте `valueSources => ['query']`; сохраняйте `section_id` и `from` в ссылках и формах.

## Публичные ссылки

```php
$url = $this->Collection->url($product);
$path = $this->Collection->url($product, false);
```

В собственном View подключите `CakeStart.Collection`. В серверном коде используйте `$this->fetchTable('CakeStart.Sections')->itemUrl($product)`. Helper возвращает null, если запись или раздел недоступны для публикации, в том числе при конфликте slug. Для абсолютного URL нужен адрес сайта.

Дочерний раздел резервирует свой сегмент URL даже в отключённом состоянии. При совпадении адрес записи коллекции возвращает 404, пока раздел отключён; `itemUrl()` возвращает null, а Sitemap исключает конфликтующую запись. Используйте другой slug или суффикс, например `.html`. Правило действует с локализацией и без неё.

## Редактирование и перенос записей

При смене контроллера раздела старые записи остаются в неактивной коллекции. Их можно редактировать и удалять; добавление, включение/выключение и сортировка доступны только в активной коллекции. В шаблонах доступна переменная `$collectionActive`.

Чтобы разрешить перенос, исключите `section_id` из массового присваивания, ограничьте поиск записи текущим разделом и проверьте перенос перед сохранением:

```php
$sectionOptions = $this->collectionSectionOptions();
if ($this->moveCollectionItem($entity) && $table->save($entity)) {
    return $this->Modal->success($this->collectionReturnUrl(true));
}
```

Передайте `$sectionOptions` в поле выбора раздела. Предлагаются только совместимые назначения. `collectionReturnUrl()` возвращает к Settings, если в неактивной коллекции больше нет записей; `true` сбрасывает страницу пагинации.

Общие средства CRUD описаны в разделе [Админка](admin.md). Полные рабочие примеры — Products и News в демо. Не удаляйте зарегистрированные контроллеры, пока их записи не удалены или не перенесены: при удалении раздела удаляются записи всех зарегистрированных коллекций, включая неактивные.
