<?php
/**
 * Main plugin bootstrap class.
 *
 * @package IsThisProd
 */

namespace IsThisProd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Environment service.
	 *
	 * @var Environment
	 */
	private Environment $environment;

	/**
	 * Admin bar handler.
	 *
	 * @var Admin_Bar
	 */
	private Admin_Bar $admin_bar;

	/**
	 * Login screen handler.
	 *
	 * @var Login_Screen
	 */
	private Login_Screen $login_screen;

	/**
	 * Settings handler.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Whether the plugin has been initialized.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Get the singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->environment  = new Environment();
		$this->settings     = new Settings( $this->environment );
		$this->admin_bar    = new Admin_Bar( $this->environment );
		$this->login_screen = new Login_Screen( $this->environment );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		$this->settings->register();
		$this->admin_bar->register();
		$this->login_screen->register();

		$this->initialized = true;
	}

	/**
	 * Get the Environment instance.
	 *
	 * @return Environment
	 */
	public function get_environment(): Environment {
		return $this->environment;
	}
}
