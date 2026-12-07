# CakeStart

[English](README.md) · **日本語** · [Deutsch](README.de.md)

CakeStart は CakePHP 5.4 向けの軽量 CMS プラグインです。既存の CakePHP アプリケーションの構造を維持しながら、サイト管理と管理画面に必要な共通機能を提供します。開発者は通常の Controller、Table、Entity、View、Cell を使用し、CMS の共通処理は CakeStart が担当します。

## 主な機能

- 階層構造を持つ Sections、動的ルーティング、一覧・詳細ページを持つ Collections、設定可能な URL サフィックス。
- アプリケーションの CakePHP Cell の再利用、名前付きパラメーター、Layout の継承。
- ダッシュボード、Sections 管理、モーダル CRUD、フィルター、有効・無効の切り替え、ドラッグ＆ドロップによる並べ替え。
- 標準・共有・個別ログイン方式、データベースセッションの再検証、ログイン試行制限、RBAC。
- HTML サニタイズ、安全なリンクの検証、システム Sections の保護、非アクティブな Collection の復旧。
- メタデータ、canonical URL、インデックス設定、静的 XML サイトマップ（CLI および管理画面）。
- 初期スキーマ、シード、CLI インストーラー、新規アプリケーション向けの初期ルーティング設定（任意）。

## クイックスタート

現在の公開リリースは `1.0.0-RC1`（プレリリース）です。Composer でインストールする際はバージョンを明示してください。

### デモサイトを試す

空の MySQL データベースを用意し、新しいアプリケーションの `webroot/` を Web サーバーのドキュメントルートに設定します。

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

開発用ツールが必要な場合は `--no-dev` を省略してください。

対話式のセットアップでデータベースと管理者を設定します。デモには商品カタログとニュースのサンプルが含まれます。

### CMS をインストールする

PHP 8.2 以上と MySQL を使用する設定済みの CakePHP 5.4.5 以上（5.4 系）のアプリケーションで実行します。

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

CakeStart は DebugKit などの開発専用パッケージを必要としません。本番環境へのインストールとトラブルシューティングについては [インストール](docs/ja/installation.md) を参照してください。

独自のルートがある場合は `--routes` を省略してください。両方のインストール方法は [インストール](docs/ja/installation.md)、プラグインの開発は [開発](docs/ja/development.md) を参照してください。

## 開発者向け API

Collection は `section_id` で Section に関連付けられる、アプリケーション独自のデータです。管理画面との統合には `SectionCollectionInterface` を実装し、件数取得とカスケード削除のため `COLLECTION_TABLE` を宣言します。コアはコントローラーのライフサイクルを通じて Section コンテキストと画面を準備します。アプリケーション側のクエリは明示的に記述します。

[Collections と開発者向け API](docs/ja/collections.md) には最小構成の一覧実装、URL ヘルパー、フィルター、スコープ付き CRUD の例があります。別のデモプロジェクトには Products と News の実装例があります。

## ドキュメント

技術ドキュメントの原本は英語です。以下は日本語訳です。

- [PHP 開発者 API](docs/ja/api.md)（RC3 開発版）
- [インストール](docs/ja/installation.md) · [設定](docs/ja/configuration.md)
- [アーキテクチャ](docs/ja/architecture.md) · [データベース](docs/ja/database.md)
- [Sections](docs/ja/sections.md) · [ルーティング](docs/ja/routing.md) · [Layouts](docs/ja/layouts.md) · [Cells](docs/ja/cells.md)
- [管理画面](docs/ja/admin.md) · [Collections](docs/ja/collections.md) · [開発](docs/ja/development.md)
- [認証](docs/ja/authentication.md) · [権限](docs/ja/permissions.md) · [セキュリティ](docs/ja/security.md)
- [SEO とサイトマップ](docs/ja/seo.md) · [デモ](docs/ja/demo.md)
- [互換性と対応範囲](docs/ja/current_state.md)

## プロジェクト

- ドキュメントサイト：https://cakestart.dev/
- ライブデモ：https://demo.cakestart.dev/
- コア：https://github.com/drzeitraum/cakestart
- デモのソースコード：https://github.com/drzeitraum/cakestart-demo

## 作者について・お仕事のご相談

Vyacheslav Kotlyarov です。CakeStart の開発者です。

PHP・CakePHP のリモート開発や長期的な協業を歓迎します。既存アプリケーションのモダナイゼーション、PHP・CakePHP のバージョンアップ、ウェブサイトや CMS の移行、業務アプリケーションの開発をお手伝いできます。

**プロジェクトやチームの PHP 開発者をお探しですか？**

ぜひご連絡いただき、プロジェクトについてお聞かせください。

**Email:** [contact@cakestart.dev](mailto:contact@cakestart.dev) · [GitHub — drzeitraum](https://github.com/drzeitraum).

## ライセンス

CakeStart は商用利用も可能な [MIT ライセンス](LICENSE) で提供されます。同梱のサードパーティコンポーネントにはそれぞれの著作権表示とライセンスが適用されます。[Third-party notices](THIRD-PARTY-NOTICES.md) を参照してください。
