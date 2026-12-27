<?php
/**
 * Environment detection and metadata.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Environment
 */
class Environment {

	/**
	 * Fallback background color for unknown environment types.
	 */
	private const FALLBACK_BG_COLOR = '#646970';

	/**
	 * Fallback text color for unknown environment types.
	 */
	private const FALLBACK_TEXT_COLOR = '#ffffff';

	/**
	 * Encode a base URL as hex to prevent unintended search-and-replace during deployments.
	 *
	 * @param string $url Raw URL string.
	 * @return string Hex-encoded URL or empty string if invalid.
	 */
	public static function encode_url( string $url ): string {
		$clean = untrailingslashit( esc_url_raw( trim( $url ), array( 'http', 'https' ) ) );
		if ( '' === $clean ) {
			return '';
		}

		return bin2hex( $clean );
	}

	/**
	 * Decode a hex-encoded base URL back to a sanitized URL string.
	 *
	 * @param string $encoded Hex-encoded URL string.
	 * @return string Sanitized URL or empty string if invalid.
	 */
	public static function decode_url( string $encoded ): string {
		$encoded = trim( $encoded );
		if ( '' === $encoded || 0 !== strlen( $encoded ) % 2 || ! ctype_xdigit( $encoded ) ) {
			return '';
		}

		$decoded = hex2bin( $encoded );
		if ( false === $decoded ) {
			return '';
		}

		return untrailingslashit( esc_url_raw( $decoded, array( 'http', 'https' ) ) );
	}

	/**
	 * Get the decoded base URL configured for a given environment.
	 *
	 * @param string $env_key Environment key.
	 * @return string
	 */
	public function get_base_url( string $env_key ): string {
		$options = get_option( Settings::OPTION_NAME, array() );

		if (
			is_array( $options )
			&& isset( $options['environments'][ $env_key ]['base_url_encoded'] )
			&& is_string( $options['environments'][ $env_key ]['base_url_encoded'] )
		) {
			return self::decode_url( $options['environments'][ $env_key ]['base_url_encoded'] );
		}

		return '';
	}

	/**
	 * Get all configured environment switch targets (excluding the active environment).
	 *
	 * @param string $active_env Active environment key to exclude.
	 * @return array<string, array{type: string, label: string, url: string, bg_color: string}>
	 */
	public function get_switch_targets( string $active_env ): array {
		$options  = get_option( Settings::OPTION_NAME, array() );
		$defaults = $this->get_defaults();
		$targets  = array();

		foreach ( $defaults as $env_key => $default ) {
			if ( $env_key === $active_env ) {
				continue;
			}

			$url = $this->get_base_url( $env_key );
			if ( '' === $url ) {
				continue;
			}

			$saved = ( is_array( $options ) && isset( $options['environments'][ $env_key ] ) && is_array( $options['environments'][ $env_key ] ) )
				? $options['environments'][ $env_key ]
				: array();

			$label = $default['label'];
			if ( isset( $saved['admin_bar_label'] ) && is_string( $saved['admin_bar_label'] ) && '' !== trim( $saved['admin_bar_label'] ) ) {
				$label = trim( $saved['admin_bar_label'] );
			}

			$bg_color = $default['bg_color'];
			if ( isset( $saved['bg_color'] ) && is_string( $saved['bg_color'] ) ) {
				$valid_bg = sanitize_hex_color( $saved['bg_color'] );
				if ( is_string( $valid_bg ) && '' !== $valid_bg ) {
					$bg_color = $valid_bg;
				}
			}

			$targets[ $env_key ] = array(
				'type'     => $env_key,
				'label'    => $label,
				'url'      => $url,
				'bg_color' => $bg_color,
			);
		}

		return $targets;
	}

