# Layouts

Layout は Section のコンテンツをフロントエンドのテンプレートで包みます。Layout は他の Layout を継承できます。

## Layout を作成する

アプリケーションにエレメントを作成します。例えば `templates/element/layouts/page.php`：

```php
<main class="page">
    <?= $content ?>
</main>
```

Admin → Layouts で Page という名前の Layout をテンプレート `page` で作成します。Section の設定で選択します。テンプレートの選択肢には `shop/item` のような入れ子のエレメントを含む既存 Layout エレメントが表示されます。存在しないテンプレートは拒否されます。

## 継承

Page の親 Layout に Default を設定します。

```text
Default [default]
└── Page [page]
```

CakeStart は Section と Cell を描画し、結果を `page.php` で包み、さらに `default.php` で包みます。最外層のエレメントには HTML ドキュメント、ヘッダー、ナビゲーション、フッターを含めることができます。

各エレメントには `$section`、`$navigation`、`$breadcrumbs`、`$content` が渡されます。`$pageMeta` はアプリケーションが描画するページのメタデータを提供します（[SEO](seo.md) を参照）。テキスト値はエスケープしてください。`$content` は描画済みの HTML です。

循環継承は拒否されます。Section または子 Layout が参照している Layout は削除できません。

ナビゲーション、パンくずリスト、メタデータには [開発者 API](api.md) を利用できます。従来のレイアウト変数も引き続き使用できます。
