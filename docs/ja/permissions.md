# 権限（RBAC）

各ユーザーは 1 つのロールを持ちます。システムロール `admin` には全権限があります。それ以外の有効なユーザーは、有効なロールの権限とユーザー個別の上書き設定が適用されます。

## アクセスを許可する

Admin → Permissions で保護するアクションごとに権限コードを作成します。例：

```text
admin.cakestart.sections.index
admin.products.index
admin.products.edit
admin.products.delete
```

`url` タイプはルート用、`ui` タイプは機能の明示的な権限チェック用です。ルートコードは Prefix、Plugin、Controller、Action で構成されます（小文字、ドット区切り、空の要素は除外）。

権限をロールまたはユーザー個別に割り当てます。`all` はアクセス許可、`none` は拒否です。個別設定がない場合はロールのルールが適用されます。無効または未登録の権限は一般ユーザーのアクセスを拒否します。

## コードでアクセスを検証する

CakeStart の Admin 基底コントローラーを継承するコントローラーは `beforeFilter()` で自動的にルート権限を検証します。オーバーライドする場合は親メソッドを呼び出してください。明示的な検証の例：

```php
use CakeStart\Service\Permission\PermissionService;

$permissions = new PermissionService();
$allowed = $permissions->can($userId, 'admin.products.edit');
```

View 内での例：

```php
<?php if ($this->Permission->canRoute([
    'prefix' => 'Admin', 'plugin' => null,
    'controller' => 'Products', 'action' => 'edit',
])) { ?>
    <?= $this->element('CakeStart.btn/edit', ['url' => [$product->id]]) ?>
<?php } ?>
```

現在のリクエストが CakeStart に属する場合、アプリケーション側のルートには `plugin => null` を指定します。ヘルパーは `can()`、`scope()`、`isAdmin()` も提供します。ボタンを非表示にするだけではセキュリティチェックになりません。

## Section の権限

| `admin.cakestart.` に続くコード | タイプ | アクセス |
| --- | --- | --- |
| `sections.index` | url | ワークスペース |
| `sections.edit` | url | 構造設定 |
| `sections.editcontent` | ui | コンテンツ |
| `sections.editseo` | ui | SEO |
| `sections.copy` | url | Section とブランチのコピー |
| `tools.sitemap` | url | サイトマップの状態 |
| `tools.generatesitemap` | url | サイトマップの生成 |

Collection と Cell のアクションには別の権限があります。Section ごとの ACL はありません。Section の削除は関連レコードをカスケード削除するため、信頼できるユーザーにのみ許可してください。[セキュリティ](security.md) を参照してください。

コピーには `sections.add`、`sections.editcontent`、`sections.editseo`、`sectioncells.add` も必要です。マイグレーションはコピー権限を登録しますが、既存のロールには付与しません。

## RBAC の読み取り専用アクセス

この機能は RC1 より後の開発版で利用可能です。

以下の `url` 権限により、管理者以外のユーザーにも閲覧を許可できます（GET/HEAD のみ）。

| `admin.cakestart.` に続くコード | アクセス |
| --- | --- |
| `users.index` | ユーザー一覧 |
| `users.permissions` | 個別の権限割り当て |
| `roles.index` | ロール一覧 |
| `roles.view` | ロールの権限割り当て |
| `permissions.index` | 権限カタログ |

必要なルートの権限だけを付与します。マイグレーションはこれらの権限を登録しますが、既存のロールには割り当てません。アカウント編集、パスワードとログインキーの変更、権限変更、およびすべての書き込みは、対応する書き込みルートをカタログに追加しても管理者専用です。管理者以外の閲覧ユーザーには操作列と編集コントロールは表示されません。アカウント一覧と権限割り当ての表示ではパスワードハッシュやログインキーを取得しません。

任意の表示要素には個別の `ui` 権限（例：`admin.products.index.actions`）を設定し、テーブルの見出しとセルを `$this->Permission->can('admin.products.index.actions')` の条件で囲みます。実際のアクションのルート権限は必ず別途検証してください。UI のチェックはリクエストを認可するものではありません。
