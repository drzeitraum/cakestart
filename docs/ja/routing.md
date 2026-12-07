# ルーティング

CakeStart は `/` を Home に、`/sitemap.xml` を静的サイトマップにルーティングし、それ以外の公開パスは Section ツリーを介して解決します。

## 公開側のコントローラー

コントローラーが未設定の Section は自身の HTML コンテンツを表示します。コントローラーが設定され Action が空の場合、Section の URL で `index()`、追加のパスセグメントが 1 つある場合は `view($slug)` を呼び出します。サフィックスを設定している場合はそのサフィックスが必須です。Action を明示的に設定した場合、残りのセグメントは位置引数として渡されます。

アプリケーションのコントローラーは解決された Section を取得できます。

```php
$section = $this->getRequest()->getAttribute('section');
```

`Localization.enabled` が有効な場合、ホストコントローラーとレイアウトは有効な `sectionLocale` と `sectionHome`（`id` と `url` を持つ配列、公開 Home がなければ `null`）も受け取ります。コントローラーではリクエスト属性、レイアウトではビュー変数として参照できます。ホストのディスパッチ前に CakePHP のロケールを設定します。既存の Section ツリーが引き続きルーティングを担当します。

ローカライズが有効な場合、リクエスト属性 `sectionPages` には現在の言語で公開され、到達可能な Section（404 を除く）が Section ID をキーとして格納されます。各要素は `section`（エンティティ）と `url`（サイト相対の Section URL。デフォルトの Home は `/`）を持ちます。メニューに表示しないページも含まれます。レイアウトのリンクでは言語プレフィックスを推測せず、この属性を使用してください。ローカライズが無効な場合は `null` です。

通常の自動描画による HTML View は Section Layout で包まれます。明示的に返すレスポンス（`return $this->render()` を含む）、リダイレクト、JSON、ダウンロード、自動描画の無効化は CMS Layout を経由しません。CMS Layout を利用する場合は View 変数を設定し、CakePHP の通常の描画処理に任せます。

コントローラーのミドルウェアはアクションの前に実行され、`only` と `except` のルールも適用されます。CakePHP と同様に登録済みアプリケーションサービスをコントローラーとアクションのパラメーターに注入できます。ディスパッチを中断したりレスポンスの本文やステータスを置き換えたりするミドルウェアのレスポンスは CMS Layout を経由しません。アプリケーションレベルのミドルウェアは二重に実行されません。

余分な位置引数は無視せず、HTTP 404 として拒否します。省略可能な引数、可変長引数、依存性注入に対応します。本番環境では、存在しない Section パス、Controller の Action、レコードに対して、解決された言語の有効な 404 Section を使用します。該当する 404 がない場合はデフォルト言語にフォールバックします。各言語の 404 Section は有効にしたまま、ナビゲーション、インデックス、サイトマップから除外してください。

正常に自動レンダリングされる CMS の HTML ページでは、GET と HEAD リクエストを HTTP 301 で標準 URL にリダイレクトします。Section は `/section/`、リソースは `/section/item`（サフィックスを設定した場合は `/section/item.html`）、デフォルトの Home は `/` です。クエリ文字列は保持されます。エラーレスポンス、その他の HTTP メソッド、独立した Controller レスポンス、アプリケーション独自のルートはこのルールの対象外です。SEO 用の canonical の上書きはルーティングを変更しません。

`$breadcrumbs` の Section URL も同じ形式を使用するため、パンくずリストのリンクにリダイレクトは不要です。

## 独自ルート

明示的なアプリケーションルートは CMS のキャッチオールより前に登録し、CMS のルートは汎用の公開フォールバックより前に読み込みます。例：

```php
$routes->connect('/lead', ['controller' => 'Leads', 'action' => 'add'])
    ->setMethods(['POST']);
```

## Admin ルート

インストーラーは初期ルートを提供します。独自に設定する場合は、デモと同じように `Cake\Routing\RouteBuilder` と `DashedRoute` を使用します。アプリケーションの Admin フォールバックより前に CakeStart コントローラーのルートを予約します。

```php
$routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $routes): void {
    $routes->connect('/{controller}', [
        'plugin' => 'CakeStart',
        'action' => 'index',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->connect('/{controller}/{action}/*', [
        'plugin' => 'CakeStart',
    ])->setPatterns([
        'controller' => 'sections|layouts|section-cells|users|dashboard|roles|permissions|tools',
    ]);

    $routes->fallbacks();
});

$routes->scope('/', function (RouteBuilder $builder): void {
    $builder->loadPlugin('CakeStart');
    $builder->fallbacks();
});
```

プラグインのログイン・ログアウトと公開ルートは登録したままにしてください。完全なルート設定はデモの `config/routes.php` を参照してください。

不明なパスや無効なリソースサフィックスは HTTP 404 を返します。保護された Admin ルートは [認証](authentication.md) を参照してください。
