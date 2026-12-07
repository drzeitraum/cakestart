# SEO とサイトマップ

## ページのメタデータ

Section の SEO タブでタイトル、説明、キーワード、インデックス設定を編集します。リソースコントローラーはレコード固有のメタデータを提供できます。

```php
$this->set('pageBreadcrumb', $product->title);
$this->set('pageMeta', [
    'title' => $product->meta_title ?: $product->title,
    'description' => $product->meta_description ?: '',
    'is_indexable' => (bool)$product->is_indexable,
]);
```

CakeStart はメタデータと絶対 canonical URL を解決します。`App.fullBaseUrl` にサイトのオリジンを設定してください。アプリケーションの Layout でタグを描画します。例：

```php
<title><?= h($pageMeta['title']) ?></title>
<?php if (!empty($pageMeta['description'])) { ?>
    <meta name="description" content="<?= h($pageMeta['description']) ?>">
<?php } ?>
<?php if (!empty($pageMeta['canonical'])) { ?>
    <link rel="canonical" href="<?= h($pageMeta['canonical']) ?>">
<?php } ?>
```

`pageMeta['canonical']` は HTTP(S) URL またはルート相対パスで上書きできます。`null` で出力を抑止します。インデックス対象外の Section やレコードには `X-Robots-Tag: noindex` が付与されます。`webroot/robots.txt` はアプリケーションが管理します。デモは既定ですべてのクロールをブロックします。インデックス可能なサイトの公開前にこのファイルを確認してください。

## サイトマップを生成する

Tools → Sitemap → Generate を使用するか、アプリケーションのルートディレクトリで実行します。

```sh
bin/cake cakestart sitemap
```

このコマンドは `webroot/sitemap.xml` に出力します。サイトのオリジンが設定されていない場合は `--base-url https://example.com` を指定してください。cron を使った定期生成の例：

```cron
0 */12 * * * cd /path/to/my-site && bin/cake cakestart sitemap
```

出力ディレクトリと一時ディレクトリに書き込み可能なアプリケーションの実行ユーザーで実行します。通常の HTTP リクエストや編集ではサイトマップは再生成されません。

## Collection のレコードを含める

標準のリソースルーティングでは、公開コントローラーに `view()` があり、対応する Table に `section_id`、`slug`、`is_enabled`、`is_indexable`、`is_in_sitemap` が必要です。ジェネレーターは Section ごとにレコードを限定します。代わりに独自の `findSitemap($query, $section)` Finder で所属を定義することもできます。既存のフラグは引き続き適用されます。ルートの 404 Section は除外され、無効な親の配下は探索されません。

更新頻度と優先度はレコード → Section → 親 Section → 設定の順に継承されます。null は継承を意味し、0 は有効な明示的優先度です。任意のレコード項目は `sitemap_changefreq` と `sitemap_priority` です。`lastmod` は利用可能なコンテンツの日時を使用し、不明な日時は省略されます。大きなサイトマップは 50,000 URL または 50 MiB で分割されます。1 つの出力パスはベースパスを含む 1 つの公開サイト URL に対応します。

## データベース以外のリソースを含める

この機能は RC1 より後の開発版で利用可能です。

`view($slug)` を持ち、Section に明示的な Action がないリソースコントローラーには、アプリケーションの `config/cakestart.php` でプロバイダーを登録します。

```php
'Sitemap' => [
    'providers' => [
        'Documentation' => [\App\Service\DocumentationPages::class, 'sitemap'],
    ],
],
```

Callable は Section Entity を受け取り、配列またはオブジェクトの Iterable を返します。例えばアプリケーションサービスは以下を返すことができます。

```php
public static function sitemap(object $section): iterable
{
    yield ['slug' => 'installation'];
    yield ['slug' => 'configuration', 'modified' => '2026-01-15'];
}
```

公開可能で canonical な実在する項目のみを、一意なスラッグで返してください。任意の項目：`created`、`modified`、`is_enabled`、`is_indexable`、`is_in_sitemap`、`sitemap_changefreq`、`sitemap_priority`。3 つのフラグを省略すると既定で true になります。不明な更新日時は省略できます。Section の SEO フラグ、サフィックス、子 Section との競合チェックは引き続き適用されます。プロバイダーは該当コントローラーの ORM によるリソース検出を置き換えます。未設定のコントローラーの動作は変わりません。Prefix 付きのコントローラーでは `Public/Documentation` のようなキーを使います。非公開ファイルは登録しないでください。

ローカライズされたリソースでは、プロバイダーは `LocalizationService::localeFor($section)` で Section の有効な言語を取得できます。その言語で利用可能な項目だけを返してください。Sitemap は既存の Section パスを使用するため、項目のスラッグに言語プレフィックスを付けないでください。

## 言語別の代替 URL（RC1 より後の開発版）

ローカライズを有効にすると、`pageMeta['hreflang']` に関連付けられた Section 翻訳の言語コードと絶対 URL が入ります。レイアウトで `link rel="alternate"` と `hreflang` を出力します。到達可能でインデックス可能な対応ページのみを対象とし、自己参照と2言語以上が必要です。エラー、noindex 応答、自己 canonical ではないページは対象外です。リソース詳細ではアプリケーションのコントローラーが、現在の項目を含む言語コードから `['url' => '/section/item', 'is_indexable' => true]` への対応を `pageMeta['translations']` で明示します。公開状態、canonical、言語、相互参照を確認し、Section だけでリソースの同一性を判断しないでください。リクエスト属性 `sectionTranslations` は対応する Section (`section`, `url`, `is_indexable`) を提供します。ビュー変数 `languageLinks` は公開済み言語ホームへフォールバックできますが、そのリンクは hreflang の対応ページではありません。

## サブディレクトリへのインストール

通常の CakePHP URL リライトを使用して `https://example.com/cms/` で公開する場合は、アプリケーション設定でオリジンとベースパスを別々に指定します。`App.fullBaseUrl` にベースパスを含めないでください。HTTP のログインリダイレクト、VisitorFlags のトークン除去、管理画面からの Sitemap 生成はリクエストのベースパスを使用します。CLI のインストールと Sitemap は `App.base` を使用します。`--base-url` は Sitemap に限り両方を上書きします。Web サーバーもこのパスに合わせて設定してください。サブディレクトリへの実際のデプロイによる総合テストは未実施です。

```php
'App' => [
    'fullBaseUrl' => 'https://example.com',
    'base' => '/cms',
],
```

```bash
bin/cake cakestart sitemap --base-url https://example.com/cms
```
