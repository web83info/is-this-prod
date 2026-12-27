# 更新履歴（指示・対応ログ）

このファイルは、`Is This Prod?`（`is-this-prod`）の開発におけるユーザー指示と対応内容を時系列で記録し、更新履歴を管理するためのログです。

---

## 2026-12-01

### 1. プラグイン名の考案・決定
* **指示**: WordPressの稼働環境（開発・検証・本番）をログイン画面とWP管理バーに表示するプラグインの名前を考案。さらにユニーク系を深掘り。
* **対応**: 切り口別にネーミング案を提案し、ユニーク系の候補から **`Is This Prod?`（スラッグ: `is-this-prod`）** を選定。

### 2. WordPress.org 公式ディレクトリの重複確認
* **指示**: `is-this-prod` が WordPress 公式プラグインと重複しないか確認。
* **対応**: WordPress.org Plugins API・公式 SVN リポジトリ（`plugins.svn.wordpress.org/is-this-prod/`）・Web検索を確認し、未登録（空き状態）であることを確認。

### 3. プラグイン雛形の作成（クラス化）
* **指示**: クラス構成でプラグインの雛形を作成。
* **対応**: 名前空間 `IsThisProd` を用いたクラス構成でプラグイン雛形を作成（PHP 7.4 構文チェック済み）。
  * 作成ファイル:
    * `is-this-prod.php`
    * `includes/class-plugin.php`（`IsThisProd\Plugin`）
    * `includes/class-environment.php`（`IsThisProd\Environment`）
    * `includes/class-admin-bar.php`（`IsThisProd\Admin_Bar`）
    * `includes/class-login-screen.php`（`IsThisProd\Login_Screen`）
    * `assets/css/admin-bar.css` / `assets/css/login.css`
    * `readme.txt`

### 4. 日本語仕様書の作成
* **指示**: プラグインの仕様を日本語でもファイルにまとめる。
* **対応**: 機能仕様・クラス構成・フィルターフック一覧・使い方をまとめた `SPEC.md` を作成。
  * 作成ファイル: `SPEC.md`

### 5. 管理画面の設定ページ追加（表示テキスト変更機能）
* **指示**: 管理画面「設定」のサブメニューとして設定画面を作成し、ログイン画面や管理バーに表示されるテキストを変更できるようにする。
* **対応**: `IsThisProd\Settings` クラスを新設し、WordPress Settings API で環境ごとの表示テキストを `is_this_prod_settings` オプションに保存・反映する機能を実装。プラグイン一覧への「Settings」リンクも追加。
  * 作成ファイル: `includes/class-settings.php`
  * 更新ファイル: `is-this-prod.php`, `includes/class-plugin.php`, `includes/class-environment.php`, `SPEC.md`

### 6. 管理バー／ログイン画面テキストの独立編集＆背景色・文字色設定の追加
* **指示**: ログイン画面と管理バーで独立してテキストを編集可能にする。背景色・文字色を変更可能にし、色の設定はログイン画面と管理バーで共通にする。
* **対応**:
  * 環境（`local` / `development` / `staging` / `production`）ごとに、管理バー用テキスト・ログイン画面用テキスト・背景色・文字色の4項目を設定可能に拡張。
  * 色選択に WordPress 標準 `wp-color-picker` を導入（`assets/js/settings.js`）。
  * 管理バー・ログイン画面の両方で `wp_add_inline_style()` により共通の背景色・文字色を反映するよう変更し、CSSのハードコード色ルールおよび `text-transform: uppercase;` を削除。
  * 作成ファイル: `assets/js/settings.js`
  * 更新ファイル: `includes/class-settings.php`, `includes/class-environment.php`, `includes/class-admin-bar.php`, `includes/class-login-screen.php`, `assets/css/admin-bar.css`, `assets/css/login.css`, `SPEC.md`

