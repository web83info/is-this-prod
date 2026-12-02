<?php
/**
 * Login screen indicator.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Login_Screen
 */
class Login_Screen {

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
		add_filter( 'login_message', array( $this, 'render_banner' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Whether the indicator should be displayed on the login screen.
	 *
	 * @return bool
	 */
	private function should_display(): bool {
		$config = $this->environment->get_config();
		$show   = ! empty( $config['show_login'] );

		/**
		 * Filter whether to show the environment indicator on the login screen.
		 *
		 * @param bool $show Whether to display the indicator.
		 */
		return (bool) apply_filters( 'is_this_prod_show_on_login', $show );
	}

	/**
	 * Render the environment banner above the login form.
	 *
	 * @param string $message Existing login message HTML.
	 * @return string
	 */
	public function render_banner( string $message ): string {
		if ( ! $this->should_display() ) {
			return $message;
		}

		$config = $this->environment->get_config();

		$banner = sprintf(
			'<div class="is-this-prod-login-banner %s" role="status"><span class="is-this-prod-login-label">%s</span></div>',
			esc_attr( $config['css_class'] ),
			esc_html( $config['login_label'] )
		);

		return $banner . $message;
	}

	/**
	 * Enqueue login screen styles.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		if ( ! $this->should_display() ) {
			return;
		}

		wp_enqueue_style(
			'is-this-prod-login',
			IS_THIS_PROD_URL . 'assets/css/login.css',
			array(),
			IS_THIS_PROD_VERSION
		);

		$config     = $this->environment->get_config();
		$inline_css = sprintf(
			'.is-this-prod-login-banner { background-color: %1$s; color: %2$s; }',
			esc_attr( $config['bg_color'] ),
			esc_attr( $config['text_color'] )
		);

		wp_add_inline_style( 'is-this-prod-login', $inline_css );
	}
}
