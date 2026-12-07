# インストール

## 必要な環境

- PHP 8.2 以上（`intl`、`mbstring`、`pdo_mysql` 拡張）、Composer、MySQL。
- CakePHP 5.4.5 以上の 5.4 系（デモでは自動でインストールされます）。
- アプリケーションの `webroot/` をドキュメントルートとする Web サーバー。

検証済み環境は [互換性](current_state.md) を参照してください。

現在の公開リリースは `1.0.0-RC1`（プレリリース）です。Composer は既定で安定版を選択するため、以下の例ではバージョンを明示しています。

## クイックスタート：デモサイト

専用の空の MySQL データベースを作成してから、次のコマンドを実行します。

```sh
composer create-project drzeitraum/cakestart-demo my-demo 1.0.0-RC1 --no-dev
```

現在の空のディレクトリにインストールする場合は `my-demo` の代わりに `.` を指定します。`--no-dev` は DebugKit、Bake、PHPUnit、CodeSniffer などの開発依存関係を除外します。これらが必要な場合は省略してください。

初期化を確認し、データベース接続情報とサイト URL を入力します。管理者ユーザー名を選択し、生成されたパスワードとログイン URL を保存してください。インストーラーは CakeStart と商品カタログ、ニュースのサンプルをセットアップします。Web サーバーは新しいアプリケーションの `webroot/` を配信するように設定してください。

インストーラーはデータベースの作成や Web サーバーの設定は行いません。対話式のセットアップには `pdo_mysql` と `proc_open` を利用可能な CLI PHP が必要です。

対話式セットアップを省略する場合は `config/app_local.php` に `Datasources.default`、`App.fullBaseUrl`、固有の `Security.salt` を設定します。公開サイトではアプリケーションと CakeStart のデバッグ設定を無効にしてください。アプリケーションのルートディレクトリで実行します。

```sh
composer demo-install
```

同等のコマンドは `bin/cake demo install` です。`--resume` は同じデモデータベースで失敗したインストールを調査した後にのみ使用してください。部分的に適用されたマイグレーションは手動での復旧が必要な場合があります。既存サイトのデータベースでデモを初期化しないでください。通常の `composer install` と `composer update` はデータベースを初期化しません。

サンプルページとソースコードは [デモ](demo.md) を参照してください。

## CMS のみをインストールする

CakePHP アプリケーションがまだない場合は作成します。

```sh
composer create-project cakephp/app my-site "5.4.*"
cd my-site
```

データベースを作成し、通常の CakePHP の設定方法で `config/app_local.php` に `Datasources.default`、`App.fullBaseUrl`、`Security.salt` を設定します。

```sh
composer require drzeitraum/cakestart:1.0.0-RC1
```

本番環境では実行時依存関係のみをインストールします。

```sh
composer install --no-dev
```

CakeStart は DebugKit、Bake、PHPUnit などの開発専用パッケージを必要としません。標準の CakePHP スケルトンから作成したアプリケーションでは、`config/plugins.php` が未インストールの開発用プラグインを必須にしていないことを確認します。例えば DebugKit をインストールしていない場合は登録を削除するか、オプションにします。

```php
'DebugKit' => ['onlyDebug' => true, 'optional' => true],
```

CakePHP が `Plugin DebugKit could not be found` を報告する場合は、この登録を確認し、アプリケーションのデバッグモードが無効であることを確認してください。これはホストアプリケーションの設定の問題であり、CakeStart の依存関係ではありません。

続いて CakeStart を登録し、インストールします。

```sh
bin/cake plugin load CakeStart
bin/cake cakestart install --routes
```

インストーラーは CMS スキーマ、Home と 404 Section、Default Layout、ロール、権限、最初の管理者を作成します。既存の有効な管理者は保持されます。

独自ルートがある場合は `--routes` を省略し、[ルーティング](routing.md) に従ってください。プラグインの登録はまだ読み込まれていない場合のみ行います。`--routes` オプションは元のルートを `config/routes.cakestart-backup.php` にバックアップし、競合するバックアップがある場合は処理を拒否します。手動で作成済みの CMS スキーマにインストールする前に、マイグレーション履歴を整合させてください。

## 初回ログイン

インストーラーが表示したログイン URL を開き、ログインします。**Users → 自分のアカウント → Edit** で生成されたパスワードを変更し、個別ログイン URL は秘密にしてください。

公開前に PHP が `tmp/`、`logs/`、サイトマップ出力ディレクトリへ書き込めることを確認し、HTTPS を使用します。CakePHP のデバッグ（`config/app_local.php` の `debug` = `false`）と CakeStart のデバッグ（`config/cakestart.php` の `Debug.enabled` = `false`、`Debug.userId` = `null`）の両方を無効にします。[セキュリティ](security.md) を参照してください。

## CakeStart を更新する

アプリケーションとデータベースをバックアップします。リリースノートを確認した後、依存関係を更新し、必要なプラグインマイグレーションを確認して適用します。

`1.0.0-RC1` に固定している場合、`composer update` だけでは新しいバージョンを選択できません。安定版 1.0 の公開後にバージョン制約を明示的に変更します。

```sh
composer require "drzeitraum/cakestart:^1.0" --with-dependencies
```

候補版をテストする場合は、その正確なバージョンを指定します。インストール済みバージョンを確認し、プラグインのマイグレーションを実行した後、スキーマと実行時キャッシュをクリアします。

```sh
composer show drzeitraum/cakestart
bin/cake migrations status -p CakeStart
bin/cake migrations migrate -p CakeStart
bin/cake cache clear_all
```

ローカライズのマイグレーション `20261206020000` が MySQL の DDL コミット後に中断した場合、データベースを確認して再実行します。3 つのカラム、インデックス、外部キーが一致する場合のみデータ更新を再開します。不整合のある部分スキーマは修復またはバックアップからの復元が必要です。確認せずにマイグレーションを完了済みとして記録しないでください。

既存サイトでデモの初期化を実行しないでください。プラグイン自体を編集する場合は [開発](development.md) を参照してください。

サブディレクトリへのインストールについては [SEO と Sitemap](seo.md) を参照してください。インストーラーの実行前に `App.fullBaseUrl` にオリジン、`App.base` に公開ベースパスを設定します。