### 7. 更新履歴ログ管理の開始
* **指示**: これまでと今後の指示・対応をファイルに記録し、更新履歴管理に使う。
* **対応**: 本ファイル（`CHANGELOG.md`）を作成。以降の変更時も随時追記する。
  * 作成ファイル: `CHANGELOG.md`

### 8. 環境ごとの表示 ON/OFF 選択機能の追加
* **指示**: 環境ごとにログイン画面のメッセージや管理バーのバッジを表示するかどうか選択できるようにする（例: 本番環境ではバッジを表示しないなど）。
* **対応**:
  * 各環境（`local` / `development` / `staging` / `production`）の設定項目に `show_admin_bar`（管理バーに表示）と `show_login`（ログイン画面に表示）のチェックボックスを追加（デフォルトはいずれも ON）。
  * `Admin_Bar::should_display()` および `Login_Screen::should_display()` が各環境の表示設定を参照するように更新（既存のフィルターフックによる上書きも維持）。
  * 更新ファイル: `includes/class-environment.php`, `includes/class-settings.php`, `includes/class-admin-bar.php`, `includes/class-login-screen.php`, `SPEC.md`, `CHANGELOG.md`

### 9. オプションページのタブ切り替えUI化
* **指示**: オプションページが縦に長くなったため、見やすくする方法を提案してほしい → 提案のうち「案1: タブ切り替え式（JS切り替え・一括保存）」を選択。
* **対応**:
  * WordPress 標準 `.nav-tab-wrapper` を用いた環境別タブ切り替えUIを実装（1フォームで全環境を一括保存可能）。
  * 初期表示時は現在検出されている環境のタブを自動でアクティブにし、`Current` バッジを付与。
  * 各タブに背景色のカラードットを表示し、カラーピッカーでの色変更時にリアルタイム連動するように実装。
  * 保存後のリロード時も `sessionStorage` で直前に開いていたタブを復元。
  * 作成ファイル: `assets/css/settings.css`
  * 更新ファイル: `includes/class-settings.php`, `assets/js/settings.js`, `SPEC.md`, `CHANGELOG.md`

### 10. 管理バーバッジのホバー開発情報ドロップダウン追加
* **指示**: 管理バーのバッジにマウスホバーするとサイト開発に関連した情報が表示されるようにしたい → おすすめセットで実装。
* **対応**:
  * 管理者権限（`manage_options`）を持つユーザーが管理バーのバッジにホバーした際、開発者向け情報（`WP_ENVIRONMENT_TYPE`・検索エンジン設定・`WP_DEBUG` 状態・WordPress/PHPバージョン・有効テーマ）とクイックリンク（Plugin Settings / Site Health）をドロップダウン表示する機能を追加。
  * 本番環境での `WP_DEBUG` 有効化や、本番／非本番での検索エンジン設定の不整合を警告色でハイライト表示。
  * 拡張用フィルター `is_this_prod_show_dev_info` / `is_this_prod_dev_info_items` を追加。
  * 更新ファイル: `includes/class-admin-bar.php`, `assets/css/admin-bar.css`, `SPEC.md`, `CHANGELOG.md`

### 11. デバッグ用の強制環境表示機能の追加
* **指示**: デバッグ用に、強制的に特定の環境用のバッジを表示させる機能が欲しい。
* **対応**:
  * オプション画面下部の「Debug」セクションに **Force Environment**（`debug_force_environment`）セレクトボックスを追加し、`Auto-detect (Default)` / `Local` / `Development` / `Staging` / `Production` を選択可能に実装。
  * 強制上書き中は管理バーのバッジ・ホバー情報・ログイン画面のバナーすべてに指定環境の設定が適用される。
  * 戻し忘れ防止のため、強制上書き有効時は設定画面上部に警告バナーを表示し、タブには `Forced` バッジ、管理バーのホバー情報では `Environment: {env} (Forced)` を警告色で表示。
  * 更新ファイル: `includes/class-environment.php`, `includes/class-settings.php`, `includes/class-admin-bar.php`, `assets/css/settings.css`, `SPEC.md`, `CHANGELOG.md`

