# Is This Prod?

A WordPress plugin that displays the current environment (**Local**, **Development**, **Staging**, **Production**) on the login screen and in the WP admin bar to prevent accidental edits on production sites.

## Features

- **Environment Detection**: Uses WordPress's built-in `wp_get_environment_type()` (`WP_ENVIRONMENT_TYPE`).
- **Admin Bar Badge & Login Screen Banner**:
  - Independent custom text for the admin bar and login screen per environment.
  - Shared background and text colors per environment (with `wp-color-picker`).
  - Per-environment display toggles (e.g., hide the badge on Production).
- **Hover Developer Info (Administrators only)**:
  - Displays `WP_ENVIRONMENT_TYPE`, search engine visibility (`blog_public`), `WP_DEBUG` status, WordPress/PHP versions, and active theme.
  - Highlights potential misconfigurations (e.g., `WP_DEBUG` enabled on Production, search engines discouraged on Production).
- **Quick Environment Switcher**:
  - Register a Base URL per environment to jump to the same page path in another environment in a new tab.
  - Base URLs are stored hex-encoded so deployment search-and-replace tools will not overwrite them.
- **Role-Based Admin Bar Visibility**: Choose between Administrators only (default), Editors and above, Authors and above, or All logged-in users.
- **Settings Page with Tabbed UI & Live Preview**: Located under **Settings → Is This Prod?**.
- **Debug Environment Override**: Temporarily force another environment to preview badges and banners without editing `wp-config.php`.
- **Clean Uninstall**: Opt-in option to delete all plugin settings upon uninstall (multisite-aware).
- **WordPress Coding Standards (WPCS)**: Verified with `phpcs --standard=WordPress`.

## Requirements

- WordPress 5.5 or higher
- PHP 7.4 or higher

## Configuration

Define `WP_ENVIRONMENT_TYPE` in `wp-config.php`:

```php
define( 'WP_ENVIRONMENT_TYPE', 'local' );       // local, development, staging, or production
```

## Documentation

- [Japanese Specification (`docs/SPEC.md`)](docs/SPEC.md)
- [Changelog (`CHANGELOG.md`)](CHANGELOG.md)
- [WordPress.org Readme (`readme.txt`)](readme.txt)

## License

GPL-2.0-or-later
