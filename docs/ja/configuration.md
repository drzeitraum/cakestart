# 設定

アプリケーションの `config/cakestart.php` で CakeStart の設定を上書きします。プラグインは既定値にこのファイルの内容をマージします。結果は `Configure::read('CakeStart')` で取得できます。

## 設定例

```php
<?php
return [
    'Auth' => [
        'loginMode' => 'personal',
        'throttle' => ['enabled' => true, 'maxAttempts' => 10, 'windowSeconds' => 900],
    ],
    'Debug' => ['enabled' => false, 'userId' => null],
    'Sitemap' => ['changefreq' => 'monthly', 'priority' => '0.5'],
];
```

| キー | 用途 |
| --- | --- |
| `Session` | CakePHP セッションの設定。既定ではデータベースセッション |
| `Auth` | ログイン方式と試行制限 |
| `Debug` | 全体または特定の管理者のデバッグ設定 |
| `Dashboard` | 通知とウィジェットの設定 |
| `Localization` | オプションの言語メタデータ（開発版） |
| `Sitemap` | 既定の更新頻度、優先度、リソースプロバイダー |
| `VisitorFlags` | オプションの署名付き訪問者フラグ |

`Debug.enabled = true` は全体のデバッグを有効にします。false の場合、`Debug.userId` で該当する認証済み管理者だけにデバッグを有効化できます。本番環境では false/null に設定します。プラグイン独自のデバッグ設定が適用されるため、`DEBUG=false` だけでは不十分です。

## ダッシュボードの通知とウィジェット

```php
'Dashboard' => [
    'notice' => 'Scheduled maintenance at 22:00 UTC.',
    'widgets' => [
        'statistics' => ['enabled' => false],
        'my_summary' => ['enabled' => true, 'cell' => 'MySummary', 'params' => []],
    ],
],
```

`Dashboard.notice`（既定値は `null`）を設定すると、ウィジェットの上にエスケープされたプレーンテキストの通知を表示できます。RC1 より後の開発版で利用可能です。

組み込みウィジェットは `statistics`、`system`、`links` です。独自の Cell は管理者のみ利用できます。

## 訪問者フラグ

アプリケーション連携用のオプションのトークンベースフラグです（既定では無効）。

```php
'VisitorFlags' => [
    'enabled' => true,
    'queryParam' => 'token',
    'signingKey' => env('CAKESTART_VISITOR_FLAGS_KEY', ''),
    'rules' => [
        'preview' => [
            'token' => env('PREVIEW_TOKEN', ''),
            'cookie' => 'preview',
            'value' => '1',
            'days' => 30,
            'header' => 'X-Preview-Token',
        ],
    ],
],
```

独立したランダムな秘密値を使用してください。署名キーは32文字以上必要です。環境変数で指定するか、CakePHP の標準 dotenv 読み込みを有効にします。一致する URL トークンは署名付き Cookie を設定し、トークンを除いた URL にリダイレクトします。オプションのヘッダーは Cookie を設定せずトークンを検証します。

```php
$this->VisitorFlags->has('preview');
$this->VisitorFlags->hasHeader('preview');
```

フラグはユーザー認証や認可の代わりにはなりません。[セキュリティ](security.md) を参照してください。信頼できるアプリケーションは `CakeStart.HtmlSanitizer.config` を介して Symfony の `HtmlSanitizerConfig` を指定することもできます。

## 言語メタデータ

```php
'Localization' => [
    'enabled' => false,
    'defaultLocale' => 'en',
    'locales' => ['en' => 'English', 'de' => 'Deutsch'],
],
```

既定では無効です。有効にすると Sections の言語項目が表示され、公開サイトの言語解決、言語別の Home/404 とナビゲーションデータが有効になります。アプリケーションのレイアウトとコンテンツも選択言語に対応する必要があります。[Sections](sections.md) を参照してください。

## Sections のキャッシュ

公開ルーティング、ナビゲーション、言語リンクは、リクエスト内で同じ順序付き Sections スナップショットを再利用します。リクエスト間の共有キャッシュは既定で有効です。アプリケーションの `config/cakestart.php` が返す設定配列で上書きできます。

```php
'SectionCache' => [
    'enabled' => true,
    'ttl' => 86400,
],
```

TTL (Time To Live) はキャッシュエントリーの最大有効期間（秒単位、既定は24時間）です。通常の更新処理ではなく、補助的な仕組みです。保存、削除、`updateAll()`、`deleteAll()` は最外側のトランザクションのコミット後にキャッシュを無効化します。次の公開リクエストでデータベースから再構築します。スケジューラーは不要です。

### 開発とデータベースの直接更新

直接 SQL や Query Builder で更新すると Table のコールバックを経由しません。コミット後にキャッシュを消去してください。

```bash
bin/cake cache clear cake_start_sections
```

または、同じ Sections テーブルと接続を使用し、更新成功後に `$sections->invalidatePublicSnapshot()` を呼び出します（トランザクション中ならコミットを待ちます）。直接更新が多い開発環境では `enabled` を `false` にするか、`ttl` を `120` などの短い正の整数に設定します。TTL をゼロにしてもキャッシュは消去されません。デプロイ、DB 復元、キャッシュ設定変更後は `bin/cake cache clear_all` を実行します。

`cake_start_sections` プールは既定で `tmp/cache/` の CakePHP FileEngine を使用します。プラグイン初期化前にアプリケーションでプールを設定した場合、その設定（`duration` を含む）が優先されます。Web と CLI のワーカーで同じストレージを利用し、インストール環境・DB ごとに名前空間を分けます。リクエストやユーザーによって変わる Section クエリでは共有キャッシュを無効にしてください。トランザクション中や読み取り・書き込みドライバーが別の場合は使用しません。管理画面の一覧、検証、Sitemap、コレクション、HTTP レスポンス、セッション、RBAC は対象外です。キャッシュの警告ログを確認し、大きなテーブルでは効果を測定してください。
