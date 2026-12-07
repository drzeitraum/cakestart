# Collections

Collection は商品やニュースなど、通常のアプリケーションのレコードを Section に関連付けます。CakeStart はルーティングと管理画面との統合を提供し、データと CRUD はアプリケーションが管理します。

## 1. モデルと Section を作成する

`products` テーブル、`ProductsTable`、`Product` Entity を作成します。以下のコントローラーで使用する `section_id`、`slug`、`title`、`is_enabled`、`meta_title`、`meta_description`、`is_indexable` を用意してください。並べ替え用に `priority` を追加します。サイトマップの項目は [SEO](seo.md) を参照してください。Catalog という Section を作成し、Controller に `Products`、Action と Prefix は空欄、必要に応じてサフィックスに `.html` を指定します。

## 2. 公開側のコントローラー

`src/Controller/ProductsController.php`：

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

通常どおり `templates/Products/index.php` と `view.php` を作成します。リクエストから Section のコンテキストが提供されます。その ID でクエリの対象範囲を限定してください。

## 3. 管理画面のコントローラー

`src/Controller/Admin/ProductsController.php`（最小の一覧実装）：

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

アプリケーション側のアクションの権限とルートを登録します（[権限](permissions.md)、[ルーティング](routing.md) を参照）。Sections で Products タブを開きます。基底コントローラーが `$this->section`、`$collectionQuery`、管理用ワークスペースを提供するため、一覧 View はレコードとフィルターを描画するだけです。このコンテキストには URL 内の `section_id` と `from=sections` が必要です。独立した Admin コントローラーには Collection インターフェースは不要です。

`COLLECTION_TABLE` は件数取得とカスケード削除を有効にします。Collection のすべてのクエリと変更処理は `section_id` で明示的に限定し、作成時は所属先の ID を設定してください。Sections と同じデータベース接続を使用します。Section ごとの ACL はありません。

## クエリヘルパー

| メソッド | 戻り値 |
| --- | --- |
| `q($key)` | 前後の空白を除いた文字列または null |
| `q($key, 'int')` | 正の整数または null |
| `q($key, 'bool')` | 0/1 を false/true に変換した値、または null |
| `q($key, 'number')` | 有限の非負数または null |
| `q($key, 'like')` | `%value%` または null |
| `af($conditions)` | null と空文字列を除外し、0 と false を保持 |

`q()` に配列のクエリ値を渡すと HTTP 400 が返ります。LIKE のワイルドカードはそのまま機能します。GET フォームでは `valueSources => ['query']` を使用し、リンクとフォームで `section_id` と `from` を維持します。

## 公開リンク

```php
$url = $this->Collection->url($product);
$path = $this->Collection->url($product, false);
```

独自の View では `CakeStart.Collection` を読み込みます。バックエンドでは `$this->fetchTable('CakeStart.Sections')->itemUrl($product)` を使用します。Entity またはその Section を公開できない場合（スラッグが競合する場合を含む）、ヘルパーは null を返します。絶対 URL にはサイトのオリジンが必要です。

子 Section は無効化されていても URL セグメントを予約します。競合する Collection レコードの URL は、子 Section が無効な間は 404 となり、`itemUrl()` は null を返し、Sitemap には競合するレコードが含まれません。別のスラッグまたは `.html` などのサフィックスを使用してください。ローカライズの有無にかかわらず適用されます。

## レコードの編集と移動

Section のコントローラーを変更すると、古いレコードは非アクティブな Collection として保持されます。既存レコードの編集・削除は可能ですが、追加、ステータス切り替え、並べ替えにはアクティブな Collection が必要です。View では `$collectionActive` を利用できます。

レコードの移動を許可するには、`section_id` の一括代入を防止し、Entity の取得を現在の Section に限定し、保存前に移動先を検証します。

```php
$sectionOptions = $this->collectionSectionOptions();
if ($this->moveCollectionItem($entity) && $table->save($entity)) {
    return $this->Modal->success($this->collectionReturnUrl(true));
}
```

`$sectionOptions` を Section の選択フィールドに渡します。互換性のある移動先のみが表示されます。最後の非アクティブレコードがなくなると `collectionReturnUrl()` は Settings に戻ります。`true` を指定するとページネーションをリセットします。

共通の CRUD 操作には [管理画面](admin.md) を利用します。デモの Products と News に完全な実装例があります。レコードの削除・移行が完了するまで登録済みコントローラーを維持してください。Section の削除は、非アクティブなものを含むすべての登録済み Collection にカスケードします。
