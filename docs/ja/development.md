# CakeStart の開発

通常のサイトでは [インストール](installation.md) に従って Composer でプラグインをインストールします。以下はアプリケーション内でプラグイン自体を編集する開発者向けの手順です。

## 編集可能なチェックアウト

アプリケーションのルートディレクトリで実行します。

```sh
git clone https://github.com/drzeitraum/cakestart.git plugins/CakeStart
composer config repositories.cakestart '{"type":"path","url":"plugins/CakeStart","options":{"symlink":true}}'
composer require "drzeitraum/cakestart:@dev"
```

この例では POSIX シェルのクォートを使用しています。Composer は `vendor/drzeitraum/cakestart` をチェックアウトにリンクします。使用する環境でリンクを確認してください。インストールされた vendor ファイルではなく `plugins/CakeStart` を編集します。Composer がリンクの代わりにコピーを作成した場合、変更は自動で反映されません。

必要な場合にのみプラグインを登録し、CMS をインストールします。既存の独自ルートを上書きしたり、データのあるデータベースを再初期化したりしないでください。

アプリケーションごとに独立したチェックアウトを使用し、アプリケーション側の Git リポジトリから入れ子のプラグインを除外します。ソースコードの変更はリンクを介して反映されます。依存関係やオートロードの変更には Composer の更新、スキーマの変更にはマイグレーションが必要な場合があります。

## スモークテストを実行する

アプリケーションのルートディレクトリから POSIX シェルで実行します。

```sh
for f in plugins/CakeStart/tests/smoke/*.php; do php "$f" || exit 1; done
```

通常の Composer インストールでは `vendor/drzeitraum/cakestart/tests/smoke/` を使用します。JavaScript のスモークテストは同じディレクトリの `.mjs` ファイルを Node.js で実行します。実際のデータベースと HTTP スタックを使ったアプリケーションのテストも行ってください。
