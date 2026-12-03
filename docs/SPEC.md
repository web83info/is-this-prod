# Is This Prod? プラグイン仕様書

## 1. 概要

**Is This Prod?** は、現在開いている WordPress がどの環境（ローカル・開発・検証・本番）で動作しているかを、**ログイン画面**および **WP管理バー**に色分け表示する WordPress プラグインです。  
本番環境での誤操作（うっかり編集・削除など）を防ぐことを目的としています。

| 項目 | 内容 |
| --- | --- |
| プラグイン名 | Is This Prod? |
| スラッグ / テキストドメイン | `is-this-prod` |
| 名前空間 | `IsThisProd` |
| バージョン | `1.0.2` |
| 動作要件（WordPress） | 5.5 以上 |
| 動作要件（PHP） | 7.4 以上 |
| ライセンス | GPL-2.0-or-later |

---

## 2. 機能仕様

### 2.1 環境判定
WordPress 標準関数 `wp_get_environment_type()`（`wp-config.php` の `WP_ENVIRONMENT_TYPE` 定数）を利用して現在の環境を判定します。  
定数が未定義の場合は WordPress の仕様に従い `production` として扱われます。

| 環境タイプ (`WP_ENVIRONMENT_TYPE`) | デフォルト表示ラベル | CSS クラス | デフォルト背景色 | デフォルト文字色 |
| --- | --- | --- | --- | --- |
| `local` | Local | `is-this-prod--local` | `#2271b1`（青） | `#ffffff`（白） |
| `development` | Development | `is-this-prod--development` | `#008a20`（緑） | `#ffffff`（白） |
| `staging` | Staging | `is-this-prod--staging` | `#d97706`（オレンジ） | `#ffffff`（白） |
| `production` | Production | `is-this-prod--production` | `#d63638`（赤） | `#ffffff`（白） |
| その他（カスタム値） | 先頭大文字化した文字列 | `is-this-prod--{type}` | `#646970`（グレー） | `#ffffff`（白） |

### 2.2 WP管理バーへの表示
* **表示場所**: WP管理バー（フロントエンド・管理画面の両方）
* **表示条件**: 管理バーが表示されており、対象環境の `show_admin_bar` が有効で、かつ現在のユーザーが「Admin Bar Visibility」で指定された権限を満たす場合（デフォルト: 管理者 `manage_options` のみ。フィルターで上書き可能）
* **表示内容**:
  * 管理バー用テキスト（`admin_bar_label`）を、環境共通の背景色・文字色のバッジで表示（管理者はクリックで設定画面へ遷移）
  * 管理者（`manage_options`）がバッジにマウスホバーすると、以下の開発者向け情報とクイックリンクをドロップダウン表示:
    * **Environment**: `WP_ENVIRONMENT_TYPE` の生値
    * **Search Engines**: 検索エンジン設定（`blog_public`）。本番でブロック中／非本番でインデックス許可の場合は警告色で表示
    * **WP_DEBUG**: `WP_DEBUG` / `WP_DEBUG_LOG` の状態。本番で ON の場合は警告色で表示
    * **WordPress**: WordPress バージョン
    * **PHP**: PHP バージョン
    * **Theme**: 有効なテーマ名（子テーマの場合は親テーマも併記）
    * **環境間クイックジャンプ**: 現在の環境以外で `Base URL` が設定されている環境へ、現在のページパス・クエリ文字列を維持したまま新タブで移動（各環境のカラードット付き）
    * **クイックリンク**: 「Plugin Settings」「Site Health」
* **使用フック**:
  * `admin_bar_menu`（優先度 `100`）
  * `admin_enqueue_scripts` / `wp_enqueue_scripts`（`assets/css/admin-bar.css` ＋ `wp_add_inline_style()` で色を適用）

### 2.3 ログイン画面への表示
* **表示場所**: WordPress ログインフォームの上部
* **表示条件**: 対象環境の `show_login` が有効な場合（デフォルトは有効、フィルターで上書き可能）
* **表示内容**: ログイン画面用テキスト（`login_label`）を、環境共通の背景色・文字色のバナー（`role="status"` 付き）で表示
* **使用フック**:
  * `login_message`
  * `login_enqueue_scripts`（`assets/css/login.css` ＋ `wp_add_inline_style()` で色を適用）

