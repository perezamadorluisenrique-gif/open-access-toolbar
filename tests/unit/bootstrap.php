<?php
/**
 * Unit test bootstrap: loads WordPress's HTML API from the johnpbloch/wordpress-core
 * dev dependency plus minimal stand-ins for the few WordPress functions the
 * checker and settings use, so their logic runs without a WordPress install.
 * The full plugin is exercised on a real WordPress by tests/e2e/smoke.mjs.
 *
 * @package OpenAccessToolbar
 */

define( 'ABSPATH', __DIR__ . '/' );

function __( $text ) {
	return $text;
}

function _doing_it_wrong( $function_name, $message ) {
	throw new RuntimeException( $function_name . ': ' . $message );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function absint( $value ) {
	return abs( (int) $value );
}

// What WP_HTML_Tag_Processor::set_attribute() calls; the fixes only set aria-label, lang and content.
function wp_has_noncharacters( $text ) {
	return 1 === preg_match( '/[\x{FDD0}-\x{FDEF}\x{FFFE}\x{FFFF}]/u', (string) $text );
}

function wp_kses_uri_attributes() {
	return array( 'action', 'archive', 'background', 'cite', 'classid', 'codebase', 'data', 'formaction', 'href', 'icon', 'longdesc', 'manifest', 'poster', 'profile', 'src', 'usemap', 'xmlns' );
}

// A tiny hook registry, enough to test the plugin's filters.
$GLOBALS['oatb_test_filters'] = array();

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['oatb_test_filters'][ $hook ][] = array( $callback, $args );
	return true;
}

function remove_all_filters( $hook ) {
	unset( $GLOBALS['oatb_test_filters'][ $hook ] );
	return true;
}

function apply_filters( $hook, $value, ...$args ) {
	foreach ( $GLOBALS['oatb_test_filters'][ $hook ] ?? array() as $filter ) {
		$value = call_user_func_array( $filter[0], array_slice( array_merge( array( $value ), $args ), 0, $filter[1] ) );
	}
	return $value;
}

function do_action( $hook, ...$args ) {
	foreach ( $GLOBALS['oatb_test_filters'][ $hook ] ?? array() as $filter ) {
		call_user_func_array( $filter[0], array_slice( $args, 0, $filter[1] ) );
	}
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function sanitize_text_field( $text ) {
	return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) );
}

function sanitize_textarea_field( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function sanitize_email( $email ) {
	$email = trim( (string) $email );
	return filter_var( $email, FILTER_VALIDATE_EMAIL ) ? $email : '';
}

// The HTML API decoder reads this table as a global, so declare it before loading it.
global $html5_named_character_references;
$oatb_core = dirname( __DIR__, 2 ) . '/vendor/johnpbloch/wordpress-core/wp-includes/';
require_once $oatb_core . 'class-wp-token-map.php';
foreach ( array( 'html5-named-character-references', 'class-wp-html-decoder', 'class-wp-html-attribute-token', 'class-wp-html-span', 'class-wp-html-text-replacement', 'class-wp-html-tag-processor' ) as $oatb_file ) {
	require_once $oatb_core . 'html-api/' . $oatb_file . '.php';
}

require_once dirname( __DIR__, 2 ) . '/includes/class-oatb-settings.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-oatb-checker.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-oatb-scanner.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-oatb-fixes.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-oatb-statement.php';