### 12. 管理バー表示対象のユーザー権限（ロール）設定の追加
* **指示**: 表示対象のユーザー権限（ロール）を設定画面から選択可能にする（管理者のみ／編集者以上／すべてのログインユーザー等）。デフォルトは管理者のみ。
* **対応**:
  * オプション画面に「General」セクションを追加し、**Admin Bar Visibility**（`admin_bar_visibility`）セレクトボックスを実装（デフォルト: `administrator`）。
  * 選択肢: 管理者のみ（`manage_options`）、編集者以上（`edit_others_posts`）、投稿者以上（`publish_posts`）、すべてのログインユーザー。
  * `Admin_Bar::current_user_can_view()` を追加して権限判定を適用（ホバー時の技術情報ドロップダウンはセキュリティ上、引き続き管理者のみに制限）。
  * 更新ファイル: `includes/class-settings.php`, `includes/class-admin-bar.php`, `assets/css/settings.css`, `SPEC.md`, `CHANGELOG.md`

### 13. 設定画面でのリアルタイムプレビュー機能の追加
* **指示**: 設定画面でのリアルタイムプレビューを実装。
* **対応**:
  * 各環境タブの上部に、管理バーバッジ（ダークバー風）とログイン画面バナー（ログイン画面風）のミニプレビューを2カラムで配置。
  * テキスト入力（空欄時はデフォルトラベルへフォールバック）・表示 ON/OFF チェックボックス（OFF時は `Hidden` 表示）・背景色／文字色（カラーピッカー変更およびクリア／デフォルト戻し）をすべてリアルタイムにプレビューへ反映。
  * 更新ファイル: `includes/class-settings.php`, `assets/css/settings.css`, `assets/js/settings.js`, `SPEC.md`, `CHANGELOG.md`

### 14. 日本語対応（多言語化・翻訳ファイル同梱）
* **指示**: 日本語対応。
* **対応**:
  * `IsThisProd\Plugin::load_textdomain()` を `init` フックで登録し、プラグイン同梱の翻訳ファイルを読み込むように実装（WordPress 6.7+ の翻訳読み込みタイミングにも準拠）。
  * WP-CLI (`wp i18n make-pot` / `make-php`) と `msgfmt` を使用して、翻訳テンプレートおよび日本語翻訳ファイルを生成・同梱。
  * 作成ファイル: `languages/is-this-prod.pot`, `languages/is-this-prod-ja.po`, `languages/is-this-prod-ja.mo`, `languages/is-this-prod-ja.l10n.php`
  * 更新ファイル: `includes/class-plugin.php`, `SPEC.md`, `CHANGELOG.md`

### 15. アンインストール処理（設定削除の選択機能）の追加
* **指示**: アンインストール処理を追加。アンインストール時にプラグインの設定を削除するかどうか選択できるようにする。
* **対応**:
  * 設定画面の「General（一般設定）」セクションに **Uninstall**（`delete_data_on_uninstall`）チェックボックスを追加（デフォルト: OFF）。
  * プラグイン直下に `uninstall.php` を作成し、チェックが入っている場合のみ `is_this_prod_settings` オプションを削除するよう実装（マルチサイト環境にも対応）。
  * 追加文字列に合わせて翻訳ファイル（`.pot` / `.po` / `.mo` / `.l10n.php`）を再生成。
  * 作成ファイル: `uninstall.php`
  * 更新ファイル: `includes/class-settings.php`, `languages/*`, `SPEC.md`, `CHANGELOG.md`