### 2.4 管理画面の設定ページ
* **メニュー位置**: 管理画面「設定」＞「Is This Prod?」（`options-general.php?page=is-this-prod`）
* **必要権限**: `manage_options`
* **保存先オプション**: `wp_options` テーブルの `is_this_prod_settings`
* **UI 構成**:
  * WordPress 標準 `.nav-tab-wrapper` を用いた環境別タブ切り替え式（1フォーム一括保存）
  * 初期表示では現在検出されている環境のタブを自動でアクティブにし、該当タブには `Current`（強制上書き時は `Forced`）バッジを表示
  * 各タブに現在の背景色を反映したカラードットを表示（カラーピッカー変更時にリアルタイム反映）
  * 各タブ内に「管理バー」「ログイン画面」のリアルタイム・ライブプレビューを配置（テキスト入力・表示 ON/OFF・背景色・文字色の変更を即座に反映。管理バープレビューの背景色・文字色はログイン中ユーザーの管理画面配色に自動連動）
  * 保存後のリロード時は `sessionStorage` を用いて直前に編集していたタブを復元
* **設定項目**（環境 `local` / `development` / `staging` / `production` ごとに設定可能）:
  * **管理バーに表示**（`show_admin_bar`）— 管理バーへのバッジ表示 ON/OFF（デフォルト: `production` は OFF、それ以外は ON）
  * **管理バー表示テキスト**（`admin_bar_label`）— ログイン画面とは独立して編集可能（空欄時はデフォルトラベル）
  * **ログイン画面に表示**（`show_login`）— ログイン画面へのバナー表示 ON/OFF（デフォルト: `production` は OFF、それ以外は ON）
  * **ログイン画面表示テキスト**（`login_label`）— 管理バーとは独立して編集可能（空欄時はデフォルトラベル）
  * **背景色**（`bg_color`）— 管理バー・ログイン画面で共通（WordPress 標準 `wp-color-picker` 対応）
  * **文字色**（`text_color`）— 管理バー・ログイン画面で共通（WordPress 標準 `wp-color-picker` 対応）
  * **ベース URL**（`base_url_encoded`）— 環境間クイックジャンプ用のベース URL（1環境につき1つ）。デプロイ時の `search-replace` による意図しない書き換えを防ぐため、16進エンコード（`bin2hex` / `hex2bin`）して DB に保存
* **一般設定（General）**:
  * **Admin Bar Visibility**（`admin_bar_visibility`）— 管理バーのバッジを表示する対象ユーザー権限を選択（デフォルト: `administrator`）
    * `administrator`: 管理者のみ（`manage_options`）
    * `editor`: 編集者以上（`edit_others_posts`）
    * `author`: 投稿者以上（`publish_posts`）
    * `all`: すべてのログインユーザー
    * ※ ホバー時の技術情報ドロップダウンは引き続き管理者のみに制限
  * **Uninstall**（`delete_data_on_uninstall`）— プラグイン削除時に `is_this_prod_settings` オプションを削除するかどうか（デフォルト: OFF）。チェックが入っている場合のみ `uninstall.php` で削除を実行（マルチサイト対応）
* **デバッグ設定**:
  * **Force Environment**（`debug_force_environment`）— デバッグ・プレビュー用に `WP_ENVIRONMENT_TYPE` を一時的に上書きして特定の環境のバッジ・ログイン画面バナーを強制表示する（デフォルト: `Auto-detect`）
  * 強制上書きが有効な間は、設定画面上部に警告バナーを表示し、管理バーのホバー情報でも `Environment: {env} (Forced)` を警告色で表示
* **インポート / エクスポート（Import / Export）**:
  * JSON 形式でのファイルダウンロード／クリップボードコピー＆ペーストの両方に対応
  * エクスポート JSON にはメタ情報（`plugin`, `version`, `exported_at`）を付与し、安全のため `debug_force_environment` は除外、`base_url` は平文で出力（インポート時に自動で16進エンコードして保存）
  * インポート時はファイルアップロードまたはテキスト貼り付けを受け付け、権限（`manage_options`）・Nonce・ファイルサイズ（最大 100 KB）・JSON スキーマ・`Settings::sanitize_settings()` による検証後に反映
* **プラグイン一覧リンク**: プラグイン一覧画面に「Settings」リンクを追加

---

## 3. ファイル・クラス構成

