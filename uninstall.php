<?php
/**
 * Uninstall handler for Is This Prod?.
 *
 * Deletes saved plugin settings only if the user opted in via the settings page.
 *
 * @package IsThisProd
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin options for the current site if opted in.
 *
 * @return void
 */
function is_this_prod_uninstall_current_site(): void {
	$option_name = 'is_this_prod_settings';
	$options     = get_option( $option_name, array() );

	if ( is_array( $options ) && ! empty( $options['delete_data_on_uninstall'] ) ) {
		delete_option( $option_name );
	}
}

/**
 * Run uninstall cleanup across single-site or multisite installations.
 *
 * @return void
 */
function is_this_prod_uninstall(): void {
	if ( is_multisite() ) {
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			is_this_prod_uninstall_current_site();
			restore_current_blog();
		}
	} else {
		is_this_prod_uninstall_current_site();
	}
}

is_this_prod_uninstall();