### 16. 各環境のベース URL 登録（エンコード保存）＆環境間クイックジャンプ機能の追加
* **指示**: 各環境のベース URL を環境ごとに1つ登録できるようにする。デプロイ時の URL 書き換えの巻き添えを食わないようエンコードして保存し、環境間の移動ができるようにする。
* **対応**:
  * 各環境タブに **Base URL** 入力欄を追加し、DB には `bin2hex()` で16進エンコードした `base_url_encoded` として保存（平文ドメインを含まないため `search-replace` 等の置換に巻き込まれず、`base64` 難読化警告も回避）。
  * 復号時は `hex2bin()` ＋ `esc_url_raw(..., ['http', 'https'])` で安全に検証。
  * 管理バーのホバーメニューに、現在の環境以外で URL が登録されている環境への「`{環境}` で開く」リンク（カラードット付き・新タブ）を追加し、現在のパス・クエリ文字列を維持したまま環境間を移動可能に実装（サブディレクトリ構成にも対応）。
  * 追加文字列に合わせて翻訳ファイル（`.pot` / `.po` / `.mo` / `.l10n.php`）を再生成。
  * 更新ファイル: `includes/class-environment.php`, `includes/class-settings.php`, `includes/class-admin-bar.php`, `assets/css/admin-bar.css`, `languages/*`, `SPEC.md`, `CHANGELOG.md`

---

## 2026-12-02

### 17. Plugin Check 指摘事項の修正
* **指示**: Plugin Check で検出された ERROR / WARNING（5件）を修正。
* **対応**:
  * `SPEC.md` (`unexpected_markdown_file`): プラグインルートから `docs/SPEC.md` へ移動。
  * `includes/class-plugin.php` (`load_plugin_textdomainFound`): WordPress 4.6 以降は自動読み込みされるため `load_plugin_textdomain()` の手動呼び出しを削除。
  * `readme.txt` (`outdated_tested_upto_header` / `readme_restricted_contributors`): `Tested up to` を `7.1` に更新し、`Contributors` を `web83info` に変更（あわせて `is-this-prod.php` の `Author` も `web83info` に統一）。
  * `uninstall.php` (`NonPrefixedVariableFound`): マルチサイト処理全体を `is_this_prod_uninstall()` 関数内に閉じ込め、グローバル変数（`$site_ids`, `$site_id`）を排除。
  * 移動ファイル: `SPEC.md` → `docs/SPEC.md`
  * 更新ファイル: `includes/class-plugin.php`, `readme.txt`, `is-this-prod.php`, `uninstall.php`, `docs/SPEC.md`, `CHANGELOG.md`

### 18. WordPress Coding Standards (WPCS) チェック＆完全準拠修正
* **指示**: WordPress のコーディング規約に違反していないかチェックし、指摘箇所を修正。
* **対応**:
  * `phpcs --standard=WordPress` を実行し、`includes/class-settings.php` で検出された 1 ERROR / 5 WARNINGS（代入演算子揃え、予約語 `$default` 引数名、`@param` スペース揃え）をすべて修正し、全 PHP ファイルで 0 ERROR / 0 WARNING を確認。
  * 更新ファイル: `includes/class-settings.php`, `CHANGELOG.md`

### 19. GitHub リポジトリ管理の初期セットアップ
* **指示**: このプラグインを GitHub（`https://github.com/web83info/is-this-prod`）で管理する。
* **対応**:
  * `.gitignore` および GitHub 用 `README.md` を作成し、`is-this-prod.php` の `Plugin URI` を GitHub リポジトリ URL に更新。
  * `git init -b main`、リモート `origin`（`https://github.com/web83info/is-this-prod.git`）の登録、および初回コミットを実施。
  * 作成ファイル: `.gitignore`, `README.md`
  * 更新ファイル: `is-this-prod.php`, `CHANGELOG.md`

### 20. 翻訳ファイル内の著者名・Plugin URI 更新
* **指示**: プッシュ前チェックで見つかった翻訳ファイル内の古い著者名（`Your Name`）と古い Plugin URI を修正。
* **対応**: `languages/is-this-prod-ja.po` を `web83info` および GitHub URL に更新し、`.pot` / `.mo` / `.l10n.php` を再生成してローカルコミット。
  * 更新ファイル: `languages/*`, `CHANGELOG.md`

