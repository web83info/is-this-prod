<?php
/**
 * Admin bar indicator.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Bar
 */
class Admin_Bar {

	/**
	 * Environment service.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Constructor.
	 *
	 * @param Environment $environment Environment service.
	 */
	public function __construct( Environment $environment ) {
		$this->environment = $environment;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_bar_menu', array( $this, 'add_node' ), 100 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Whether the current user has permission to view the admin bar badge.
	 *
	 * @return bool
	 */
	private function current_user_can_view(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$visibility = Settings::get_admin_bar_visibility();

		switch ( $visibility ) {
			case 'all':
				return true;
			case 'author':
				return current_user_can( 'publish_posts' );
			case 'editor':
				return current_user_can( 'edit_others_posts' );
			case 'administrator':
			default:
				return current_user_can( 'manage_options' );
		}
	}

	/**
	 * Whether the indicator should be displayed in the admin bar.
	 *
	 * @return bool
	 */
	private function should_display(): bool {
		$config = $this->environment->get_config();
		$show   = is_admin_bar_showing()
			&& ! empty( $config['show_admin_bar'] )
			&& $this->current_user_can_view();

		/**
		 * Filter whether to show the environment indicator in the admin bar.
		 *
		 * @param bool $show Whether to display the indicator.
		 */
		return (bool) apply_filters( 'is_this_prod_show_in_admin_bar', $show );
	}

	/**
	 * Whether development details should be shown in the hover dropdown.
	 *
	 * @return bool
	 */
	private function should_display_dev_info(): bool {
		/**
		 * Filter whether to show development details on hover.
		 *
		 * Restricted to administrators (`manage_options`) by default.
		 *
		 * @param bool $show Whether to display development info.
		 */
		return (bool) apply_filters( 'is_this_prod_show_dev_info', current_user_can( 'manage_options' ) );
	}

	/**
	 * Add the environment node and hover submenu to the admin bar.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_node( \WP_Admin_Bar $wp_admin_bar ): void {
		if ( ! $this->should_display() ) {
			return;
		}

		$config        = $this->environment->get_config();
		$show_dev_info = $this->should_display_dev_info();

		$node_args = array(
			'id'    => 'is-this-prod',
			'title' => sprintf(
				'<span class="is-this-prod-badge %s">%s</span>',
				esc_attr( $config['css_class'] ),
				esc_html( $config['admin_bar_label'] )
			),
			'meta'  => array(
				'class' => 'is-this-prod-node',
				'title' => sprintf(
					/* translators: %s: Environment label. */
					__( 'Current environment: %s', 'is-this-prod' ),
					$config['admin_bar_label']
				),
			),
		);

		if ( current_user_can( 'manage_options' ) ) {
			$node_args['href'] = admin_url( 'options-general.php?page=' . Settings::PAGE_SLUG );
		}

		$wp_admin_bar->add_node( $node_args );

		if ( $show_dev_info ) {
			$this->add_dev_info_nodes( $wp_admin_bar, $config );
		}
	}

	/**
	 * Build development info items for the hover dropdown.
	 *
	 * @param array<string, mixed> $config Current environment config.
	 * @return array<int, array{id: string, label: string, value: string, status: string}>
	 */
	private function get_dev_info_items( array $config ): array {
		$env_type  = (string) ( $config['type'] ?? 'production' );
		$is_forced = ! empty( $config['is_forced'] );
		$is_prod   = ( 'production' === $env_type );

		$env_value = $is_forced
			/* translators: %s: Forced environment type slug. */
			? sprintf( __( '%s (Forced)', 'is-this-prod' ), $env_type )
			: $env_type;
		$env_status = $is_forced ? 'warn' : 'neutral';

		// Search engine visibility.
		$is_public     = '0' !== (string) get_option( 'blog_public', '1' );
		$search_value  = $is_public
			? __( 'Indexed', 'is-this-prod' )
			: __( 'Discouraged', 'is-this-prod' );
		$search_status = ( $is_prod === $is_public ) ? 'ok' : 'warn';

		// WP_DEBUG status.
		$debug_on    = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$debug_log   = defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;
		$debug_value = $debug_on ? __( 'ON', 'is-this-prod' ) : __( 'OFF', 'is-this-prod' );
		if ( $debug_on && $debug_log ) {
			$debug_value = __( 'ON (Log)', 'is-this-prod' );
		}
		$debug_status = ( $is_prod && $debug_on ) ? 'warn' : ( $debug_on ? 'info' : 'neutral' );

		// Active theme (with parent theme if child theme is active).
		$theme       = wp_get_theme();
		$theme_value = $theme->get( 'Name' );
		if ( $theme->parent() ) {
			$theme_value = sprintf(
				'%1$s (%2$s)',
				$theme_value,
				$theme->parent()->get( 'Name' )
			);
		}

		$items = array(
			array(
				'id'     => 'env-type',
				'label'  => __( 'Environment', 'is-this-prod' ),
				'value'  => $env_value,
				'status' => $env_status,
			),
			array(
				'id'     => 'search-engine',
				'label'  => __( 'Search Engines', 'is-this-prod' ),
				'value'  => $search_value,
				'status' => $search_status,
			),
			array(
				'id'     => 'wp-debug',
				'label'  => 'WP_DEBUG',
				'value'  => $debug_value,
				'status' => $debug_status,
			),
			array(
				'id'     => 'wp-version',
				'label'  => __( 'WordPress', 'is-this-prod' ),
				'value'  => get_bloginfo( 'version' ),
				'status' => 'neutral',
			),
			array(
				'id'     => 'php-version',
				'label'  => 'PHP',
				'value'  => PHP_VERSION,
				'status' => 'neutral',
			),
			array(
				'id'     => 'active-theme',
				'label'  => __( 'Theme', 'is-this-prod' ),
				'value'  => $theme_value,
				'status' => 'neutral',
			),
		);

		/**
		 * Filter the development info items displayed in the admin bar dropdown.
		 *
		 * @param array<int, array{id: string, label: string, value: string, status: string}> $items  Info items.
		 * @param array<string, mixed>                                                        $config Environment config.
		 */
		return apply_filters( 'is_this_prod_dev_info_items', $items, $config );
	}

	/**
	 * Add development info and quick links as submenu nodes.
	 *
	 * @param \WP_Admin_Bar        $wp_admin_bar Admin bar instance.
	 * @param array<string, mixed> $config       Current environment config.
	 * @return void
	 */
	private function add_dev_info_nodes( \WP_Admin_Bar $wp_admin_bar, array $config ): void {
		foreach ( $this->get_dev_info_items( $config ) as $item ) {
			$status       = isset( $item['status'] ) ? sanitize_html_class( (string) $item['status'] ) : 'neutral';
			$status_class = 'is-this-prod-info-value--' . $status;

			$wp_admin_bar->add_node(
				array(
					'id'     => 'is-this-prod-info-' . sanitize_key( (string) $item['id'] ),
					'parent' => 'is-this-prod',
					'title'  => sprintf(
						'<span class="is-this-prod-info-row"><span class="is-this-prod-info-label">%1$s</span><span class="is-this-prod-info-value %2$s">%3$s</span></span>',
						esc_html( (string) $item['label'] ),
						esc_attr( $status_class ),
						esc_html( (string) $item['value'] )
					),
					'meta'   => array(
						'class' => 'is-this-prod-info-item',
					),
				)
			);
		}

		$active_env     = (string) ( $config['type'] ?? 'production' );
		$switch_targets = $this->environment->get_switch_targets( $active_env );

		if ( ! empty( $switch_targets ) ) {
			$is_first = true;
			foreach ( $switch_targets as $target ) {
				$switch_url = $this->environment->build_switch_url( $target['url'] );
				if ( '' === $switch_url ) {
					continue;
				}

				$item_class = 'is-this-prod-switch-link';
				if ( $is_first ) {
					$item_class .= ' is-this-prod-switch-link--first';
					$is_first    = false;
				}

				$wp_admin_bar->add_node(
					array(
						'id'     => 'is-this-prod-switch-' . sanitize_key( $target['type'] ),
						'parent' => 'is-this-prod',
						'title'  => sprintf(
							'<span class="is-this-prod-switch-row"><span class="is-this-prod-switch-dot is-this-prod-switch-dot--%1$s" aria-hidden="true"></span><span>%2$s</span></span>',
							esc_attr( sanitize_html_class( $target['type'] ) ),
							esc_html(
								sprintf(
									/* translators: %s: Target environment label. */
									__( 'Open in %s', 'is-this-prod' ),
									$target['label']
								)
							)
						),
						'href'   => esc_url( $switch_url ),
						'meta'   => array(
							'class'  => $item_class,
							'target' => '_blank',
							'rel'    => 'noopener noreferrer',
							'title'  => $switch_url,
						),
					)
				);
			}
		}

		if ( current_user_can( 'manage_options' ) ) {
			$wp_admin_bar->add_node(
				array(
					'id'     => 'is-this-prod-link-settings',
					'parent' => 'is-this-prod',
					'title'  => esc_html__( 'Plugin Settings', 'is-this-prod' ),
					'href'   => admin_url( 'options-general.php?page=' . Settings::PAGE_SLUG ),
					'meta'   => array(
						'class' => 'is-this-prod-quick-link is-this-prod-quick-link--first',
					),
				)
			);

			$wp_admin_bar->add_node(
				array(
					'id'     => 'is-this-prod-link-site-health',
					'parent' => 'is-this-prod',
					'title'  => esc_html__( 'Site Health', 'is-this-prod' ),
					'href'   => admin_url( 'site-health.php' ),
					'meta'   => array(
						'class' => 'is-this-prod-quick-link',
					),
				)
			);
		}
	}

	/**
	 * Enqueue admin bar styles.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->should_display() ) {
			return;
		}

		wp_enqueue_style(
			'is-this-prod-admin-bar',
			IS_THIS_PROD_URL . 'assets/css/admin-bar.css',
			array(),
			IS_THIS_PROD_VERSION
		);

		$config    = $this->environment->get_config();
		$css_rules = array(
			sprintf(
				'#wpadminbar .is-this-prod-badge { background-color: %1$s; color: %2$s; }',
				esc_attr( $config['bg_color'] ),
				esc_attr( $config['text_color'] )
			),
		);

		if ( $this->should_display_dev_info() ) {
			$active_env = (string) ( $config['type'] ?? 'production' );
			foreach ( $this->environment->get_switch_targets( $active_env ) as $target ) {
				$css_rules[] = sprintf(
					'#wpadminbar .is-this-prod-switch-dot--%1$s { background-color: %2$s; }',
					esc_attr( sanitize_html_class( $target['type'] ) ),
					esc_attr( $target['bg_color'] )
				);
			}
		}

		wp_add_inline_style( 'is-this-prod-admin-bar', implode( "\n", $css_rules ) );
	}
}
