# 管理画面

CakeStart は、共通のフォーム、ボタン、フィルター、モーダル、並べ替え機能を備えた Bootstrap ベースの管理画面を提供します。

上部ナビゲーションは現在の領域を強調します。Sections と Layouts は直接アクセスでき、Users はユーザー・ロール・権限、Tools は Sitemap、Help はドキュメントと不具合報告へのリンクを提供します。メニュー項目はルートの権限に応じて表示されます。フッターには `VERSION.txt` のインストール済み CakeStart バージョンが表示されます。

管理画面とログイン画面は、公開アプリケーションの favicon とは独立した青い CS favicon（CakeStart プラグイン内の `webroot/img/admin-favicon.ico`）を使用します。公開側のアイコンはアプリケーションで管理します。管理画面の CSS では CakePHP の色を使ったアクセントとして `--cs-framework-accent: #d33c43` を定義し、ナビゲーションバーは青色のままです。

## アプリケーションのコントローラーを追加する

`src/Controller/Admin/ExamplesController.php`：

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

`templates/Admin/Examples/index.php` を作成し、Permissions に `admin.examples.index` を登録します。アプリケーションの Admin ルートは別途登録してください。[Admin ルート](routing.md#admin-ルート) を参照してください。基底コントローラーは認証、RBAC、管理画面の View と Layout、Modal および Action コンポーネントを提供します。レコードが Section に属する場合は、独立した一覧ではなく [Collection インターフェース](collections.md) を利用してください。

## 共通エレメント

一覧テンプレートの例：

```php
<?= $this->element('CakeStart.btn/add') ?>
<?= $this->element('CakeStart.btn/edit', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.btn/delete', ['url' => [$example->id]]) ?>
<?= $this->element('CakeStart.paginator') ?>
```

共通の SEO 項目には、Entity にバインドしたフォーム内で `CakeStart.admin/seo_fields` を利用します。共通モーダル処理は入力エラーのあるタブを開きます。

## モーダルフォーム

`data-cs-modal` を持つリンクは Bootstrap のモーダルを開きます。フォームに `data-cs-modal-form` を指定します。保存に成功したら次を返します。

```php
return $this->Modal->success(['action' => 'index']);
```

バリデーションエラー時は `$this->Modal->invalid()` を呼び出し、エラーを含むフォームを描画します。モーダルの検証失敗時は 422、成功時はリダイレクト情報が返されます。通常のリクエストは通常のリダイレクトを使用します。

## ステータスと並べ替え

Action コンポーネントは `toggle($table, $id, $field = 'is_enabled', $where = [])` と `priority($table, $where = [], $field = 'priority')` を提供します。Collection の変更時は POST を必須とし、対象範囲を明示します。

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

フラットな一覧の並べ替えでは `data-cs-sortable`、`data-cs-sort-handle`、`tr[data-id]`、`data-action` の URL を使用します。ページのオフセットは Paginator が提供します。完全な実装例はデモの Products 一覧を参照してください。階層型 Section の並べ替えには専用のエンドポイントがあります。

## ダッシュボードと権限

ダッシュボードウィジェットの設定は [設定](configuration.md) を参照してください。共通ボタンはルートの権限を考慮しますが、独自のアクションでは認可、レコードの範囲、HTTP メソッドを必ず検証してください。[権限](permissions.md) を参照してください。
