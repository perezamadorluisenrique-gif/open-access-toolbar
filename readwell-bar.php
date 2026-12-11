<?php
/**
 * Plugin Name:       Readwell Bar
 * Plugin URI:        https://github.com/perezamadorluisenrique-gif/open-access-toolbar
 * Description:       Accessibility checker with plain-language WCAG 2.2 results, real fixes you can switch on, a statement generator and an optional visitor toolbar. No account, no cloud, no tracking.
 * Version:           1.0.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Enrique
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       readwell-bar
 *
 * @package OpenAccessToolbar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OATB_VERSION', '1.0.1' );
define( 'OATB_FILE', __FILE__ );
define( 'OATB_DIR', plugin_dir_path( __FILE__ ) );
define( 'OATB_URL', plugin_dir_url( __FILE__ ) );

require_once OATB_DIR . 'includes/class-oatb-settings.php';
require_once OATB_DIR . 'includes/class-oatb-frontend.php';
require_once OATB_DIR . 'includes/class-oatb-checker.php';
require_once OATB_DIR . 'includes/class-oatb-scanner.php';
require_once OATB_DIR . 'includes/class-oatb-fixes.php';
require_once OATB_DIR . 'includes/class-oatb-statement.php';
require_once OATB_DIR . 'includes/class-oatb-admin.php';

register_activation_hook( __FILE__, array( 'OATB_Settings', 'activate' ) );

add_action(
	'plugins_loaded',
	static function () {
		if ( is_admin() ) {
			( new OATB_Admin() )->register();
		} else {
			( new OATB_Frontend() )->register();
			( new OATB_Fixes() )->register();
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=' . OATB_Admin::SETTINGS_PAGE ) ),
				esc_html__( 'Settings', 'readwell-bar' )
			),
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'tools.php?page=' . OATB_Admin::CHECK_PAGE ) ),
				esc_html__( 'Check', 'readwell-bar' )
			)
		);
		return $links;
	}
);
