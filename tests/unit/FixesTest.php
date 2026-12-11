<?php
/**
 * Tests for OATB_Fixes: the HTML changes behind the switch-on fixes.
 *
 * @package OpenAccessToolbar
 */

use PHPUnit\Framework\TestCase;

class FixesTest extends TestCase {

	const ALL = array( 'fix_lang', 'fix_zoom', 'fix_field_labels', 'fix_control_names' );

	private function page( $head, $body, $html_attrs = '' ) {
		return '<!doctype html><html' . $html_attrs . '><head><title>T</title>' . $head . '</head><body>' . $body . '</body></html>';
	}

	private function fix( $html, $fixes = self::ALL, $lang = 'en-US' ) {
		return OATB_Fixes::apply( $html, $fixes, $lang );
	}

	public function test_nothing_changes_without_fixes_or_without_an_html_tag() {
		$html = $this->page( '', '<a href="https://facebook.com/me"><i class="fa fa-facebook"></i></a>' );
		$this->assertSame( $html, OATB_Fixes::apply( $html, array(), 'en' ) );
		$fragment = '<a href="https://facebook.com/me"></a>';
		$this->assertSame( $fragment, $this->fix( $fragment ) );
	}

	public function test_a_page_with_nothing_to_fix_is_returned_unchanged() {
		$html = $this->page(
			'<meta name="viewport" content="width=device-width, initial-scale=1">',
			'<a href="/about">About</a><label for="e">Email</label><input id="e" type="email"><button>Send</button>',
			' lang="en-US"'
		);
		$this->assertSame( $html, $this->fix( $html ) );
	}

	public function test_adds_missing_language() {
		$this->assertStringContainsString( '<html lang="es-ES">', $this->fix( $this->page( '', '' ), array( 'fix_lang' ), 'es_ES' ) );
		$this->assertStringContainsString( '<html lang="fr" class="x">', $this->fix( $this->page( '', '', ' lang="" class="x"' ), array( 'fix_lang' ), 'fr' ) );
	}

	public function test_keeps_an_existing_language_and_ignores_a_bad_site_language() {
		$this->assertStringContainsString( '<html lang="de">', $this->fix( $this->page( '', '', ' lang="de"' ), array( 'fix_lang' ), 'en' ) );
		$this->assertStringContainsString( '<html>', $this->fix( $this->page( '', '' ), array( 'fix_lang' ), '"><script>' ) );
	}

	public function test_language_fix_off_leaves_it_missing() {
		$this->assertStringContainsString( '<html>', $this->fix( $this->page( '', '' ), array( 'fix_zoom' ) ) );
	}

	public function test_removes_zoom_blocking_from_the_viewport() {
		$out = $this->fix( $this->page( '<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">', '' ), array( 'fix_zoom' ) );
		$this->assertStringContainsString( '<meta name="viewport" content="width=device-width, initial-scale=1">', $out );
	}

	/**
	 * @dataProvider viewports
	 */
	public function test_viewport_content( $in, $out ) {
		$this->assertSame( $out, OATB_Fixes::viewport_content( $in ) );
		$this->assertTrue( OATB_Scanner::viewport_allows_zoom( OATB_Fixes::viewport_content( $in ) ) );
	}

	public function viewports() {
		return array(
			'already fine'     => array( 'width=device-width, initial-scale=1', 'width=device-width, initial-scale=1' ),
			'user-scalable=0'  => array( 'width=device-width,user-scalable=0', 'width=device-width' ),
			'low max scale'    => array( 'width=device-width; maximum-scale=1.0', 'width=device-width' ),
			'high max scale'   => array( 'width=device-width, maximum-scale=5', 'width=device-width, maximum-scale=5' ),
			'upper case'       => array( 'width=device-width, User-Scalable=NO', 'width=device-width' ),
			'keeps the others' => array( 'initial-scale=1, user-scalable=no, viewport-fit=cover', 'initial-scale=1, viewport-fit=cover' ),
		);
	}

	public function test_labels_fields_from_their_placeholder() {
		$out = $this->fix( $this->page( '', '<form><input type="email" name="e" placeholder="Your email"><textarea placeholder="Message"></textarea><input type="search" name="s"></form>' ) );
		$this->assertStringContainsString( '<input aria-label="Your email" type="email"', $out );
		$this->assertStringContainsString( '<textarea aria-label="Message"', $out );
		$this->assertStringContainsString( '<input aria-label="Search" type="search"', $out );
		$this->assertSame( array(), array_column( OATB_Checker::check( $out, 0 ), 'type' ), 'the checker no longer reports them' );
	}

	public function test_leaves_labelled_or_unknowable_fields_alone() {
		$body = '<label>Name <input type="text" placeholder="Jane"></label>'
			. '<input id="later" type="text" placeholder="City"><label for="later">City</label>'
			. '<input type="text" aria-label="Zip" placeholder="12345">'
			. '<input type="text" name="nothing">'
			. '<input type="submit" value="Go"><input type="hidden" placeholder="x">';
		$html = $this->page( '', $body, ' lang="en"' );
		$this->assertSame( $html, $this->fix( $html ) );
	}

	public function test_field_labels_fix_off_leaves_fields_alone() {
		$html = $this->page( '', '<input type="email" placeholder="Your email">', ' lang="en"' );
		$this->assertSame( $html, $this->fix( $html, array( 'fix_control_names' ) ) );
	}

