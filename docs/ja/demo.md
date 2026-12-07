# デモアプリケーション

[ライブデモ](https://demo.cakestart.dev/) では Section、Layout の継承、Cell、アプリケーションの Collection を確認できます。Products と News は標準 CakePHP MVC の独立した実装例です。

デモのインストールは [インストール — クイックスタート：デモサイト](installation.md) を参照してください。

## サンプルを確認する

| URL | サンプル |
| --- | --- |
| `/` | Cell を使用したホームページ |
| `/catalog/` | 階層型 Section とカテゴリー |
| `/catalog/electronics/` | 詳細 URL のサフィックスが `.html` の商品 |
| `/catalog/computers/` | 詳細 URL のサフィックスが `.php` の商品 |
| `/catalog/accessories/` | 詳細 URL のサフィックスが `.aspx` の商品 |
| `/news/` | News Collection |
| `/about/` | Layout の継承 |

サフィックスはルーティングの例であり、別のスクリプトエンジンを起動するものではありません。Products と News の編集には管理画面の Sections を開きます。デモは EC の注文手続きや決済システムではありません。

ソースコード：[cakestart-demo](https://github.com/drzeitraum/cakestart-demo)。

RC3 開発版のデモでは、公開レイアウトと Collection の一覧がナビゲーション、パンくずリスト、SEO、URL のために [Developer API](api.md) を使用します。コントローラーと Cell は通常の CakePHP の実装例です。具体的な使い方はデモのテンプレートを参照してください。
