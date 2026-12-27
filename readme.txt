=== Is This Prod? ===
Contributors: web83info
Tags: environment indicator, staging, production, admin bar, environment
Requires at least: 5.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress environment indicator that displays a color-coded Local, Development, Staging, or Production badge in the admin bar and login screen.

== Description ==

**Is This Prod?** answers the question every WordPress developer and site manager asks before clicking "Update": *"Wait — is this production?"*

By displaying a customizable, color-coded badge in the WordPress admin bar and a banner on the login screen, it helps prevent accidental edits, plugin updates, or content deletions on live sites.

= Key Features =

* **Standard Environment Detection**: Uses WordPress's built-in `wp_get_environment_type()` (`WP_ENVIRONMENT_TYPE` constant) to detect **Local**, **Development**, **Staging**, and **Production**.
* **Independent Labels & Shared Colors**: Customize the text for the admin bar and the login screen independently for each environment, while sharing background and text colors via the native WordPress color picker.
* **Per-Environment Visibility**: Turn the admin bar badge or login screen banner on or off individually for each environment. On Production, the admin bar badge is enabled by default for administrators only so you immediately know you are on a live site, while the login screen banner stays hidden by default to keep client-facing login pages clean.
* **Role-Based Admin Bar Visibility**: Choose which roles can see the admin bar badge — Administrators only (default), Editors and above, Authors and above, or All logged-in users.
* **Hover Developer Info (Administrators Only)**: Hover over the admin bar badge to view `WP_ENVIRONMENT_TYPE`, Search Engine visibility (`blog_public`), `WP_DEBUG` / `WP_DEBUG_LOG` status, WordPress version, PHP version, active theme (with parent theme), and quick links to Plugin Settings and Site Health. Potential misconfigurations (such as `WP_DEBUG` enabled on Production or search engines discouraged on Production) are highlighted in a warning color.
* **Quick Environment Switcher**: Register a Base URL per environment to jump to the same page path and query string in another environment in a new tab. Base URLs are stored hex-encoded so deployment search-and-replace tools will not overwrite them.
* **Tabbed Settings UI & Live Preview**: Manage all environments cleanly under **Settings > Is This Prod?** with real-time previews of both the admin bar badge and login screen banner.
* **Debug Environment Override**: Temporarily force another environment from the settings screen to preview badges and banners without editing `wp-config.php`.
* **JSON Import & Export**: Transfer settings across sites via downloadable JSON files or copy-and-paste text. Debug overrides are automatically excluded for safety.
* **Clean Uninstall (Opt-In)**: Optionally remove all saved plugin settings from the database upon uninstallation (multisite-aware).

= Developer Filters =

Customize behavior from your theme or MU-plugin using the built-in filter hooks:

* `is_this_prod_environment_type` — Override the detected environment slug (e.g., detect by hostname).
* `is_this_prod_environment_config` — Modify the resolved label, colors, visibility, or CSS class.
* `is_this_prod_show_in_admin_bar` — Control whether the badge appears in the admin bar.
* `is_this_prod_show_on_login` — Control whether the banner appears on the login screen.
* `is_this_prod_show_dev_info` — Control who sees the hover developer info dropdown.
* `is_this_prod_dev_info_items` — Add, edit, or reorder items in the hover developer info dropdown.
* `is_this_prod_sensitive_query_params` — Extend or customize the list of sensitive query parameters stripped from environment switcher URLs.

== Installation ==

1. Upload the `is-this-prod` folder to the `/wp-content/plugins/` directory, or upload `is-this-prod.zip` via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Define `WP_ENVIRONMENT_TYPE` in your `wp-config.php` file:

`define( 'WP_ENVIRONMENT_TYPE', 'staging' ); // local, development, staging, or production`

4. Visit **Settings > Is This Prod?** to customize labels, colors, visibility, Base URLs, and import/export settings.

== Frequently Asked Questions ==

= How does the plugin detect the current environment? =

It uses WordPress's standard `wp_get_environment_type()` function, which reads the `WP_ENVIRONMENT_TYPE` constant in `wp-config.php`. If the constant is not defined, WordPress defaults to `production`. You can also override detection using the `is_this_prod_environment_type` filter.

= Why don't I see the badge? =

Check the following:

