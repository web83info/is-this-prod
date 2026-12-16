<?php
/**
 * Admin settings page.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Settings
 */
class Settings {

	/**
	 * Option name in wp_options.
	 */
	public const OPTION_NAME = 'is_this_prod_settings';

	/**
	 * Settings page slug.
	 */
	public const PAGE_SLUG = 'is-this-prod';

	/**
	 * Default visibility level for the admin bar badge.
	 */
	public const DEFAULT_VISIBILITY = 'administrator';

	/**
	 * Settings option group.
	 */
	private const OPTION_GROUP = 'is_this_prod_settings_group';

	/**
	 * Get available visibility choices for the admin bar badge.
	 *
	 * @return array<string, string>
	 */
	public static function get_visibility_choices(): array {
		return array(
			'administrator' => __( 'Administrators only', 'is-this-prod' ),
			'editor'        => __( 'Editors and above', 'is-this-prod' ),
			'author'        => __( 'Authors and above', 'is-this-prod' ),
			'all'           => __( 'All logged-in users', 'is-this-prod' ),
		);
	}

	/**
	 * Get the saved admin bar visibility setting.
	 *
	 * @return string One of 'administrator', 'editor', 'author', 'all'.
	 */
	public static function get_admin_bar_visibility(): string {
		$options = get_option( self::OPTION_NAME, array() );

		if (
			is_array( $options )
			&& isset( $options['admin_bar_visibility'] )
			&& is_string( $options['admin_bar_visibility'] )
		) {
			$value = sanitize_key( $options['admin_bar_visibility'] );
			if ( array_key_exists( $value, self::get_visibility_choices() ) ) {
				return $value;
			}
		}

		return self::DEFAULT_VISIBILITY;
	}

	/**
	 * Whether plugin settings should be deleted upon uninstall.
	 *
	 * @return bool
	 */
	public static function should_delete_data_on_uninstall(): bool {
		$options = get_option( self::OPTION_NAME, array() );

		return is_array( $options ) && ! empty( $options['delete_data_on_uninstall'] );
	}

	/**
	 * Environment service.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Import/Export handler.
	 *
	 * @var Import_Export|null
	 */
	private ?Import_Export $import_export = null;

	/**
	 * Constructor.
	 *
	 * @param Environment $environment Environment service.
	 */
	public function __construct( Environment $environment ) {
		$this->environment = $environment;
	}

