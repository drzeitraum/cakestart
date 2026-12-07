# Section Cells

Cell は標準の CakePHP Cell API で実装する再利用可能なページブロックです。

## ブロックを作成する

アプリケーションに `src/View/Cell/HeroCell.php` を作成します。

```php
<?php
namespace App\View\Cell;

use Cake\View\Cell;

class HeroCell extends Cell
{
    public function display(string $title, string $text = ''): void
    {
        $this->set(compact('title', 'text'));
    }
}
```

`templates/cell/Hero/display.php` を作成します。

```php
<h2><?= h($title) ?></h2>
<p><?= h($text) ?></p>
```

Section → Cells → Add を開きます。`Hero`、アクション `display`、テンプレート `display` を選択し、タイトルとテキストを入力します。CakeStart はメソッドのシグネチャからパラメーターを取得します。

## パラメーターとテンプレート

新しいパラメーター値は名前付きの JSON として保存されます。

```json
{"title": "Welcome", "text": "Our website"}
```

管理画面が対応するパラメーター型は string、int、float、bool です。省略可能な値には PHP のデフォルト値を使用できます。パラメーターのない Cell にも対応します。パラメーター名の変更や必須パラメーターの追加には保存済み設定の更新が必要な場合があります。従来の位置指定配列は引数を並べ替える前に移行してください。

`templates/cell/Hero/` に別のテンプレートを追加すると、Cell クラスを変更せずに表示を変えられます。有効な Cell は優先順位順に、メインコンテンツの後、Layout の適用前に描画されます。リソースの詳細ページでは描画されません。

信頼できる Cell メソッドのみ公開してください。編集者はその呼び出しを設定できます。