### 21. 設定のインポート / エクスポート機能の追加（`feature/import-export-settings`）
* **指示**: 設定を別環境へ移すためのファイル保存・コピペ両対応のインポート／エクスポート機能を `feature/` ブランチで開発。
* **対応**:
  * `feature/import-export-settings` ブランチを作成し、`IsThisProd\Import_Export` クラスを新設。
  * JSON ファイルのダウンロード、クリップボードへのワンクリックコピー、`.json` ファイルアップロード、JSON テキスト貼り付けによるインポートを実装。
  * 安全のため `debug_force_environment` はエクスポート対象外とし、`base_url` は JSON 内では平文出力・インポート時に自動で16進エンコード保存する仕様を実装。
  * 権限・Nonce・サイズ上限（100 KB）・スキーマ・`Settings::sanitize_settings()` による検証と、一時通知バナー（transient）および確認ダイアログを実装。
  * 翻訳ファイル（`.pot` / `.po` / `.mo` / `.l10n.php`）およびドキュメントを更新。
  * 作成ファイル: `includes/class-import-export.php`
  * 更新ファイル: `is-this-prod.php`, `includes/class-plugin.php`, `includes/class-settings.php`, `assets/css/settings.css`, `assets/js/settings.js`, `languages/*`, `docs/SPEC.md`, `CHANGELOG.md`

### 22. v0.2.0 リリース＆GitHub Actions 自動 ZIP リリース導入（`release/v0.2.0`）
* **指示**: マージ済みローカルブランチ `feature/import-export-settings` を削除し、GitHub Release でインストール用 ZIP をダウンロード可能にした上で `v0.2.0` を Git Flow でリリース。
* **対応**:
  * マージ済みの `feature/import-export-settings` を削除し、`release/v0.2.0` ブランチを作成。
  * `.github/workflows/release.yml` を追加し、`v*` タグのプッシュ時に不要ファイルを除外した `is-this-prod.zip` を自動ビルドして GitHub Release に添付する仕組みを構築。
  * バージョンを `0.2.0` へ更新（`is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`）。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v0.2.0` を作成して GitHub へプッシュ。
  * 作成ファイル: `.github/workflows/release.yml`
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`

### 23. リリース手順書（`docs/RELEASE.md`）の作成
* **指示**: 次回リリース時の手順をまとめ、`docs/RELEASE.md` としてリポジトリに保存。
* **対応**: Git Flow ＋ GitHub Actions（自動 ZIP ビルド）によるリリース手順書 `docs/RELEASE.md` を作成し、`develop` ブランチへコミット・プッシュ。
  * 作成ファイル: `docs/RELEASE.md`
  * 更新ファイル: `CHANGELOG.md`

### 24. インポート時のベース URL 消失バグ修正（`fix/import-base-url`）
* **指示**: インポートでベース URL が正しくインポートされない不具合を検証・修正。
* **対応**:
  * `update_option()` 実行時に `register_setting()` の `sanitize_settings()` が二重実行され、`base_url` が存在しない 2 回目のサニタイズで `base_url_encoded` が空文字に上書きされていた問題を修正（`base_url` が未指定でも `base_url_encoded` を検証・保持するよう冪等化）。
  * コピペによる JSON インポート時に `sanitize_textarea_field()` がパーセントエンコード記号等を破壊しないよう、生の JSON 文字列を `wp_unslash()` のみで `json_decode()` に渡し、デコード後に `Settings::sanitize_settings()` で各項目をサニタイズするよう修正。
  * 更新ファイル: `includes/class-settings.php`, `includes/class-import-export.php`, `CHANGELOG.md`

### 25. v0.2.1 パッチリリース（`release/v0.2.1`）
* **指示**: ベース URL インポート修正を `v0.2.1` としてリリース。
* **対応**:
  * バージョンを `0.2.1` へ更新し、翻訳ファイル再生成・WPCS／PHP 構文チェックを実施。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v0.2.1` を作成して GitHub へプッシュ。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`

