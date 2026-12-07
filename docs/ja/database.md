# データベース

CakeStart のテーブルには `cs_` プレフィックスが付きます。`products` などのアプリケーションテーブルは独自の名前とマイグレーションを使用します。

| テーブル | ORM エイリアス / 用途 |
| --- | --- |
| `cs_sections` | `CakeStart.Sections` — ページツリー |
| `cs_section_cells` | `CakeStart.SectionCells` — コンテンツブロック |
| `cs_layouts` | `CakeStart.Layouts` — Layout の階層 |
| `cs_users` | `CakeStart.Users` — アカウント |
| `cs_sessions` | `CakeStart.Sessions` — セッション |
| `cs_login_attempts` | ログイン試行制限のカウンター |
| `cs_roles` | `CakeStart.Roles` — ロール |
| `cs_permissions` | `CakeStart.Permissions` — 権限カタログ |
| `cs_roles_permissions` | ロールの権限 |
| `cs_users_permissions` | ユーザー個別の上書き設定 |

## リレーション

```text
Sections.parent_id → Sections.id
Sections.layout_id → Layouts.id
SectionCells.section_id → Sections.id
Layouts.parent_id → Layouts.id
Users.role_id → Roles.id
Products.section_id → Sections.id
```

Products はアプリケーションテーブルの一例です。Section のスラッグは同じ親の配下で一意です。これは ORM のルールによって保証され、データベースの一意制約ではありません。Collection テーブルは独自のバリデーションとスラッグの一意性を定義します。

## マイグレーションと削除

`bin/cake cakestart install` でコアのスキーマと初期データをインストールします。手動で作成済みの CMS テーブルに対して初期マイグレーションを適用する場合は、事前にマイグレーション履歴を整合させてください。

CakeStart はコンテンツのカスケード削除に ORM のアソシエーションとコールバックを使用します。Section を削除するには Table の `delete()` または `deleteOrFail()` を使用してください。子 Section、Cell、登録済み Collection のレコードも一緒に削除されます。原子的な削除のため、登録テーブルは同じ接続を使用する必要があります。直接 SQL と `deleteAll()` はこれらのコールバックとバリデーションルールを迂回します。

データが入ったアカウント、セッション、ログイン試行テーブルを配布しないでください。全スキーマは `config/Migrations/20261126000000_InitialCakeStartSchema.php`、アプリケーションテーブルの例はデモのマイグレーションを参照してください。

RC1 より後の開発版では、マイグレーション `20261206020000_AddSectionLocalizationFields` が NULL を許容する `locale`、`translation_parent_id` と `page_type`（既定値 `regular`）を追加します。翻訳元への外部キーは `ON DELETE SET NULL` を使用し、ツリーの親とは異なります。既存のルート Home と 404 には対応する役割が割り当てられます。
