# リリース手順（Git Flow + GitHub Actions）

`Is This Prod?` を新しいバージョン（以下 `X.Y.Z`、例: `0.3.0`）としてリリースする際の手順書です。

---

## 1. リリースブランチを作成

```bash
cd wp-content/plugins/is-this-prod
git checkout develop
git pull origin develop
git checkout -b release/vX.Y.Z
```

※ マージ済みの `feature/*` ブランチが残っていれば `git branch -d feature/...` で削除しておきます。

---

## 2. バージョン番号・ドキュメント・翻訳を更新

以下のファイルのバージョンを `X.Y.Z` に更新します。

* `is-this-prod.php` — `Version:` ヘッダー、`IS_THIS_PROD_VERSION` 定数
* `readme.txt` — `Stable tag:`、`== Changelog ==`
* `docs/SPEC.md` — 概要テーブルのバージョン
* `CHANGELOG.md` — リリース記録を追記
* `languages/is-this-prod-ja.po` — `Project-Id-Version`（新規の翻訳文字列があれば追記）

翻訳テンプレートおよびバイナリを再生成します。

```bash
wp i18n make-pot . languages/is-this-prod.pot --skip-js
msgfmt -o languages/is-this-prod-ja.mo languages/is-this-prod-ja.po
wp i18n make-php languages
```

---

## 3. 品質チェック

```bash
# WordPress Coding Standards (WPCS) チェック（0 ERROR / 0 WARNING を確認）
phpcs --standard=WordPress '--ignore=*/languages/*' --extensions=php -s .

# PHP 構文チェック
for f in *.php includes/*.php; do php -l "$f" || exit 1; done
```

※ 必要に応じて WordPress 管理画面の **Plugin Check** も実行します。

---

## 4. コミット・マージ・タグ付与・プッシュ（Git Flow）

```bash
# release ブランチにコミット
git add .
git commit -m "Prepare release vX.Y.Z"

# main へマージして注釈付きタグを付与
git checkout main
git merge --no-ff release/vX.Y.Z -m "Merge branch 'release/vX.Y.Z' into main"
git tag -a vX.Y.Z -m "Release vX.Y.Z"

# develop へもマージしてマージ済み release ブランチを削除
git checkout develop
git merge --no-ff release/vX.Y.Z -m "Merge branch 'release/vX.Y.Z' into develop"
git branch -d release/vX.Y.Z

# ブランチをプッシュしたあと、タグをプッシュ（GitHub Actions が自動起動）
git push origin main develop
git push origin vX.Y.Z
```

---

## 5. GitHub Releases での完了確認

1. [GitHub Actions](https://github.com/web83info/is-this-prod/actions) で **`Release Plugin ZIP`** が完了（緑チェック）になるのを確認します。
2. [GitHub Releases](https://github.com/web83info/is-this-prod/releases) に **`Is This Prod? vX.Y.Z`** が自動作成され、Assets に **`is-this-prod.zip`** が添付されていれば完了です。

> **注意**: WordPress 管理画面の「プラグインのアップロード」からインストール・更新する場合は、`Source code (zip)` ではなく Assets の **`is-this-prod.zip`** を使用してください。