	/**
	 * Build a destination URL on another environment preserving the current path and query string.
	 *
	 * @param string $target_base_url Target environment base URL.
	 * @return string
	 */
	public function build_switch_url( string $target_base_url ): string {
		$target_base_url = untrailingslashit( esc_url_raw( $target_base_url, array( 'http', 'https' ) ) );
		if ( '' === $target_base_url ) {
			return '';
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
			: '/';

		$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path = untrailingslashit( $home_path );

		if ( '' !== $home_path && 0 === strpos( $request_uri, $home_path ) ) {
			$relative = substr( $request_uri, strlen( $home_path ) );
		} else {
			$relative = $request_uri;
		}

		if ( '' === $relative || '/' !== $relative[0] ) {
			$relative = '/' . ltrim( $relative, '/' );
		}

		return $target_base_url . $this->strip_sensitive_query_params( $relative );
	}

	/**
	 * Remove sensitive query parameters from a relative URL.
	 *
	 * Other parameters are preserved exactly as they appear, including
	 * their order, encoding, and any repeated or array-style names.
	 *
	 * @param string $relative Relative URL (path, optionally with a query string).
	 * @return string
	 */
	private function strip_sensitive_query_params( string $relative ): string {
		$query_pos = strpos( $relative, '?' );
		if ( false === $query_pos ) {
			return $relative;
		}

		$path  = substr( $relative, 0, $query_pos );
		$query = substr( $relative, $query_pos + 1 );
		if ( '' === $query ) {
			return $path;
		}

		/**
		 * Filter the query parameters removed from environment switch URLs.
		 *
		 * @param string[] $params Parameter names to remove.
		 */
		$sensitive = apply_filters(
			'is_this_prod_sensitive_query_params',
			array( '_wpnonce', '_wp_http_referer', 'key' )
		);
		if ( ! is_array( $sensitive ) || array() === $sensitive ) {
			return $relative;
		}

		$sensitive = array_map( 'strval', $sensitive );
		$kept      = array();

		foreach ( explode( '&', $query ) as $pair ) {
			$name = $pair;
			$eq   = strpos( $pair, '=' );
			if ( false !== $eq ) {
				$name = substr( $pair, 0, $eq );
			}

			// Compare the base name so array-style names (key[], key[x]) match too.
			$name    = urldecode( $name );
			$bracket = strpos( $name, '[' );
			if ( false !== $bracket ) {
				$name = substr( $name, 0, $bracket );
			}

			if ( ! in_array( $name, $sensitive, true ) ) {
				$kept[] = $pair;
			}
		}

		return array() === $kept ? $path : $path . '?' . implode( '&', $kept );
	}

	/**
	 * Get the actual WordPress environment type without debug override.
	 *
	 * @return string
	 */
	public function get_detected_type(): string {
		$type = function_exists( 'wp_get_environment_type' )
			? wp_get_environment_type()
			: 'production';

		return is_string( $type ) && '' !== $type ? sanitize_key( $type ) : 'production';
	}

	/**
	 * Get the forced environment type set for debugging, if any.
	 *
	 * @return string Environment type slug or empty string when disabled.
	 */
	public function get_forced_type(): string {
		$options = get_option( Settings::OPTION_NAME, array() );

		if (
			! is_array( $options )
			|| ! isset( $options['debug_force_environment'] )
			|| ! is_string( $options['debug_force_environment'] )
		) {
			return '';
		}

		$forced = sanitize_key( $options['debug_force_environment'] );
		if ( '' === $forced ) {
			return '';
		}

		$allowed = array_keys( $this->get_defaults() );

		return in_array( $forced, $allowed, true ) ? $forced : '';
	}

	/**
	 * Whether a debug environment override is currently active.
	 *
	 * @return bool
	 */
	public function is_forced(): bool {
		return '' !== $this->get_forced_type();
	}

	/**
	 * Get the active WordPress environment type (respecting debug override).
	 *
	 * @return string One of 'local', 'development', 'staging', 'production', or a custom value.
	 */
	public function get_type(): string {
		$forced = $this->get_forced_type();
		$type   = '' !== $forced ? $forced : $this->get_detected_type();

		/**
		 * Filter the detected environment type.
		 *
		 * @param string $type Environment type slug.
		 */
		$filtered = apply_filters( 'is_this_prod_environment_type', $type );

		return is_string( $filtered ) && '' !== $filtered ? sanitize_key( $filtered ) : 'production';
	}

	/**
	 * Get default display settings for standard WordPress environment types.
	 *
	 * @return array<string, array{label: string, bg_color: string, text_color: string, show_admin_bar: bool, show_login: bool}>
	 */
	public function get_defaults(): array {
		return array(
			'local'       => array(
				'label'          => __( 'Local', 'is-this-prod' ),
				'bg_color'       => '#2271b1',
				'text_color'     => '#ffffff',
				'show_admin_bar' => true,
				'show_login'     => true,
			),
			'development' => array(
				'label'          => __( 'Development', 'is-this-prod' ),
				'bg_color'       => '#008a20',
				'text_color'     => '#ffffff',
				'show_admin_bar' => true,
				'show_login'     => true,
			),
			'staging'     => array(
				'label'          => __( 'Staging', 'is-this-prod' ),
				'bg_color'       => '#d97706',
				'text_color'     => '#ffffff',
				'show_admin_bar' => true,
				'show_login'     => true,
			),
			'production'  => array(
				'label'          => __( 'Production', 'is-this-prod' ),
				'bg_color'       => '#d63638',
				'text_color'     => '#ffffff',
				'show_admin_bar' => true,
				'show_login'     => false,
			),
		);
	}

	/**
	 * Get display configuration for the current environment.
	 *
	 * @return array{
	 *     type: string,
	 *     label: string,
	 *     admin_bar_label: string,
	 *     login_label: string,
	 *     bg_color: string,
	 *     text_color: string,
	 *     show_admin_bar: bool,
	 *     show_login: bool,
	 *     css_class: string
	 * }
	 */
	public function get_config(): array {
		$type     = $this->get_type();
		$defaults = $this->get_defaults();

		$default_label      = $defaults[ $type ]['label'] ?? ucfirst( $type );
		$default_bg_color   = $defaults[ $type ]['bg_color'] ?? self::FALLBACK_BG_COLOR;
		$default_text_color = $defaults[ $type ]['text_color'] ?? self::FALLBACK_TEXT_COLOR;
		$show_admin_bar     = $defaults[ $type ]['show_admin_bar'] ?? true;
		$show_login         = $defaults[ $type ]['show_login'] ?? true;

		$admin_bar_label = $default_label;
		$login_label     = $default_label;
		$bg_color        = $default_bg_color;
		$text_color      = $default_text_color;

		$options = get_option( Settings::OPTION_NAME, array() );
		$saved   = ( is_array( $options ) && isset( $options['environments'][ $type ] ) && is_array( $options['environments'][ $type ] ) )
			? $options['environments'][ $type ]
			: array();

		if ( array_key_exists( 'show_admin_bar', $saved ) ) {
			$show_admin_bar = (bool) $saved['show_admin_bar'];
		}

		if ( array_key_exists( 'show_login', $saved ) ) {
			$show_login = (bool) $saved['show_login'];
		}

		if ( isset( $saved['admin_bar_label'] ) && is_string( $saved['admin_bar_label'] ) && '' !== trim( $saved['admin_bar_label'] ) ) {
			$admin_bar_label = trim( $saved['admin_bar_label'] );
		}

		if ( isset( $saved['login_label'] ) && is_string( $saved['login_label'] ) && '' !== trim( $saved['login_label'] ) ) {
			$login_label = trim( $saved['login_label'] );
		}

		if ( isset( $saved['bg_color'] ) && is_string( $saved['bg_color'] ) ) {
			$valid_bg = sanitize_hex_color( $saved['bg_color'] );
			if ( is_string( $valid_bg ) && '' !== $valid_bg ) {
				$bg_color = $valid_bg;
			}
		}

		if ( isset( $saved['text_color'] ) && is_string( $saved['text_color'] ) ) {
			$valid_text = sanitize_hex_color( $saved['text_color'] );
			if ( is_string( $valid_text ) && '' !== $valid_text ) {
				$text_color = $valid_text;
			}
		}

		$config = array(
			'type'            => $type,
			'detected_type'   => $this->get_detected_type(),
			'is_forced'       => $this->is_forced(),
			'label'           => $default_label,
			'admin_bar_label' => $admin_bar_label,
			'login_label'     => $login_label,
			'bg_color'        => $bg_color,
			'text_color'      => $text_color,
			'show_admin_bar'  => $show_admin_bar,
			'show_login'      => $show_login,
			'css_class'       => 'is-this-prod--' . sanitize_html_class( $type ),
		);

		/**
		 * Filter the environment display configuration.
		 *
		 * @param array{
		 *     type: string,
		 *     label: string,
		 *     admin_bar_label: string,
		 *     login_label: string,
		 *     bg_color: string,
		 *     text_color: string,
		 *     show_admin_bar: bool,
		 *     show_login: bool,
		 *     css_class: string
		 * }      $config Environment config.
		 * @param string $type   Environment type slug.
		 */
		return apply_filters( 'is_this_prod_environment_config', $config, $type );
	}
}