### 26. WordPress.org 公式申請に向けた `readme.txt` の拡充
* **指示**: WordPress 公式プラグイン登録に向けて `readme.txt` を充実させる。
* **対応**: 全機能説明、開発者向けフィルターフック一覧、FAQ（6問）、Screenshots（4項目）、Upgrade Notice を追記し、WordPress.org 公式ディレクトリ基準に合わせて整備。
  * 更新ファイル: `readme.txt`, `CHANGELOG.md`

### 27. v1.0.0 正式リリース（`release/v1.0.0`）
* **指示**: Plugin Check 通過を確認し、WordPress.org 申請用として `v1.0.0` をリリース。
* **対応**:
  * バージョンを `1.0.0` へ更新し、翻訳ファイル再生成・WPCS／PHP 構文チェックを実施。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v1.0.0` を作成して GitHub へプッシュ（配布用 `is-this-prod.zip` を自動ビルド）。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`

### 28. 管理バープレビューへのユーザー管理画面配色の反映（`feature/preview-admin-color-scheme`）
* **指示**: 管理バープレビューの背景色が黒固定になっているため、ユーザー設定で指定した管理画面の配色を反映してほしい。
* **対応**:
  * `assets/js/settings.js` に `syncAdminBarPreviewColors()` を追加し、実際に描画されている `#wpadminbar` の背景色と `#wpadminbar .ab-item` の文字色を `getComputedStyle()` で取得してプレビューへ反映（標準9配色・カスタム配色すべてに対応）。
  * ライト配色など明るい背景でも境界が見やすいよう、`assets/css/settings.css` の管理バープレビューに薄いボーダーを追加。
  * 更新ファイル: `assets/js/settings.js`, `assets/css/settings.css`, `docs/SPEC.md`, `CHANGELOG.md`

### 29. v1.0.1 リリース（`release/v1.0.1`）
* **指示**: 管理バープレビューへの配色連動を `v1.0.1` としてリリース。
* **対応**:
  * バージョンを `1.0.1` へ更新し、翻訳ファイル再生成・WPCS／PHP 構文チェックを実施。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v1.0.1` を作成して GitHub へプッシュ。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`

---

## 2026-12-03

### 30. 本番環境の管理バーバッジ・ログイン画面バナーをデフォルト非表示に変更（`feature/hide-production-by-default`）
* **指示**: クライアントワークでクライアントが本番環境にログインする際、本番環境であることを表示する必要がないため、本番環境ではログイン画面のメッセージと管理バーのバッジを標準で非表示とする。
* **対応**:
  * `IsThisProd\Environment::get_defaults()` の `production` 環境の初期値について、`show_admin_bar` および `show_login` を `false` に変更（設定画面の Production タブでいつでも有効化可能）。
  * `docs/SPEC.md` および `readme.txt` の仕様・FAQ 記述を更新。
  * 更新ファイル: `includes/class-environment.php`, `docs/SPEC.md`, `readme.txt`, `CHANGELOG.md`