```text
is-this-prod/
├── is-this-prod.php              # メインファイル（ヘッダー・定数定義・初期化）
├── uninstall.php                 # アンインストール処理（設定削除オプトイン・マルチサイト対応）
├── readme.txt                    # WordPress.org 公式ディレクトリ用 readme
├── CHANGELOG.md                  # 更新履歴（指示・対応ログ）
├── docs/
│   └── SPEC.md                   # 日本語仕様書（本ファイル）
├── includes/
│   ├── class-plugin.php          # IsThisProd\Plugin（シングルトン・全体初期化）
│   ├── class-environment.php     # IsThisProd\Environment（環境判定・表示設定）
│   ├── class-settings.php        # IsThisProd\Settings（設定画面・オプション管理）
│   ├── class-import-export.php   # IsThisProd\Import_Export（設定のJSONインポート・エクスポート）
│   ├── class-admin-bar.php       # IsThisProd\Admin_Bar（管理バー表示）
│   └── class-login-screen.php    # IsThisProd\Login_Screen（ログイン画面表示）
└── assets/
    ├── css/
    │   ├── admin-bar.css         # 管理バー用スタイル
    │   ├── login.css             # ログイン画面用スタイル
    │   └── settings.css          # 設定画面用スタイル（タブUI等）
    └── js/
        └── settings.js           # 設定画面用JS（タブ切り替え・カラーピッカー・ライブプレビュー）
└── languages/
    ├── is-this-prod.pot          # 翻訳テンプレート
    ├── is-this-prod-ja.po        # 日本語翻訳ファイル（ソース）
    ├── is-this-prod-ja.mo        # 日本語翻訳バイナリ
    └── is-this-prod-ja.l10n.php  # WordPress 6.5+ 高速翻訳ファイル
```

### 各クラスの責務
* **`IsThisProd\Plugin`**: シングルトンパターンで各サービス・ハンドラクラスを生成し、`plugins_loaded` タイミングでフックを登録する。
* **`IsThisProd\Environment`**: 現在の環境タイプと、保存済み設定・デフォルト値を統合した表示用ラベル・CSSクラスを提供する。
* **`IsThisProd\Settings`**: WordPress Settings API を用いた設定画面の描画・登録・サニタイズを担当する。
* **`IsThisProd\Admin_Bar`**: 管理バーへのノード追加と専用 CSS の読み込みを担当する。
* **`IsThisProd\Login_Screen`**: ログイン画面へのバナー出力と専用 CSS の読み込みを担当する。

---

## 4. カスタマイズ用フィルターフック

テーマの `functions.php` や MU プラグインから以下のフィルターで挙動をカスタマイズできます。

| フック名 | 引数 | 用途 |
| --- | --- | --- |
| `is_this_prod_environment_type` | `string $type` | 判定された環境スラッグの上書き（例: ドメイン名から独自判定） |
| `is_this_prod_environment_config` | `array $config, string $type` | ラベル・色・表示設定・CSSクラスを上書き |
| `is_this_prod_show_in_admin_bar` | `bool $show` | 管理バーへの表示 ON/OFF を制御 |
| `is_this_prod_show_on_login` | `bool $show` | ログイン画面への表示 ON/OFF を制御 |
| `is_this_prod_show_dev_info` | `bool $show` | 管理バーホバー時の開発情報ドロップダウン表示を制御（デフォルト: `manage_options`） |
| `is_this_prod_dev_info_items` | `array $items, array $config` | ホバー時に表示する開発情報項目の追加・編集・並び替え |

### フィルター使用例

```php
// 管理者（manage_options 権限）にのみ管理バーのバッジを表示する
add_filter( 'is_this_prod_show_in_admin_bar', function ( bool $show ): bool {
	return $show && current_user_can( 'manage_options' );
} );

// 環境ラベルを日本語に変更する
add_filter( 'is_this_prod_environment_config', function ( array $config, string $type ): array {
	$jp_labels = array(
		'local'       => 'ローカル環境',
		'development' => '開発環境',
		'staging'     => '検証環境',
		'production'  => '本番環境',
	);

	if ( isset( $jp_labels[ $type ] ) ) {
		$config['label'] = $jp_labels[ $type ];
	}

	return $config;
}, 10, 2 );
```

---

## 5. 基本的な使い方

`wp-config.php` に `WP_ENVIRONMENT_TYPE` を定義します。

```php
// ローカル環境
define( 'WP_ENVIRONMENT_TYPE', 'local' );

// 開発環境
define( 'WP_ENVIRONMENT_TYPE', 'development' );

// 検証環境
define( 'WP_ENVIRONMENT_TYPE', 'staging' );

// 本番環境（未定義時のデフォルト）
define( 'WP_ENVIRONMENT_TYPE', 'production' );
```

---

## 6. 今後の拡張候補（メモ）

* 管理画面の設定ページ（ラベル・色・表示位置・対象ユーザー権限の設定）
* ホスト名 / URL パターンによる自動環境判定
* 日本語翻訳ファイル（`languages/is-this-prod-ja.po` / `.mo`）の同梱
* 本番環境のみ管理バー全体の背景色や上部に警告ボーダーを付けるオプション
