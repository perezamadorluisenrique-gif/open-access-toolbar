<?php
/**
 * The plugin's single option: defaults, tool list and sanitizing.
 *
 * @package OpenAccessToolbar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings stored in the `oatb_settings` option.
 */
class OATB_Settings {

	const OPTION = 'oatb_settings';

	/**
	 * Toolbar positions the visitor button can take.
	 *
	 * @var string[]
	 */
	const POSITIONS = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );

	/**
	 * Button sizes.
	 *
	 * @var string[]
	 */
	const SIZES = array( 'small', 'medium', 'large' );

	/**
	 * Setting keys of the fixes the site owner can switch on (see self::fixes()).
	 *
	 * Kept untranslated so settings can be read before translations load.
	 *
	 * @var string[]
	 */
	const FIX_KEYS = array( 'skip_link', 'focus_outline', 'fix_lang', 'fix_zoom', 'fix_field_labels', 'fix_control_names' );

	/**
	 * Tools the visitor panel can show, keyed by id, with their labels.
	 *
	 * Keys are also the names the front-end script and stylesheet use.
	 *
	 * @return array<string,string>
	 */
	public static function tools() {
		return array(
			'text_size'       => __( 'Text size', 'readwell-bar' ),
			'line_height'     => __( 'Line height', 'readwell-bar' ),
			'letter_spacing'  => __( 'Letter spacing', 'readwell-bar' ),
			'readable_font'   => __( 'Readable font', 'readwell-bar' ),
			'contrast_dark'   => __( 'High contrast (dark)', 'readwell-bar' ),
			'contrast_light'  => __( 'High contrast (light)', 'readwell-bar' ),
			'grayscale'       => __( 'Grayscale', 'readwell-bar' ),
			'underline_links' => __( 'Underline links', 'readwell-bar' ),
			'highlight_focus' => __( 'Highlight focus', 'readwell-bar' ),
			'stop_animations' => __( 'Stop animations', 'readwell-bar' ),
			'big_cursor'      => __( 'Big cursor', 'readwell-bar' ),
			'reading_guide'   => __( 'Reading guide', 'readwell-bar' ),
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'           => true,
			'position'          => 'bottom-right',
			'color'             => '#1d4ed8',
			'size'              => 'medium',
			'tools'             => array_keys( self::tools() ),
			'hide_on_mobile'    => false,
			'skip_link'         => false,
			'focus_outline'     => false,
			'fix_lang'          => false,
			'fix_zoom'          => false,
			'fix_field_labels'  => false,
			'fix_control_names' => false,
			'statement_page'    => 0,
		);
	}

	/**
	 * Settings for a fresh install: the visitor toolbar starts switched off.
	 *
	 * Sites that already use the plugin keep the toolbar as they had it; only a
	 * site with no saved settings gets this on activation.
	 */
	public static function activate() {
		add_option( self::OPTION, array_merge( self::defaults(), array( 'enabled' => false ) ) );
	}

	/**
	 * Fixes the site owner can switch on, with their label and what each does.
	 *
	 * @return array<string,array{label:string,detail:string,wcag:string}>
	 */
	public static function fixes() {
		return array(
			'skip_link'         => array(
				'label'  => __( 'Add a "Skip to content" link if the theme has none', 'readwell-bar' ),
				'detail' => __( 'Keyboard users can jump past the menu straight to the content. Added only when the page has no skip link of its own.', 'readwell-bar' ),
				'wcag'   => '2.4.1',
			),
			'focus_outline'     => array(
				'label'  => __( 'Always show a visible outline on the focused link, button or field', 'readwell-bar' ),
				'detail' => __( 'Keyboard users can see where they are. Some themes hide the outline.', 'readwell-bar' ),
				'wcag'   => '2.4.7',
			),
			'fix_lang'          => array(
				'label'  => __( 'Add the page language if the theme leaves it out', 'readwell-bar' ),
				'detail' => __( 'Adds lang="..." to the <html> tag from your site language (Settings > General), so screen readers use the right voice.', 'readwell-bar' ),
				'wcag'   => '3.1.1',
			),
			'fix_zoom'          => array(
				'label'  => __( 'Let visitors zoom on phones', 'readwell-bar' ),
				'detail' => __( 'Removes user-scalable=no and a low maximum-scale from the theme\'s viewport tag, so visitors can pinch to zoom.', 'readwell-bar' ),
				'wcag'   => '1.4.4',
			),
			'fix_field_labels'  => array(
				'label'  => __( 'Name form fields that have no label, from their placeholder', 'readwell-bar' ),
				'detail' => __( 'A field with no label but with placeholder text (such as "Your email") gets that text as its accessible name. Fields with no placeholder are left as they are: add a real label to them.', 'readwell-bar' ),
				'wcag'   => '1.3.1',
			),
			'fix_control_names' => array(
				'label'  => __( 'Name icon links and buttons when it is clear what they are', 'readwell-bar' ),
				'detail' => __( 'A link or button with no text gets a name only when it can be told for sure: email and phone links, links to well-known sites (Facebook, YouTube...) and icons named in the theme\'s code (search, menu, close). Others are left as they are.', 'readwell-bar' ),
				'wcag'   => '2.4.4',
			),
		);
	}

	/**
	 * Current settings merged over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * Sanitizes a settings array (from the form or the database).
	 *
	 * Missing checkboxes mean "off"; missing other keys fall back to defaults.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = array();

		foreach ( array_merge( array( 'enabled', 'hide_on_mobile' ), self::FIX_KEYS ) as $key ) {
			$out[ $key ] = ! empty( $input[ $key ] );
		}

		$out['position'] = isset( $input['position'] ) && in_array( $input['position'], self::POSITIONS, true ) ? $input['position'] : $defaults['position'];
		$out['size']     = isset( $input['size'] ) && in_array( $input['size'], self::SIZES, true ) ? $input['size'] : $defaults['size'];

		$color        = isset( $input['color'] ) ? self::sanitize_hex( (string) $input['color'] ) : '';
		$out['color'] = '' !== $color ? $color : $defaults['color'];

		$tools        = isset( $input['tools'] ) && is_array( $input['tools'] ) ? $input['tools'] : array();
		$out['tools'] = array_values( array_intersect( array_keys( self::tools() ), array_map( 'strval', $tools ) ) );

		$out['statement_page'] = isset( $input['statement_page'] ) ? absint( $input['statement_page'] ) : 0;

		return $out;
	}

	/**
	 * Accepts #rgb or #rrggbb, returns lowercase #rrggbb or ''.
	 *
	 * @param string $color Color.
	 * @return string
	 */
	public static function sanitize_hex( $color ) {
		$color = strtolower( trim( $color ) );
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $color, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $color ) ? $color : '';
	}

	/**
	 * Black or white, whichever reads better on the given background (WCAG contrast ratio).
	 *
	 * @param string $hex Background as #rrggbb.
	 * @return string '#000000' or '#ffffff'.
	 */
	public static function text_color_for( $hex ) {
		$lum = self::luminance( $hex );
		// Contrast against white is 1.05 / (L + 0.05); against black (L + 0.05) / 0.05.
		return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / 0.05 ) ? '#ffffff' : '#000000';
	}

	/**
	 * WCAG contrast ratio between two #rrggbb colors.
	 *
	 * @param string $a First color.
	 * @param string $b Second color.
	 * @return float
	 */
	public static function contrast_ratio( $a, $b ) {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Relative luminance of a #rrggbb color (WCAG 2 definition).
	 *
	 * @param string $hex Color.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$hex = ltrim( self::sanitize_hex( $hex ), '#' );
		if ( '' === $hex ) {
			return 0.0;
		}
		$channels = array();
		foreach ( array( 0, 2, 4 ) as $offset ) {
			$c          = hexdec( substr( $hex, $offset, 2 ) ) / 255;
			$channels[] = $c <= 0.04045 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}
}
