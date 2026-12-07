# 開発者 API

CakeStart は Section テンプレートとレイアウトで `$this->CakeStart` を通じて、小規模な型付き PHP API を提供します。HTML ではなくデータを返すため、マークアップはアプリケーション側で管理できます。追加のサービス設定や HTTP API は不要です。RC3 開発版で利用でき、公開済みの RC1 パッケージには含まれません。

## ナビゲーションとパンくずリスト

| メソッド | 戻り値 |
| --- | --- |
| `navigation(?int $parentId = null): array` | メインメニュー、または指定 Section の直下のメニュー項目。 |
| `breadcrumbs(): array` | 現在のページまでの完全なパンくず。各項目に `current` を含む。 |

Helper は Section が呼び出すアプリケーションテンプレート（例：`templates/Documentation/index.php`）と Section レイアウトで自動的に読み込まれます。手動登録は不要です。

```php
<?php foreach ($this->CakeStart->navigation() as $item): ?>
    <a href="<?= h($item['url']) ?>"<?= $item['current'] ? ' aria-current="page"' : '' ?>>
        <?= h($item['name']) ?>
    </a>
<?php endforeach; ?>
```

各項目には `id`、`name`、`url`、`section`（Section エンティティ）、`active`（現在の Section または Home を除くパンくずの祖先）、`current`（現在の Section。Collection 詳細ページも含む）が含まれます。現在の言語で到達可能かつ有効なメニュー項目のみを返します。`navigation(12)` のように親 ID を指定すると、その直下の項目を取得できます。メインメニューは言語ルートを基準とし、Home はメニューフラグが有効な場合に含まれます。

### パンくずリスト

```php
<?php foreach ($this->CakeStart->breadcrumbs() as $crumb): ?>
    <?php if ($crumb['current']): ?>
        <span aria-current="page"><?= h($crumb['title']) ?></span>
    <?php else: ?>
        <a href="<?= h($crumb['url']) ?>"><?= h($crumb['title']) ?></a>
    <?php endif; ?>
<?php endforeach; ?>
```

各項目には `id`（リソースの場合は null）、`title`、`url`、真偽値の `current` が含まれます。最後の項目だけが `current = true` です。リソースではコントローラーが `pageBreadcrumb` を設定でき、未設定の場合は明示的な `pageMeta.title` またはルートの最後の引数を使用します。Section URL の末尾のスラッシュとリソース URL の設定済みサフィックスが保持されます。 多言語サイトでは、先頭のパンくずに gettext ドメイン `cake_start` の `Home` の翻訳を使用します。単一言語サイトでは、設定されたホーム Section の名前を維持します。

## Section と URL

| メソッド | 戻り値 |
| --- | --- |
| `section(): ?Section` | 現在の Section エンティティ。 |
| `homeUrl(): ?string` | 現在の言語のホーム URL。 |
| `sectionUrl(int $id): ?string` | 現在の言語で公開されている Section の URL。メニュー外のページも対象。 |

`section()` はリソース詳細ページでも所属する Section を返します。`sectionUrl()` はメニュー外を含む到達可能な Section の URL を返します。

```php
$section = $this->CakeStart->section();
$home = $this->CakeStart->homeUrl();
$url = $section ? $this->CakeStart->sectionUrl((int)$section->id) : null;
```

## 言語とローカライズ

| メソッド | 戻り値 |
| --- | --- |
| `locale(): ?string` | 有効な言語コード。 |
| `languages(): array` | 公開済み言語へのリンク。言語コードをキーとし、label、url、current を含む。 |

言語リンクは言語コードをキーとし、`label`、`url`、`current` を含みます。公開済みの対応ページがない場合は、その言語のホームへリンクします。単一言語のサイトでは空配列を返します。

```php
<?php
$locale = $this->CakeStart->locale();
$links = $this->CakeStart->languages();
?>
<?php foreach ($links as $language => $link): ?>
    <a lang="<?= h($language) ?>" href="<?= h($link['url']) ?>"<?= $link['current'] ? ' aria-current="true"' : '' ?>>
        <?= h($link['label']) ?>
    </a>
<?php endforeach; ?>
```

## SEO メタデータ

| メソッド | 戻り値 |
| --- | --- |
| `meta(): array` | 解決済みの title、description、keywords、canonical、および該当する hreflang。 |

コントローラーは描画前に `pageMeta` を設定できます。Helper は Section レイアウトと同じメタデータを解決し、canonical URL と有効な hreflang を含めます。存在しない値は null の場合があります。エラーページには canonical、noindex ページには hreflang を出力しません。

```php
$meta = $this->CakeStart->meta();
$title = $meta['title'] ?? '';
$description = $meta['description'] ?? '';
$canonical = $meta['canonical'] ?? null;
$alternates = $meta['hreflang'] ?? [];
```

## Cells

| メソッド | 戻り値 |
| --- | --- |
| `cells(): array` | 現在のページで有効な Cell の設定エンティティ。描画済み HTML ではない。 |

有効な Cell の設定エンティティを返します。HTML は描画しません。空配列はこのページに Cell が提供されていないことを示します。

```php
$cells = $this->CakeStart->cells();
foreach ($cells as $cell) {
    debug($cell);
}
```

## Collection レコード

| メソッド | 戻り値 |
| --- | --- |
| `itemUrl(EntityInterface $item, bool $full = false): ?string` | 既存の Collection Helper を利用したレコード URL。true で絶対 URL。 |

コントローラーから取得した既存の Collection エンティティを渡します。利用できないレコードは null を返し、`true` を指定すると絶対 URL を返します。

```php
$url = $this->CakeStart->itemUrl($article);
$absoluteUrl = $this->CakeStart->itemUrl($article, true);
```

## 使用方法と制限

URL にはアプリケーションのベースパスが含まれます。HTML 出力は `h()` でエスケープし、パスや末尾のスラッシュを手動で組み立てないでください。存在しない、または到達できない Section に対して `sectionUrl()` は null を返します。`languages()` はアプリケーション独自の表示フィルター適用前のリンクを返します。多言語化が有効な場合は解決済みのデータを利用し、ナビゲーションの追加クエリは発生しません。単一言語のサイトでは必要に応じて到達可能なツリーを Helper ごとに一度読み込みます。

10 個のメソッドは Section が呼び出すアプリケーションテンプレートと Section レイアウトの両方で利用できます。描画前にコントローラーが設定したメタデータと翻訳が反映されます。ミドルウェアなどが後からレスポンスを変更すると、最終レイアウトのデータに影響することがあります。コントローラーや Cell 向けの API はまだありません。従来のレイアウト変数と CollectionHelper も利用できます。描画済みのコンテンツには既存の `$content` を使用します。

## IDE の補完

テンプレートに次の型アノテーションを追加するか、AppView クラスに `@property \CakeStart\View\Helper\CakeStartHelper $CakeStart` を追加してください。

```php
/** @var \CakeStart\View\Helper\CakeStartHelper $cms */
$cms = $this->CakeStart;
$section = $cms->section();
```
