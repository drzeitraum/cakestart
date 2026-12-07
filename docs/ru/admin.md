# Админка

CakeStart предоставляет административный интерфейс на Bootstrap с общими формами, кнопками, фильтрами, модальными окнами и сортировкой.

Верхнее меню выделяет текущий раздел. Sections и Layouts доступны напрямую; Users объединяет пользователей, роли и разрешения, Tools содержит Sitemap, Help ведёт к документации и сообщениям об ошибках. Пункты меню фильтруются по правам доступа к маршрутам. В подвале отображается версия установленного CakeStart из `VERSION.txt`.

Административный макет и страница входа используют собственный синий favicon CS (`webroot/img/admin-favicon.ico` внутри плагина CakeStart), независимо от favicon публичного приложения. Публичный значок подключает само приложение. В стилях админки определена переменная `--cs-framework-accent: #d33c43` для акцента в цвете CakePHP; верхняя панель остаётся синей.

## Добавление контроллера приложения

`src/Controller/Admin/ExamplesController.php`:

```php
<?php
namespace App\Controller\Admin;

use CakeStart\Controller\Admin\AppController;

class ExamplesController extends AppController
{
    public function index(): void
    {
        $examples = $this->paginate($this->fetchTable('Examples')->find());
        $this->set(compact('examples'));
    }
}
```

Создайте `templates/Admin/Examples/index.php`. Зарегистрируйте маршруты Admin приложения отдельно от маршрутов плагина (см. [Маршрутизация](routing.md#маршруты-админки)). Зарегистрируйте `admin.examples.index` в Permissions. Базовый контроллер предоставляет аутентификацию, RBAC, Admin View и макет, компоненты Modal и Action. Если записи принадлежат разделам, вместо независимого списка используйте [интерфейс коллекции](collections.md).

## Общие элементы

В шаблоне списка:

```php
<?= $this->element('CakeStart.btn/add') ?>
<?= $this->element('CakeStart.btn/edit', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.btn/delete', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.paginator') ?>
```

Для общих SEO-полей используйте `CakeStart.admin/seo_fields` внутри формы, связанной с Entity. Общая логика модального окна открывает вкладку с ошибками.

## Модальные формы

Ссылки с `data-cs-modal` открывают модальное окно Bootstrap. У формы укажите `data-cs-modal-form`. После успешного сохранения верните:

```php
return $this->Modal->success(['action' => 'index']);
```

При ошибке валидации вызовите `$this->Modal->invalid()` и выведите форму с ошибками. Модальная форма при ошибке возвращает 422, при успехе — данные для перехода. Обычный запрос использует стандартный редирект.

## Статус и сортировка

Компонент Action предоставляет `toggle($table, $id, $field = 'is_enabled', $where = [])` и `priority($table, $where = [], $field = 'priority')`. Требуйте POST и явно ограничивайте область изменений коллекции:

```php
public function toggle(int $id)
{
    $this->request->allowMethod(['post']);
    if (!$this->Action->toggle('Products', $id, 'is_enabled', ['section_id' => $this->section->id])) {
        return $this->response->withStatus(422);
    }
    return $this->response->withStatus(204);
}
```

Для сортировки обычных списков используются `data-cs-sortable`, `data-cs-sort-handle`, `tr[data-id]` и URL в `data-action`; пагинатор определяет смещение страницы. Полный пример — список Products в демо. Для вложенных разделов предусмотрено отдельное действие сортировки.

## Dashboard и права доступа

Настройка виджетов описана в разделе [Конфигурация](configuration.md). Общие кнопки учитывают права на маршруты, но собственные действия должны проверять права, область записей и HTTP-методы на сервере. См. [Права доступа](permissions.md).