### 31. v1.0.2 リリース（`release/v1.0.2`）
* **指示**: 本番環境のデフォルト非表示変更を `v1.0.2` としてリリース。
* **対応**:
  * バージョンを `1.0.2` へ更新し、翻訳ファイル再生成・WPCS／PHP 構文チェックを実施。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v1.0.2` を作成して GitHub へプッシュ。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `languages/*`, `CHANGELOG.md`

---

## 2026-12-07

### 32. WordPress.org レビュー指摘対応（同梱翻訳ファイル削除）＆ v1.0.3 リリース（`release/v1.0.3`）
* **指示**: WordPress プラグインレビューチームの指摘（Translation files included）を受け、翻訳ファイルを削除して `v1.0.3` としてリリース。
* **対応**:
  * 公開後の `translate.wordpress.org` へのインポート用に `is-this-prod-ja.po` を `docs/translations/` へ退避（ZIP 除外対象）し、`languages/` ディレクトリを削除。
  * `is-this-prod.php` の `Domain Path` ヘッダーを削除し、バージョンを `1.0.3` へ更新。
  * `readme.txt`, `docs/SPEC.md`, `docs/RELEASE.md`, `CHANGELOG.md` を更新し、WPCS／PHP 構文チェックを通過。
  * `main` と `develop` へ `--no-ff` マージし、注釈付きタグ `v1.0.3` を作成して GitHub へプッシュ。
  * 移動ファイル: `languages/is-this-prod-ja.po` → `docs/translations/is-this-prod-ja.po`
  * 削除ファイル: `languages/is-this-prod.pot`, `languages/is-this-prod-ja.mo`, `languages/is-this-prod-ja.l10n.php`
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `docs/SPEC.md`, `docs/RELEASE.md`, `CHANGELOG.md`

---

## 2026-12-15

### 33. 日本語翻訳ファイル（`is-this-prod-ja.po`）の WordPress 日本語翻訳スタイルガイド準拠修正
* **指示**: `docs/translations/is-this-prod-ja.po` が WordPress 日本語翻訳ハンドブックのルールに沿っているか検証し、指摘箇所を修正。
* **対応**:
  * 全角丸括弧 `（）` を半角 `( )` ＋ 外側スペースに統一（9 箇所）、末尾句点の補完（1 箇所）。
  * 全角感嘆符・疑問符（`！` / `？`）を半角 `!` / `?` ＋ 直前スペースに修正（2 箇所）。
  * 全角 `＆` を半角 `&` に修正（1 箇所）。
  * 用語集に合わせて「ユーザー権限」を「権限グループ」に修正（1 箇所）、`Project-Id-Version` を `1.0.3` に更新。
  * 更新ファイル: `docs/translations/is-this-prod-ja.po`, `CHANGELOG.md`

### 34. WordPress.org 掲載用アイコン・バナー画像の作成＆GitHub 保存
* **指示**: クールな青系ベース（プラグイン名文字なし）でアイコン・バナーを作成し、SVN 用に配置するとともに GitHub にも保存。
* **対応**:
  * WordPress.org 公式規格の 4 画像（`icon-256x256.png`, `icon-128x128.png`, `banner-1544x500.png`, `banner-772x250.png`）を作成し、`/Users/web83info/SVN/is-this-prod/assets/` へ出力。
  * 同じ 4 ファイルを `docs/wp-org-assets/`（リリース ZIP 除外対象）にも保存し、`develop` ブランチへコミット・プッシュ。
  * 作成ファイル: `docs/wp-org-assets/icon-256x256.png`, `docs/wp-org-assets/icon-128x128.png`, `docs/wp-org-assets/banner-1544x500.png`, `docs/wp-org-assets/banner-772x250.png`
  * 更新ファイル: `docs/SPEC.md`, `CHANGELOG.md`

### 35. WordPress.org アセット保存先を `.wordpress-org/` へ移動
* **指示**: WordPress.org 用のアイコン・バナー画像の保存先を `.wordpress-org/` に変更。
* **対応**:
  * `docs/wp-org-assets/` を `.wordpress-org/` へ移動。
  * `.github/workflows/release.yml` の `rsync --exclude` に `.wordpress-org` を追加し、配布用 `is-this-prod.zip` から除外されるよう設定。
  * `docs/SPEC.md`, `CHANGELOG.md` を更新して `develop` ブランチへコミット・プッシュ。
  * 移動ファイル: `docs/wp-org-assets/*` → `.wordpress-org/*`
  * 更新ファイル: `.github/workflows/release.yml`, `docs/SPEC.md`, `CHANGELOG.md`

---

## 2026-12-16

### 36. WordPress.org 掲載用スクリーンショット（英語・日本語 計 8 枚）の撮影＆公開
* **指示**: WordPress.org のサンドボックス環境（WordPress Playground）で英語・日本語それぞれのスクリーンショットを撮影し、GitHub と WordPress.org SVN へ反映。
* **対応**:
  * WordPress Playground（シームレスモード・1280×800 px）で英語版 4 枚（`screenshot-1.png`〜`4.png`）および日本語版 4 枚（`screenshot-1-ja.png`〜`4-ja.png`）を撮影。
  * `.wordpress-org/` へ保存して GitHub（`develop`）へコミット・プッシュ、あわせて `/Users/web83info/SVN/is-this-prod/assets/` へ配置して WordPress.org SVN へコミット。
  * 作成ファイル: `.wordpress-org/screenshot-1.png`〜`4.png`, `.wordpress-org/screenshot-1-ja.png`〜`4-ja.png`
  * 更新ファイル: `CHANGELOG.md`

### 37. 拡張用アクションフックおよびサービスゲッターの追加
* **指示**: Pro 連携用に無料版へ追加した拡張フック・ゲッターを `develop` ブランチへコミット。
* **対応**:
  * `includes/class-settings.php` に `is_this_prod_before_submit_button` / `is_this_prod_after_settings_page` アクションフックを追加。
  * `includes/class-plugin.php` に `get_settings()` / `get_import_export()` ゲッターを追加。
  * 更新ファイル: `includes/class-settings.php`, `includes/class-plugin.php`, `CHANGELOG.md`

---

## 2026-12-17

### 38. v1.0.4 リリース（GitHub main）
* **指示**: Pro 版のリリース ZIP ビルド（Step 3）に向けて、無料版の拡張フック・タブ保持・バッジ視認性改善を `v1.0.4` として GitHub の `main` ブランチへリリース。
* **対応**:
  * `is-this-prod.php` と `readme.txt` のバージョンを `1.0.4` へ更新。
  * `develop` を `main` へマージし、タグ `v1.0.4` をプッシュ。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `CHANGELOG.md`

---

## 2026-12-20

### 39. Issue #2 対応（Option A）：本番環境の管理バーバッジをデフォルト表示へ変更＆readme.txt 検索性改善
* **指示**: GitHub Issue #2（Production 判定時の初回体験が不可視になる問題）を Option A で実装し、`readme.txt` の検索性改善もあわせて対応。
* **対応**:
  * `includes/class-environment.php`: `production` のデフォルト `show_admin_bar` を `true` へ変更（`show_login` はクライアント向けログイン画面をクリーンに保つため `false` を維持。既存保存済み設定は上書きされない）。
  * `readme.txt`: Tags に `environment indicator` を追加、短い説明文を `environment indicator` を含む検索性の高い表現へ改善（143 文字）、FAQ に「Why don't I see the badge?」を追加、本番デフォルト挙動の説明を更新。
  * `docs/SPEC.md` および `CHANGELOG.md` を更新。
  * 更新ファイル: `includes/class-environment.php`, `readme.txt`, `docs/SPEC.md`, `CHANGELOG.md`

---

## 2026-12-23

### 40. WordPress 7.2 動作確認済へ更新
* **指示**: `Tested up to` を WordPress 7.2 へ更新。
* **対応**:
  * `readme.txt` の `Tested up to` を `7.1` → `7.2` へ更新。
  * 更新ファイル: `readme.txt`, `CHANGELOG.md`

---

## 2026-12-27

### 41. v1.0.6 リリース（環境切り替え URL の機密クエリパラメータ除去・Fixes #3）
* **指示**: GitHub から pull したセキュリティ強化修正（`22b64ed`）を含め、`v1.0.6` としてリリース。
* **対応**:
  * 環境切り替え URL から `_wpnonce`・`_wp_http_referer`・パスワードリセット `key` を除外し、`is_this_prod_sensitive_query_params` フィルターを追加（`22b64ed`）。
  * `is-this-prod.php`・`readme.txt` を `1.0.6` へ更新、日本語 readme `.po` へ `1.0.6` 変更履歴・フィルター説明を追記。
  * GitHub（`main` / `v1.0.6`）および WordPress.org SVN（`trunk` / `tags/1.0.6`）へ公開。
  * 更新ファイル: `is-this-prod.php`, `readme.txt`, `CHANGELOG.md`, `docs/translations/wp-plugins-is-this-prod-stable-readme-ja.po`
