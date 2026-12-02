=== Is This Prod? ===
Contributors: web83info
Tags: environment, staging, production, admin bar, login
Requires at least: 5.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Displays the current WordPress environment (Local, Development, Staging, Production) on the login screen and in the admin bar.

== Description ==

**Is This Prod?** helps you immediately recognize which WordPress environment you are working on by displaying a color-coded badge in the admin bar and a banner on the login screen.

It uses WordPress's built-in `wp_get_environment_type()` function (`WP_ENVIRONMENT_TYPE` constant) to detect:

* Local
* Development
* Staging
* Production

== Installation ==

1. Upload the `is-this-prod` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Define `WP_ENVIRONMENT_TYPE` in your `wp-config.php` (e.g., `define( 'WP_ENVIRONMENT_TYPE', 'staging' );`).

== Changelog ==

= 0.2.1 =
* Fixed an issue where environment Base URLs were cleared during settings import due to double sanitization.
* Improved pasted JSON import handling to preserve special characters and percent-encoded URLs.

= 0.2.0 =
* Added JSON settings export (download file / copy to clipboard) and import (upload file / paste text).
* Added GitHub Actions workflow to attach an installable plugin ZIP on tagged releases.

= 0.1.0 =
* Initial release.
