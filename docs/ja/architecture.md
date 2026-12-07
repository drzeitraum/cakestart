# アーキテクチャ

CakeStart は通常の CakePHP アプリケーションに CMS 機能を追加します。1 つのアプリケーションで 1 つのサイトを管理します。

| プラグイン | アプリケーション |
| --- | --- |
| Section と Layout のメタデータ | フロントエンドのテンプレートとデザイン |
| Section Cell の設定 | Cell クラスとテンプレート |
| 管理画面の基盤、ログイン、RBAC | 業務用 Controller、Table、Entity |
| CMS ルーティング、SEO、サイトマップ | 業務ロジックと独自ルート |

## ページが生成される仕組み

```text
URL → Section → content or application controller
              → Section Cells → Layout chain → response
```

例えば `/about/` は編集可能な HTML を表示し、`/catalog/` は Products コントローラーを呼び出すことができます。どちらも同じ Section ツリーを使用し、Layout を共有できます。

- [Sections](sections.md) はサイト構造と URL セグメントを定義します。
- [Layouts](layouts.md) はアプリケーションが管理するエレメントでページを包みます。
- [Cells](cells.md) は CakePHP Cell で実装された再利用可能なブロックを追加します。
- [Collections](collections.md) はアプリケーションのレコードを Section とその管理画面に関連付けます。

アプリケーションでは標準の CakePHP MVC と ORM を利用してください。CakeStart はそれらを汎用コンテンツタイプエンジンで置き換えるものではありません。