	public function test_names_icon_links_from_their_address() {
		$body = '<a href="https://www.facebook.com/acme"><i class="icon"></i></a>'
			. '<a href="mailto:hi@example.com"><svg><path d=""/></svg></a>'
			. '<a href="tel:+15551234"><span class="ico"></span></a>'
			. '<a href="https://youtu.be/abc"></a>';
		$out  = $this->fix( $this->page( '', $body, ' lang="en"' ) );
		$this->assertStringContainsString( '<a aria-label="Facebook" href="https://www.facebook.com/acme">', $out );
		$this->assertStringContainsString( '<a aria-label="Email" href="mailto:hi@example.com">', $out );
		$this->assertStringContainsString( '<a aria-label="Phone" href="tel:+15551234">', $out );
		$this->assertStringContainsString( '<a aria-label="YouTube" href="https://youtu.be/abc">', $out );
	}

	public function test_names_icon_links_and_buttons_from_class_names() {
		$body = '<a href="/somewhere"><i class="fa-brands fa-instagram"></i></a>'
			. '<button class="menu-toggle"><span class="bars"></span></button>'
			. '<button><span class="dashicons dashicons-search"></span></button>'
			. '<a href="/me"><svg class="icon"><use href="#icon-linkedin"></use></svg></a>';
		$out  = $this->fix( $this->page( '', $body, ' lang="en"' ) );
		$this->assertStringContainsString( '<a aria-label="Instagram" href="/somewhere">', $out );
		$this->assertStringContainsString( '<button aria-label="Menu" class="menu-toggle">', $out );
		$this->assertStringContainsString( '<button aria-label="Search">', $out );
		$this->assertStringContainsString( '<a aria-label="LinkedIn" href="/me">', $out );
	}

	public function test_leaves_named_or_unknowable_links_alone() {
		$body = '<a href="https://facebook.com/acme">Find us on Facebook</a>'
			. '<a href="https://facebook.com/acme"><img src="f.png" alt="Facebook"></a>'
			. '<a href="https://facebook.com/acme" aria-label="Our page"><i></i></a>'
			. '<a href="https://facebook.com/acme"><svg><title>FB</title></svg></a>'
			. '<a href="/unknown"><i class="icon-x"></i></a>'
			. '<button class="close-ish"><span>Close</span></button>'
			. '<a name="anchor"></a>';
		$html = $this->page( '', $body, ' lang="en"' );
		$this->assertSame( $html, $this->fix( $html ) );
	}

	public function test_links_inside_svg_do_not_shift_the_count() {
		$body = '<svg><a href="/inside"><circle r="1"/></a></svg>'
			. '<a href="/text">Text</a>'
			. '<a href="https://github.com/acme"><i></i></a>';
		$out  = $this->fix( $this->page( '', $body, ' lang="en"' ) );
		$this->assertStringContainsString( '<a aria-label="GitHub" href="https://github.com/acme">', $out );
		$this->assertStringContainsString( '<a href="/text">Text</a>', $out );
		$this->assertStringContainsString( '<svg><a href="/inside">', $out );
	}

	public function test_control_names_fix_off_leaves_links_alone() {
		$html = $this->page( '', '<a href="https://facebook.com/acme"></a>', ' lang="en"' );
		$this->assertSame( $html, $this->fix( $html, array( 'fix_field_labels', 'fix_lang' ) ) );
	}

	public function test_link_label() {
		$this->assertSame( 'X (Twitter)', OATB_Fixes::link_label( 'https://x.com/acme' ) );
		$this->assertSame( 'WhatsApp', OATB_Fixes::link_label( 'https://wa.me/155512345' ) );
		$this->assertSame( '', OATB_Fixes::link_label( 'https://notfacebook.com/x' ), 'look-alike domains are not matched' );
		$this->assertSame( '', OATB_Fixes::link_label( '/relative' ) );
	}

	public function test_keyword_label() {
		$this->assertSame( 'Facebook', OATB_Fixes::keyword_label( 'fa fa-facebook-f' ) );
		$this->assertSame( 'Close', OATB_Fixes::keyword_label( 'modal__close' ) );
		$this->assertSame( '', OATB_Fixes::keyword_label( 'icon-x' ), '"x" is ambiguous' );
		$this->assertSame( '', OATB_Fixes::keyword_label( 'searchbar' ), 'only whole words count' );
	}

	public function test_keywords_filter() {
		add_filter(
			'oatb_fix_keywords',
			static function ( $words ) {
				$words['basket'] = 'Basket';
				return $words;
			}
		);
		$this->assertSame( 'Basket', OATB_Fixes::keyword_label( 'icon-basket' ) );
		remove_all_filters( 'oatb_fix_keywords' );
	}

	public function test_enabled_reads_the_settings() {
		$this->assertSame( array( 'fix_zoom', 'fix_control_names' ), OATB_Fixes::enabled( array( 'fix_zoom' => true, 'fix_lang' => false, 'fix_control_names' => true, 'skip_link' => true ) ) );
		$this->assertSame( array(), OATB_Fixes::enabled( OATB_Settings::defaults() ) );
	}

	public function test_sanitize_lang() {
		$this->assertSame( 'en-US', OATB_Fixes::sanitize_lang( 'en_US' ) );
		$this->assertSame( 'zh-Hant-TW', OATB_Fixes::sanitize_lang( 'zh-Hant-TW' ) );
		$this->assertSame( '', OATB_Fixes::sanitize_lang( 'en US' ) );
		$this->assertSame( '', OATB_Fixes::sanitize_lang( '' ) );
	}

	public function test_buffer_callback_passes_through_after_an_early_flush() {
		$fixes = new OATB_Fixes();
		$page  = $this->page( '', '' );
		$this->assertSame( 'partial', $fixes->filter_buffer( 'partial', PHP_OUTPUT_HANDLER_START | PHP_OUTPUT_HANDLER_FLUSH ) );
		$this->assertSame( $page, $fixes->filter_buffer( $page, PHP_OUTPUT_HANDLER_FINAL ), 'the rest of the page is not touched either' );
	}
}
