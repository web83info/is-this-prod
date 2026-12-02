<?php
/**
 * Settings import and export handler.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Import_Export
 */
class Import_Export {

	/**
	 * Admin-post action name for exporting settings.
	 */
	private const EXPORT_ACTION = 'is_this_prod_export';

	/**
	 * Admin-post action name for importing settings.
	 */
	private const IMPORT_ACTION = 'is_this_prod_import';

	/**
	 * Nonce action for exporting.
	 */
	private const EXPORT_NONCE_ACTION = 'is_this_prod_export_settings';

	/**
	 * Nonce field name for exporting.
	 */
	private const EXPORT_NONCE_NAME = 'is_this_prod_export_nonce';

	/**
	 * Nonce action for importing.
	 */
	private const IMPORT_NONCE_ACTION = 'is_this_prod_import_settings';

	/**
	 * Nonce field name for importing.
	 */
	private const IMPORT_NONCE_NAME = 'is_this_prod_import_nonce';

	/**
	 * Maximum allowed JSON import size in bytes (100 KB).
	 */
	private const MAX_IMPORT_BYTES = 102400;

	/**
	 * Environment service.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Settings service.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Constructor.
	 *
	 * @param Environment $environment Environment service.
	 * @param Settings    $settings    Settings service.
	 */
	public function __construct( Environment $environment, Settings $settings ) {
		$this->environment = $environment;
		$this->settings    = $settings;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::EXPORT_ACTION, array( $this, 'handle_export' ) );
		add_action( 'admin_post_' . self::IMPORT_ACTION, array( $this, 'handle_import' ) );
	}

	/**
	 * Build the JSON export payload array.
	 *
	 * Excludes `debug_force_environment` to avoid accidentally enabling a debug
	 * override on another environment, and outputs `base_url` in plain text for
	 * readability (re-encoded on import).
	 *
	 * @return array<string, mixed>
	 */
	public function build_export_payload(): array {
		$options  = get_option( Settings::OPTION_NAME, array() );
		$defaults = $this->environment->get_defaults();
		$envs_out = array();

		foreach ( $defaults as $env_key => $default_config ) {
			$saved = ( is_array( $options ) && isset( $options['environments'][ $env_key ] ) && is_array( $options['environments'][ $env_key ] ) )
				? $options['environments'][ $env_key ]
				: array();

			$show_admin_bar = array_key_exists( 'show_admin_bar', $saved )
				? (bool) $saved['show_admin_bar']
				: (bool) $default_config['show_admin_bar'];
			$show_login     = array_key_exists( 'show_login', $saved )
				? (bool) $saved['show_login']
				: (bool) $default_config['show_login'];

			$saved_bg   = isset( $saved['bg_color'] ) && is_string( $saved['bg_color'] )
				? sanitize_hex_color( $saved['bg_color'] )
				: '';
			$saved_text = isset( $saved['text_color'] ) && is_string( $saved['text_color'] )
				? sanitize_hex_color( $saved['text_color'] )
				: '';

			$envs_out[ $env_key ] = array(
				'show_admin_bar'  => $show_admin_bar,
				'show_login'      => $show_login,
				'admin_bar_label' => isset( $saved['admin_bar_label'] ) && is_string( $saved['admin_bar_label'] )
					? $saved['admin_bar_label']
					: '',
				'login_label'     => isset( $saved['login_label'] ) && is_string( $saved['login_label'] )
					? $saved['login_label']
					: '',
				'bg_color'        => ( is_string( $saved_bg ) && '' !== $saved_bg ) ? $saved_bg : $default_config['bg_color'],
				'text_color'      => ( is_string( $saved_text ) && '' !== $saved_text ) ? $saved_text : $default_config['text_color'],
				'base_url'        => $this->environment->get_base_url( $env_key ),
			);
		}

		return array(
			'plugin'      => 'is-this-prod',
			'version'     => IS_THIS_PROD_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => array(
				'admin_bar_visibility'     => Settings::get_admin_bar_visibility(),
				'delete_data_on_uninstall' => Settings::should_delete_data_on_uninstall(),
				'environments'             => $envs_out,
			),
		);
	}

	/**
	 * Get pretty-printed export JSON string.
	 *
	 * @return string
	 */
	public function get_export_json(): string {
		$json = wp_json_encode(
			$this->build_export_payload(),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);

		return is_string( $json ) ? $json : '{}';
	}

	/**
	 * Handle JSON file download request.
	 *
	 * @return void
	 */
	public function handle_export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export settings.', 'is-this-prod' ) );
		}

		check_admin_referer( self::EXPORT_NONCE_ACTION, self::EXPORT_NONCE_NAME );

		$filename = 'is-this-prod-settings-' . gmdate( 'Y-m-d' ) . '.json';
		$json     = $this->get_export_json();

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $json ) );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download payload.
		echo $json;
		exit;
	}

	/**
	 * Handle JSON import request (file upload or pasted text).
	 *
	 * @return void
	 */
	public function handle_import(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to import settings.', 'is-this-prod' ) );
		}

		check_admin_referer( self::IMPORT_NONCE_ACTION, self::IMPORT_NONCE_NAME );

		$raw_json = $this->extract_import_json();

		if ( is_wp_error( $raw_json ) ) {
			$this->redirect_with_notice( 'error', $raw_json->get_error_message() );
		}

		if ( strlen( $raw_json ) > self::MAX_IMPORT_BYTES ) {
			$this->redirect_with_notice(
				'error',
				__( 'Import failed: JSON data exceeds the maximum allowed size (100 KB).', 'is-this-prod' )
			);
		}

		$decoded = json_decode( $raw_json, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			$this->redirect_with_notice(
				'error',
				__( 'Import failed: invalid JSON format.', 'is-this-prod' )
			);
		}

		if (
			! isset( $decoded['plugin'], $decoded['settings'] )
			|| 'is-this-prod' !== $decoded['plugin']
			|| ! is_array( $decoded['settings'] )
		) {
			$this->redirect_with_notice(
				'error',
				__( 'Import failed: this JSON does not appear to be an Is This Prod? settings export.', 'is-this-prod' )
			);
		}

		$import_settings                            = $decoded['settings'];
		$import_settings['debug_force_environment'] = '';

		if ( isset( $import_settings['environments'] ) && is_array( $import_settings['environments'] ) ) {
			foreach ( $import_settings['environments'] as $env_key => $env_data ) {
				if ( ! is_array( $env_data ) ) {
					continue;
				}
				if (
					! isset( $env_data['base_url'] )
					&& isset( $env_data['base_url_encoded'] )
					&& is_string( $env_data['base_url_encoded'] )
				) {
					$import_settings['environments'][ $env_key ]['base_url'] = Environment::decode_url( $env_data['base_url_encoded'] );
				}
			}
		}

		$sanitized = $this->settings->sanitize_settings( wp_slash( $import_settings ) );
		update_option( Settings::OPTION_NAME, $sanitized );

		$this->redirect_with_notice(
			'success',
			__( 'Settings imported successfully.', 'is-this-prod' )
		);
	}

	/**
	 * Extract raw JSON string from uploaded file or pasted textarea.
	 *
	 * @return string|\WP_Error
	 */
	private function extract_import_json() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_import().
		$has_file = isset( $_FILES['is_this_prod_import_file']['error'] )
			&& UPLOAD_ERR_NO_FILE !== (int) $_FILES['is_this_prod_import_file']['error'];

		if ( $has_file ) {
			$file_error = isset( $_FILES['is_this_prod_import_file']['error'] )
				? (int) $_FILES['is_this_prod_import_file']['error']
				: UPLOAD_ERR_NO_FILE;

			if ( UPLOAD_ERR_OK !== $file_error ) {
				return new \WP_Error(
					'upload_error',
					__( 'Import failed: unable to upload the selected file.', 'is-this-prod' )
				);
			}

			$file_name = isset( $_FILES['is_this_prod_import_file']['name'] )
				? sanitize_file_name( wp_unslash( $_FILES['is_this_prod_import_file']['name'] ) )
				: '';
			$file_size = isset( $_FILES['is_this_prod_import_file']['size'] )
				? (int) $_FILES['is_this_prod_import_file']['size']
				: 0;
			$tmp_name  = isset( $_FILES['is_this_prod_import_file']['tmp_name'] )
				? sanitize_text_field( wp_unslash( $_FILES['is_this_prod_import_file']['tmp_name'] ) )
				: '';

			if ( 'json' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
				return new \WP_Error(
					'invalid_extension',
					__( 'Import failed: please upload a .json file.', 'is-this-prod' )
				);
			}

			if ( $file_size <= 0 || $file_size > self::MAX_IMPORT_BYTES ) {
				return new \WP_Error(
					'invalid_size',
					__( 'Import failed: file is empty or exceeds the maximum allowed size (100 KB).', 'is-this-prod' )
				);
			}

			if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
				return new \WP_Error(
					'invalid_tmp_file',
					__( 'Import failed: uploaded file could not be verified.', 'is-this-prod' )
				);
			}

			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			WP_Filesystem();
			global $wp_filesystem;

			if ( ! $wp_filesystem ) {
				return new \WP_Error(
					'filesystem_error',
					__( 'Import failed: could not initialize the WordPress filesystem.', 'is-this-prod' )
				);
			}

			$contents = $wp_filesystem->get_contents( $tmp_name );
			if ( ! is_string( $contents ) || '' === trim( $contents ) ) {
				return new \WP_Error(
					'empty_file',
					__( 'Import failed: the uploaded file is empty.', 'is-this-prod' )
				);
			}

			return trim( $contents );
		}

		$pasted = '';
		if ( isset( $_POST['is_this_prod_import_json'] ) && is_string( $_POST['is_this_prod_import_json'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON string decoded via json_decode() and sanitized field-by-field via Settings::sanitize_settings().
			$pasted = trim( (string) wp_unslash( $_POST['is_this_prod_import_json'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( '' === $pasted ) {
			return new \WP_Error(
				'empty_input',
				__( 'Import failed: please select a JSON file or paste JSON text.', 'is-this-prod' )
			);
		}

		return $pasted;
	}

	/**
	 * Build the per-user transient key for one-time import notices.
	 *
	 * @return string
	 */
	private function get_notice_transient_key(): string {
		return 'is_this_prod_ie_notice_' . get_current_user_id();
	}

	/**
	 * Store a notice transient and redirect back to the settings page.
	 *
	 * @param string $type    Notice type ('success' or 'error').
	 * @param string $message Notice text.
	 * @return void
	 */
	private function redirect_with_notice( string $type, string $message ): void {
		set_transient(
			$this->get_notice_transient_key(),
			array(
				'type'    => 'success' === $type ? 'success' : 'error',
				'message' => $message,
			),
			30
		);

		wp_safe_redirect( admin_url( 'options-general.php?page=' . Settings::PAGE_SLUG ) );
		exit;
	}

	/**
	 * Render any pending import/export notice on the settings page.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		$key    = $this->get_notice_transient_key();
		$notice = get_transient( $key );

		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}

		delete_transient( $key );

		$notice_class = ( isset( $notice['type'] ) && 'success' === $notice['type'] )
			? 'notice-success'
			: 'notice-error';
		?>
		<div class="notice <?php echo esc_attr( $notice_class ); ?> is-dismissible inline">
			<p><?php echo esc_html( (string) $notice['message'] ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render the Import / Export UI box below the main settings form.
	 *
	 * @return void
	 */
	public function render_box(): void {
		$export_json = $this->get_export_json();
		?>
		<div class="is-this-prod-ie-box">
			<h2><?php esc_html_e( 'Import / Export', 'is-this-prod' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Transfer your plugin settings to another environment by downloading a JSON file or copying and pasting the JSON text. Debug override is excluded for safety.', 'is-this-prod' ); ?>
			</p>

			<div class="is-this-prod-ie-grid">
				<div class="is-this-prod-ie-panel">
					<h3><?php esc_html_e( 'Export Settings', 'is-this-prod' ); ?></h3>
					<p>
						<label for="is-this-prod-export-json" class="screen-reader-text">
							<?php esc_html_e( 'Exported JSON', 'is-this-prod' ); ?>
						</label>
						<textarea
							id="is-this-prod-export-json"
							class="large-text code is-this-prod-ie-textarea"
							rows="8"
							readonly="readonly"
						><?php echo esc_textarea( $export_json ); ?></textarea>
					</p>
					<div class="is-this-prod-ie-actions">
						<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
							<input type="hidden" name="action" value="<?php echo esc_attr( self::EXPORT_ACTION ); ?>" />
							<?php wp_nonce_field( self::EXPORT_NONCE_ACTION, self::EXPORT_NONCE_NAME ); ?>
							<button type="submit" class="button button-secondary">
								<?php esc_html_e( 'Download JSON File', 'is-this-prod' ); ?>
							</button>
						</form>
						<button type="button" class="button button-secondary is-this-prod-copy-json">
							<?php esc_html_e( 'Copy JSON', 'is-this-prod' ); ?>
						</button>
						<span class="is-this-prod-copy-status" role="status" aria-live="polite"></span>
					</div>
				</div>

				<div class="is-this-prod-ie-panel">
					<h3><?php esc_html_e( 'Import Settings', 'is-this-prod' ); ?></h3>
					<form
						action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
						method="post"
						enctype="multipart/form-data"
						class="is-this-prod-import-form"
					>
						<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT_ACTION ); ?>" />
						<?php wp_nonce_field( self::IMPORT_NONCE_ACTION, self::IMPORT_NONCE_NAME ); ?>

						<p>
							<label for="is-this-prod-import-file">
								<strong><?php esc_html_e( 'Upload JSON File', 'is-this-prod' ); ?></strong>
							</label><br />
							<input
								type="file"
								id="is-this-prod-import-file"
								name="is_this_prod_import_file"
								accept=".json,application/json"
							/>
						</p>

						<p>
							<label for="is-this-prod-import-json">
								<strong><?php esc_html_e( 'Or Paste JSON Text', 'is-this-prod' ); ?></strong>
							</label>
							<textarea
								id="is-this-prod-import-json"
								name="is_this_prod_import_json"
								class="large-text code is-this-prod-ie-textarea"
								rows="6"
								placeholder="{ &quot;plugin&quot;: &quot;is-this-prod&quot;, ... }"
							></textarea>
						</p>

						<p class="description">
							<?php esc_html_e( 'Importing will overwrite your current plugin settings. If both a file and text are provided, the uploaded file takes priority.', 'is-this-prod' ); ?>
						</p>

						<p>
							<button type="submit" class="button button-primary">
								<?php esc_html_e( 'Import Settings', 'is-this-prod' ); ?>
							</button>
						</p>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