1. **User role**: By default, the admin bar badge is shown to **Administrators only**. If you are logged in as an Editor, Author, or another role, update **Admin Bar Visibility** under **Settings > Is This Prod? > General**.
2. **Production login screen**: When `WP_ENVIRONMENT_TYPE` is not defined in `wp-config.php`, WordPress defaults to `production`. On Production, the **admin bar badge** is shown to administrators by default, while the **login screen banner** is hidden by default so client-facing login pages remain clean. You can enable or disable either option anytime under the **Production** tab in **Settings > Is This Prod?**.
3. **Admin bar disabled**: Make sure the WordPress admin bar (Toolbar) is enabled in your user profile.

= Can I hide the badge on Production or show it only to administrators? =

Yes. On Production, the admin bar badge is visible to administrators only by default, and the login screen banner is hidden by default so clients logging into live sites are not shown environment notices. Each environment tab has independent checkboxes for **Show in Admin Bar** and **Show on Login Screen**, so you can also hide the Production admin bar badge completely if needed. Under **General**, you can choose which user roles see the admin bar badge (defaults to Administrators only). Technical details in the hover dropdown are always restricted to administrators by default.

= Why are Base URLs stored encoded? =

When deploying databases between environments with tools such as WP-CLI `search-replace` or migration plugins, plain-text URLs stored in `wp_options` are often rewritten unintentionally. Encoding Base URLs in the database protects your environment switcher links from being altered during deployments.

= Can I preview another environment without editing wp-config.php? =

Yes. Use the **Force Environment** option in the **Debug** section on the settings page to temporarily display another environment's badge and login banner. A warning notice is shown while the override is active so you will not forget to switch back to Auto-detect.

= Can I transfer my settings to another WordPress site? =

Yes. Use the **Import / Export** section at the bottom of the settings page to download a JSON file or copy the JSON text, then upload or paste it on another site.

= Will my settings be deleted when I uninstall the plugin? =

By default, your settings are preserved in case you reinstall the plugin. If you want all plugin data removed on uninstall, check **Delete all plugin settings when uninstalling this plugin** under **General** before deleting the plugin.

== Screenshots ==

1. Color-coded environment badge in the WordPress admin bar with hover developer details and quick environment switcher.
2. Environment banner displayed above the WordPress login form.
3. Tabbed settings page with real-time live preview for each environment.
4. General visibility, debug override, and JSON import/export settings.

== Changelog ==

= 1.0.6 =
* Security hardening: stripped sensitive query parameters (`_wpnonce`, `_wp_http_referer`, and password reset `key`) from environment switcher URLs so tokens are never carried over to another environment.
* Added the `is_this_prod_sensitive_query_params` filter to customize stripped query parameters.

= 1.0.5 =
* Changed the default on Production so the admin bar badge is visible to administrators out of the box, while keeping the login screen banner hidden by default for client-facing sites (existing saved settings are preserved).
* Added a "Why don't I see the badge?" FAQ entry and improved plugin directory tags and short description.

= 1.0.4 =
* Preserved the currently selected environment tab after saving settings.
* Improved contrast of the "Current" badge on the active environment tab.
* Added settings page action hooks (`is_this_prod_before_submit_button`, `is_this_prod_after_settings_page`) and core service getters for extensibility.

= 1.0.3 =
* Removed bundled translation files so translations can be managed and distributed automatically via translate.wordpress.org.

= 1.0.2 =
* Changed the default visibility on Production so the admin bar badge and login screen banner are hidden by default (can still be enabled anytime in the settings).

= 1.0.1 =
* Synced the admin bar live preview background and text colors on the settings page with the current user's WordPress admin color scheme.

= 1.0.0 =
* First stable release prepared for WordPress.org Plugin Directory submission.
* Expanded plugin documentation, FAQ, and screenshot descriptions in readme.txt.

= 0.2.1 =
* Fixed an issue where environment Base URLs were cleared during settings import due to double sanitization.
* Improved pasted JSON import handling to preserve special characters and percent-encoded URLs.

= 0.2.0 =
* Added JSON settings export (download file / copy to clipboard) and import (upload file / paste text).
* Added GitHub Actions workflow to attach an installable plugin ZIP on tagged releases.

= 0.1.0 =
* Initial release with environment detection, customizable admin bar badge and login banner, hover developer info, quick environment switcher, role-based visibility, debug override, tabbed settings UI with live preview, and opt-in clean uninstall.

== Upgrade Notice ==

= 1.0.0 =
First stable release with complete documentation and WordPress.org readiness.

= 0.2.1 =
Fixes an issue where Base URLs were not preserved when importing settings via JSON.