	/**
	 * Set the Import/Export handler instance.
	 *
	 * @param Import_Export $import_export Import/Export handler.
	 * @return void
	 */
	public function set_import_export( Import_Export $import_export ): void {
		$this->import_export = $import_export;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( IS_THIS_PROD_FILE ),
			array( $this, 'add_action_links' )
		);
	}

	/**
	 * Add submenu page under Settings.
	 *
	 * @return void
	 */
	public function add_menu_page(): void {
		add_options_page(
			__( 'Is This Prod?', 'is-this-prod' ),
			__( 'Is This Prod?', 'is-this-prod' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue color picker and settings page assets.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style(
			'is-this-prod-settings',
			IS_THIS_PROD_URL . 'assets/css/settings.css',
			array(),
			IS_THIS_PROD_VERSION
		);

		$inline_rules = array();
		foreach ( $this->environment->get_defaults() as $env_key => $default ) {
			$saved_bg = $this->get_saved_value( $env_key, 'bg_color' );
			$valid_bg = '' !== $saved_bg ? sanitize_hex_color( $saved_bg ) : '';
			$bg_color = ( is_string( $valid_bg ) && '' !== $valid_bg ) ? $valid_bg : $default['bg_color'];

			$saved_text = $this->get_saved_value( $env_key, 'text_color' );
			$valid_text = '' !== $saved_text ? sanitize_hex_color( $saved_text ) : '';
			$text_color = ( is_string( $valid_text ) && '' !== $valid_text ) ? $valid_text : $default['text_color'];

			$inline_rules[] = sprintf(
				'.is-this-prod-tab-dot[data-env="%1$s"] { background-color: %2$s; }',
				esc_attr( $env_key ),
				esc_attr( $bg_color )
			);
			$inline_rules[] = sprintf(
				'.is-this-prod-preview-badge[data-env="%1$s"], .is-this-prod-preview-banner[data-env="%1$s"] { background-color: %2$s; color: %3$s; }',
				esc_attr( $env_key ),
				esc_attr( $bg_color ),
				esc_attr( $text_color )
			);
		}
		wp_add_inline_style( 'is-this-prod-settings', implode( "\n", $inline_rules ) );

		wp_enqueue_script(
			'is-this-prod-settings',
			IS_THIS_PROD_URL . 'assets/js/settings.js',
			array( 'wp-color-picker' ),
			IS_THIS_PROD_VERSION,
			true
		);

		wp_localize_script(
			'is-this-prod-settings',
			'isThisProdSettings',
			array(
				'copiedText'        => __( 'Copied!', 'is-this-prod' ),
				'copyFailedText'    => __( 'Failed to copy. Please copy manually.', 'is-this-prod' ),
				'importConfirmText' => __( 'Importing will overwrite your current plugin settings. Continue?', 'is-this-prod' ),
			)
		);
	}

	/**
	 * Add Settings link on the Plugins list screen.
	 *
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public function add_action_links( array $links ): array {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) ),
			esc_html__( 'Settings', 'is-this-prod' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Register plugin settings, sections, and fields.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);

		foreach ( $this->environment->get_defaults() as $env_key => $default ) {
			$section_id = 'is_this_prod_env_' . $env_key;

			add_settings_section(
				$section_id,
				$default['label'],
				function () use ( $env_key ): void {
					printf(
						'<p class="description"><code>WP_ENVIRONMENT_TYPE = %s</code></p>',
						esc_html( $env_key )
					);
				},
				self::PAGE_SLUG
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_show_admin_bar',
				__( 'Show in Admin Bar', 'is-this-prod' ),
				array( $this, 'render_checkbox_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for' => 'is-this-prod-' . $env_key . '-show-admin-bar',
					'env_key'   => $env_key,
					'field_key' => 'show_admin_bar',
					'default'   => $default['show_admin_bar'],
					'label'     => __( 'Display the environment badge in the admin bar', 'is-this-prod' ),
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_admin_bar_label',
				__( 'Admin Bar Text', 'is-this-prod' ),
				array( $this, 'render_text_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for'   => 'is-this-prod-' . $env_key . '-admin-bar-label',
					'env_key'     => $env_key,
					'field_key'   => 'admin_bar_label',
					'placeholder' => $default['label'],
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_show_login',
				__( 'Show on Login Screen', 'is-this-prod' ),
				array( $this, 'render_checkbox_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for' => 'is-this-prod-' . $env_key . '-show-login',
					'env_key'   => $env_key,
					'field_key' => 'show_login',
					'default'   => $default['show_login'],
					'label'     => __( 'Display the environment banner on the login screen', 'is-this-prod' ),
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_login_label',
				__( 'Login Screen Text', 'is-this-prod' ),
				array( $this, 'render_text_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for'   => 'is-this-prod-' . $env_key . '-login-label',
					'env_key'     => $env_key,
					'field_key'   => 'login_label',
					'placeholder' => $default['label'],
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_bg_color',
				__( 'Background Color', 'is-this-prod' ),
				array( $this, 'render_color_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for'     => 'is-this-prod-' . $env_key . '-bg-color',
					'env_key'       => $env_key,
					'field_key'     => 'bg_color',
					'default_color' => $default['bg_color'],
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_text_color',
				__( 'Text Color', 'is-this-prod' ),
				array( $this, 'render_color_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for'     => 'is-this-prod-' . $env_key . '-text-color',
					'env_key'       => $env_key,
					'field_key'     => 'text_color',
					'default_color' => $default['text_color'],
				)
			);

			add_settings_field(
				'is_this_prod_' . $env_key . '_base_url',
				__( 'Base URL', 'is-this-prod' ),
				array( $this, 'render_url_field' ),
				self::PAGE_SLUG,
				$section_id,
				array(
					'label_for' => 'is-this-prod-' . $env_key . '-base-url',
					'env_key'   => $env_key,
				)
			);
		}
		add_settings_section(
			'is_this_prod_general',
			__( 'General', 'is-this-prod' ),
			'__return_empty_string',
			self::PAGE_SLUG
		);

		add_settings_field(
			'is_this_prod_admin_bar_visibility',
			__( 'Admin Bar Visibility', 'is-this-prod' ),
			array( $this, 'render_visibility_field' ),
			self::PAGE_SLUG,
			'is_this_prod_general',
			array(
				'label_for' => 'is-this-prod-admin-bar-visibility',
			)
		);

		add_settings_field(
			'is_this_prod_delete_data_on_uninstall',
			__( 'Uninstall', 'is-this-prod' ),
			array( $this, 'render_uninstall_field' ),
			self::PAGE_SLUG,
			'is_this_prod_general',
			array(
				'label_for' => 'is-this-prod-delete-data-on-uninstall',
			)
		);

		add_settings_section(
			'is_this_prod_debug',
			__( 'Debug', 'is-this-prod' ),
			'__return_empty_string',
			self::PAGE_SLUG
		);

		add_settings_field(
			'is_this_prod_debug_force_environment',
			__( 'Force Environment', 'is-this-prod' ),
			array( $this, 'render_debug_force_field' ),
			self::PAGE_SLUG,
			'is_this_prod_debug',
			array(
				'label_for' => 'is-this-prod-debug-force-environment',
			)
		);
	}

	/**
	 * Sanitize saved settings.
	 *
	 * @param mixed $input Raw submitted settings.
	 * @return array{
	 *     admin_bar_visibility: string,
	 *     delete_data_on_uninstall: bool,
	 *     debug_force_environment: string,
	 *     environments: array<string, array{show_admin_bar: bool, show_login: bool, admin_bar_label: string, login_label: string, bg_color: string, text_color: string}>
	 * }
	 */
	public function sanitize_settings( $input ): array {
		$allowed_keys       = array_keys( $this->environment->get_defaults() );
		$allowed_visibility = array_keys( self::get_visibility_choices() );

		$sanitized = array(
			'admin_bar_visibility'     => self::DEFAULT_VISIBILITY,
			'delete_data_on_uninstall' => false,
			'debug_force_environment'  => '',
			'environments'             => array(),
		);

		if ( ! is_array( $input ) ) {
			return $sanitized;
		}

		$sanitized['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] );

		if ( isset( $input['admin_bar_visibility'] ) && is_string( $input['admin_bar_visibility'] ) ) {
			$visibility = sanitize_key( wp_unslash( $input['admin_bar_visibility'] ) );
			if ( in_array( $visibility, $allowed_visibility, true ) ) {
				$sanitized['admin_bar_visibility'] = $visibility;
			}
		}

		if ( isset( $input['debug_force_environment'] ) && is_string( $input['debug_force_environment'] ) ) {
			$forced = sanitize_key( wp_unslash( $input['debug_force_environment'] ) );
			if ( in_array( $forced, $allowed_keys, true ) ) {
				$sanitized['debug_force_environment'] = $forced;
			}
		}

		if ( ! isset( $input['environments'] ) || ! is_array( $input['environments'] ) ) {
			return $sanitized;
		}

		foreach ( $allowed_keys as $env_key ) {
			$raw = isset( $input['environments'][ $env_key ] ) && is_array( $input['environments'][ $env_key ] )
				? $input['environments'][ $env_key ]
				: array();

			$bg_color   = isset( $raw['bg_color'] ) && is_string( $raw['bg_color'] )
				? sanitize_hex_color( wp_unslash( $raw['bg_color'] ) )
				: '';
			$text_color = isset( $raw['text_color'] ) && is_string( $raw['text_color'] )
				? sanitize_hex_color( wp_unslash( $raw['text_color'] ) )
				: '';

			$base_url_encoded = '';
			if ( array_key_exists( 'base_url', $raw ) && is_string( $raw['base_url'] ) ) {
				$base_url_encoded = Environment::encode_url( wp_unslash( $raw['base_url'] ) );
			} elseif ( isset( $raw['base_url_encoded'] ) && is_string( $raw['base_url_encoded'] ) ) {
				$base_url_encoded = Environment::encode_url( Environment::decode_url( $raw['base_url_encoded'] ) );
			}

			$sanitized['environments'][ $env_key ] = array(
				'show_admin_bar'   => ! empty( $raw['show_admin_bar'] ),
				'show_login'       => ! empty( $raw['show_login'] ),
				'admin_bar_label'  => isset( $raw['admin_bar_label'] ) && is_string( $raw['admin_bar_label'] )
					? sanitize_text_field( wp_unslash( $raw['admin_bar_label'] ) )
					: '',
				'login_label'      => isset( $raw['login_label'] ) && is_string( $raw['login_label'] )
					? sanitize_text_field( wp_unslash( $raw['login_label'] ) )
					: '',
				'bg_color'         => is_string( $bg_color ) ? $bg_color : '',
				'text_color'       => is_string( $text_color ) ? $text_color : '',
				'base_url_encoded' => $base_url_encoded,
			);
		}

		return $sanitized;
	}

	/**
	 * Get a saved string field value for an environment.
	 *
	 * @param string $env_key   Environment key.
	 * @param string $field_key Field key.
	 * @return string
	 */
	private function get_saved_value( string $env_key, string $field_key ): string {
		$options = get_option( self::OPTION_NAME, array() );

		if (
			is_array( $options )
			&& isset( $options['environments'][ $env_key ][ $field_key ] )
			&& is_string( $options['environments'][ $env_key ][ $field_key ] )
		) {
			return $options['environments'][ $env_key ][ $field_key ];
		}

		return '';
	}

	/**
	 * Get a saved boolean field value for an environment.
	 *
	 * @param string $env_key       Environment key.
	 * @param string $field_key     Field key.
	 * @param bool   $default_value Default value when not yet saved.
	 * @return bool
	 */
	private function get_saved_bool( string $env_key, string $field_key, bool $default_value ): bool {
		$options = get_option( self::OPTION_NAME, array() );

		if (
			is_array( $options )
			&& isset( $options['environments'][ $env_key ] )
			&& is_array( $options['environments'][ $env_key ] )
			&& array_key_exists( $field_key, $options['environments'][ $env_key ] )
		) {
			return (bool) $options['environments'][ $env_key ][ $field_key ];
		}

		return $default_value;
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array{label_for: string, env_key: string, field_key: string, default: bool, label: string} $args Field arguments.
	 * @return void
	 */
	public function render_checkbox_field( array $args ): void {
		$checked = $this->get_saved_bool( $args['env_key'], $args['field_key'], $args['default'] );

		printf(
			'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s[environments][%3$s][%4$s]" value="1" data-env="%3$s" data-field="%4$s" class="is-this-prod-preview-toggle" %5$s /> %6$s</label>',
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['env_key'] ),
			esc_attr( $args['field_key'] ),
			checked( $checked, true, false ),
			esc_html( $args['label'] )
		);
	}

	/**
	 * Render a text input field.
	 *
	 * @param array{label_for: string, env_key: string, field_key: string, placeholder: string} $args Field arguments.
	 * @return void
	 */
	public function render_text_field( array $args ): void {
		$value = $this->get_saved_value( $args['env_key'], $args['field_key'] );

		printf(
			'<input type="text" id="%1$s" name="%2$s[environments][%3$s][%4$s]" value="%5$s" placeholder="%6$s" data-env="%3$s" data-field="%4$s" data-default-label="%6$s" class="regular-text is-this-prod-preview-text" />',
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['env_key'] ),
			esc_attr( $args['field_key'] ),
			esc_attr( $value ),
			esc_attr( $args['placeholder'] )
		);
	}

	/**
	 * Render a color picker field.
	 *
	 * @param array{label_for: string, env_key: string, field_key: string, default_color: string} $args Field arguments.
	 * @return void
	 */
	public function render_color_field( array $args ): void {
		$saved = $this->get_saved_value( $args['env_key'], $args['field_key'] );
		$value = '' !== $saved ? $saved : $args['default_color'];

		printf(
			'<input type="text" id="%1$s" name="%2$s[environments][%3$s][%4$s]" value="%5$s" data-default-color="%6$s" data-env="%3$s" data-field="%4$s" class="is-this-prod-color-picker" />',
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['env_key'] ),
			esc_attr( $args['field_key'] ),
			esc_attr( $value ),
			esc_attr( $args['default_color'] )
		);
	}

	/**
	 * Render a base URL input field (stored encoded to survive deployment search-replace).
	 *
	 * @param array{label_for: string, env_key: string} $args Field arguments.
	 * @return void
	 */
	public function render_url_field( array $args ): void {
		$value = $this->environment->get_base_url( $args['env_key'] );

		printf(
			'<input type="url" id="%1$s" name="%2$s[environments][%3$s][base_url]" value="%4$s" placeholder="https://example.com" class="regular-text code" />',
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['env_key'] ),
			esc_attr( $value )
		);

		echo '<p class="description">' . esc_html__( 'Base URL used to jump to this environment while keeping the current page path. Stored encoded so deployment search-and-replace tools will not overwrite it.', 'is-this-prod' ) . '</p>';
	}

	/**
	 * Render the admin bar visibility select field.
	 *
	 * @param array{label_for: string} $args Field arguments.
	 * @return void
	 */
	public function render_visibility_field( array $args ): void {
		$current_visibility = self::get_admin_bar_visibility();
		$choices            = self::get_visibility_choices();
		?>
		<select
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[admin_bar_visibility]"
		>
			<?php foreach ( $choices as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_visibility, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Choose which user roles can see the environment badge in the admin bar. Technical details shown on hover remain restricted to administrators.', 'is-this-prod' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the uninstall data deletion checkbox field.
	 *
	 * @param array{label_for: string} $args Field arguments.
	 * @return void
	 */
	public function render_uninstall_field( array $args ): void {
		$checked = self::should_delete_data_on_uninstall();

		printf(
			'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s[delete_data_on_uninstall]" value="1" %3$s /> %4$s</label>',
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION_NAME ),
			checked( $checked, true, false ),
			esc_html__( 'Delete all plugin settings when uninstalling this plugin', 'is-this-prod' )
		);
	}

	/**
	 * Render the debug force environment select field.
	 *
	 * @param array{label_for: string} $args Field arguments.
	 * @return void
	 */
	public function render_debug_force_field( array $args ): void {
		$current_forced = $this->environment->get_forced_type();
		$defaults       = $this->environment->get_defaults();
		?>
		<select
			id="<?php echo esc_attr( $args['label_for'] ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[debug_force_environment]"
		>
			<option value="" <?php selected( $current_forced, '' ); ?>>
				<?php esc_html_e( 'Auto-detect (Default)', 'is-this-prod' ); ?>
			</option>
			<?php foreach ( $defaults as $env_key => $default ) : ?>
				<option value="<?php echo esc_attr( $env_key ); ?>" <?php selected( $current_forced, $env_key ); ?>>
					<?php
					echo esc_html(
						sprintf(
							'%1$s (%2$s)',
							$default['label'],
							$env_key
						)
					);
					?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php esc_html_e( 'Temporarily override WP_ENVIRONMENT_TYPE to preview the admin bar badge and login banner for another environment. Remember to reset to Auto-detect when finished.', 'is-this-prod' ); ?>
		</p>
		<?php
	}

	/**
	 * Render live preview mockups for an environment tab.
	 *
	 * @param string               $env_key        Environment key.
	 * @param array<string, mixed> $default_config Default config.
	 * @return void
	 */
	private function render_env_preview( string $env_key, array $default_config ): void {
		$saved_admin_bar = trim( $this->get_saved_value( $env_key, 'admin_bar_label' ) );
		$saved_login     = trim( $this->get_saved_value( $env_key, 'login_label' ) );

		$admin_bar_text = '' !== $saved_admin_bar ? $saved_admin_bar : (string) $default_config['label'];
		$login_text     = '' !== $saved_login ? $saved_login : (string) $default_config['label'];
		$show_admin_bar = $this->get_saved_bool( $env_key, 'show_admin_bar', (bool) $default_config['show_admin_bar'] );
		$show_login     = $this->get_saved_bool( $env_key, 'show_login', (bool) $default_config['show_login'] );
		?>
		<div class="is-this-prod-preview" data-env="<?php echo esc_attr( $env_key ); ?>">
			<div class="is-this-prod-preview-card">
				<span class="is-this-prod-preview-title"><?php esc_html_e( 'Admin Bar Preview', 'is-this-prod' ); ?></span>
				<div class="is-this-prod-preview-stage is-this-prod-preview-stage--admin-bar">
					<span class="is-this-prod-preview-wp-mock" aria-hidden="true">WordPress</span>
					<span
						class="is-this-prod-preview-badge"
						data-env="<?php echo esc_attr( $env_key ); ?>"
						<?php echo $show_admin_bar ? '' : 'hidden'; ?>
					><?php echo esc_html( $admin_bar_text ); ?></span>
					<span
						class="is-this-prod-preview-hidden is-this-prod-preview-hidden--admin-bar"
						data-env="<?php echo esc_attr( $env_key ); ?>"
						<?php echo $show_admin_bar ? 'hidden' : ''; ?>
					><?php esc_html_e( 'Hidden', 'is-this-prod' ); ?></span>
				</div>
			</div>
			<div class="is-this-prod-preview-card">
				<span class="is-this-prod-preview-title"><?php esc_html_e( 'Login Screen Preview', 'is-this-prod' ); ?></span>
				<div class="is-this-prod-preview-stage is-this-prod-preview-stage--login">
					<div
						class="is-this-prod-preview-banner"
						data-env="<?php echo esc_attr( $env_key ); ?>"
						<?php echo $show_login ? '' : 'hidden'; ?>
					><?php echo esc_html( $login_text ); ?></div>
					<span
						class="is-this-prod-preview-hidden is-this-prod-preview-hidden--login"
						data-env="<?php echo esc_attr( $env_key ); ?>"
						<?php echo $show_login ? 'hidden' : ''; ?>
					><?php esc_html_e( 'Hidden', 'is-this-prod' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current    = $this->environment->get_config();
		$defaults   = $this->environment->get_defaults();
		$active_env = array_key_exists( $current['type'], $defaults )
			? $current['type']
			: (string) array_key_first( $defaults );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php
			if ( null !== $this->import_export ) {
				$this->import_export->render_notice();
			}
			?>
			<?php if ( ! empty( $current['is_forced'] ) ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: 1: Forced environment label, 2: Forced environment slug, 3: Actual detected environment slug. */
								__( 'Debug override is active: displaying as %1$s (%2$s). Actual detected environment: %3$s.', 'is-this-prod' ),
								'<strong>' . esc_html( $current['label'] ) . '</strong>',
								'<code>' . esc_html( $current['type'] ) . '</code>',
								'<code>' . esc_html( $current['detected_type'] ) . '</code>'
							),
							array(
								'strong' => array(),
								'code'   => array(),
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: Current environment label, 2: Current environment type slug. */
						__( 'Current active environment: %1$s (%2$s)', 'is-this-prod' ),
						'<strong>' . esc_html( $current['label'] ) . '</strong>',
						'<code>' . esc_html( $current['type'] ) . '</code>'
					),
					array(
						'strong' => array(),
						'code'   => array(),
					)
				);
				?>
			</p>
			<p>
				<?php esc_html_e( 'Customize the text for the admin bar and login screen independently. Background and text colors are shared between both. Leave text fields blank to use the default label.', 'is-this-prod' ); ?>
			</p>
			<form action="options.php" method="post">
				<?php settings_fields( self::OPTION_GROUP ); ?>

				<div class="is-this-prod-tabs">
					<nav class="nav-tab-wrapper" role="tablist" aria-label="<?php esc_attr_e( 'Environments', 'is-this-prod' ); ?>">
						<?php foreach ( $defaults as $env_key => $default ) : ?>
							<?php
							$is_active  = ( $env_key === $active_env );
							$is_current = ( $env_key === $current['type'] );
							?>
							<button
								type="button"
								id="<?php echo esc_attr( 'is-this-prod-tab-' . $env_key ); ?>"
								class="nav-tab is-this-prod-tab<?php echo $is_active ? ' nav-tab-active' : ''; ?>"
								role="tab"
								aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
								aria-controls="<?php echo esc_attr( 'is-this-prod-panel-' . $env_key ); ?>"
								data-env="<?php echo esc_attr( $env_key ); ?>"
							>
								<span class="is-this-prod-tab-dot" data-env="<?php echo esc_attr( $env_key ); ?>" aria-hidden="true"></span>
								<span><?php echo esc_html( $default['label'] ); ?></span>
								<?php if ( $is_current ) : ?>
									<span class="is-this-prod-tab-current">
										<?php
										echo ! empty( $current['is_forced'] )
											? esc_html__( 'Forced', 'is-this-prod' )
											: esc_html__( 'Current', 'is-this-prod' );
										?>
									</span>
								<?php endif; ?>
							</button>
						<?php endforeach; ?>
					</nav>

					<?php foreach ( $defaults as $env_key => $default ) : ?>
						<?php
						$is_active  = ( $env_key === $active_env );
						$section_id = 'is_this_prod_env_' . $env_key;
						?>
						<div
							id="<?php echo esc_attr( 'is-this-prod-panel-' . $env_key ); ?>"
							class="is-this-prod-tab-panel"
							role="tabpanel"
							aria-labelledby="<?php echo esc_attr( 'is-this-prod-tab-' . $env_key ); ?>"
							data-env="<?php echo esc_attr( $env_key ); ?>"
							<?php echo $is_active ? '' : 'hidden'; ?>
						>
							<p class="description is-this-prod-tab-panel-header">
								<code>WP_ENVIRONMENT_TYPE = <?php echo esc_html( $env_key ); ?></code>
							</p>
							<?php $this->render_env_preview( $env_key, $default ); ?>
							<table class="form-table" role="presentation">
								<?php do_settings_fields( self::PAGE_SLUG, $section_id ); ?>
							</table>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="is-this-prod-general-box">
					<h2><?php esc_html_e( 'General', 'is-this-prod' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php do_settings_fields( self::PAGE_SLUG, 'is_this_prod_general' ); ?>
					</table>
				</div>

				<div class="is-this-prod-debug-box">
					<h2><?php esc_html_e( 'Debug', 'is-this-prod' ); ?></h2>
					<table class="form-table" role="presentation">
						<?php do_settings_fields( self::PAGE_SLUG, 'is_this_prod_debug' ); ?>
					</table>
				</div>

				<?php
				/**
				 * Fires inside the main settings form immediately before the submit button.
				 */
				do_action( 'is_this_prod_before_submit_button' );
				?>

				<?php submit_button(); ?>
			</form>

			<?php
			if ( null !== $this->import_export ) {
				$this->import_export->render_box();
			}

			/**
			 * Fires after the default settings boxes on the Is This Prod? settings page.
			 */
			do_action( 'is_this_prod_after_settings_page' );
			?>
		</div>
		<?php
	}
}
