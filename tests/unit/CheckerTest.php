<?php
/**
 * Tests for OATB_Checker.
 *
 * @package OpenAccessToolbar
 */

use PHPUnit\Framework\TestCase;

class CheckerTest extends TestCase {

	private function types( $html, $start = 1 ) {
		return array_column( OATB_Checker::check( $html, $start ), 'type' );
	}

	public function test_clean_content_has_no_issues() {
		$html = '<h2>Intro</h2><p>Hello <a href="/about">about us</a>.</p><figure><img src="/a.jpg" alt="A red bike"></figure>'
			. '<h3>Details</h3><label for="e">Email</label><input id="e" type="email"><button>Send</button>'
			. '<iframe src="https://www.youtube.com/embed/x" title="Video: tour"></iframe>';
		$this->assertSame( array(), OATB_Checker::check( $html ) );
	}

	public function test_empty_input_returns_nothing() {
		$this->assertSame( array(), OATB_Checker::check( "  \n " ) );
	}

	public function test_missing_alt_is_reported_with_file_name() {
		$issues = OATB_Checker::check( '<img src="https://example.com/wp-content/uploads/2026/10/photo.jpg?x=1">' );
		$this->assertSame( array( array( 'type' => 'img_alt', 'context' => 'photo.jpg' ) ), $issues );
	}

	public function test_empty_alt_is_decorative_not_an_issue() {
		$this->assertSame( array(), $this->types( '<img src="a.png" alt=""><img src="b.png" alt>' ) );
	}

	public function test_presentational_or_hidden_images_are_skipped() {
		$this->assertSame( array(), $this->types( '<img src="a.png" role="presentation"><img src="b.png" aria-hidden="true">' ) );
	}

	public function test_image_named_by_aria_label_is_fine() {
		$this->assertSame( array(), $this->types( '<img src="a.png" aria-label="Logo">' ) );
	}

	public function test_link_with_no_text_is_reported() {
		$issues = OATB_Checker::check( '<a href="https://example.com/x"><i class="icon-x"></i></a>' );
		$this->assertSame( array( array( 'type' => 'empty_link', 'context' => 'https://example.com/x' ) ), $issues );
	}

	public function test_link_with_only_nbsp_is_empty() {
		$this->assertSame( array( 'empty_link' ), $this->types( '<a href="/x">&nbsp; </a>' ) );
	}

	public function test_image_link_named_by_alt() {
		$this->assertSame( array(), $this->types( '<a href="/x"><img src="a.png" alt="Home"></a>' ) );
	}

	public function test_image_link_with_empty_alt_is_an_empty_link() {
		$this->assertSame( array( 'empty_link' ), $this->types( '<a href="/x"><img src="a.png" alt=""></a>' ) );
	}

	public function test_link_named_by_aria_label_or_svg_title() {
		$this->assertSame( array(), $this->types( '<a href="/x" aria-label="Facebook"><svg></svg></a>' ) );
		$this->assertSame( array(), $this->types( '<a href="/x"><svg><title>Facebook</title><path d=""/></svg></a>' ) );
		$this->assertSame( array(), $this->types( '<a href="/x"><svg aria-label="Facebook"></svg></a>' ) );
	}

	public function test_anchor_without_href_is_not_a_link() {
		$this->assertSame( array(), $this->types( '<a id="top"></a>' ) );
	}

	public function test_empty_button() {
		$this->assertSame( array( 'empty_button' ), $this->types( '<button class="close"><span class="x"></span></button>' ) );
		$this->assertSame( array(), $this->types( '<button aria-label="Close"><span class="x"></span></button>' ) );
	}

	public function test_heading_skip_from_title() {
		$issues = OATB_Checker::check( '<h3>Starts too deep</h3>' );
		$this->assertSame( 'heading_skip', $issues[0]['type'] );
		$this->assertSame( 'H1 followed by H3', $issues[0]['context'] );
	}

	public function test_heading_skip_inside_content_and_going_back_up_is_fine() {
		$this->assertSame( array( 'heading_skip' ), $this->types( '<h2>A</h2><h4>B</h4><h2>C</h2><h3>D</h3>' ) );
	}

	public function test_heading_start_zero_disables_title_assumption() {
		$this->assertSame( array(), $this->types( '<h3>Widget</h3>', 0 ) );
	}

	public function test_empty_heading() {
		$this->assertSame( array( 'empty_heading' ), $this->types( '<h2> </h2>' ) );
	}

	public function test_unlabelled_fields_are_reported() {
		$issues = OATB_Checker::check( '<input type="text" name="q" placeholder="Search"><select name="s"></select><textarea></textarea>' );
		$this->assertSame( array( 'form_label', 'form_label', 'form_label' ), array_column( $issues, 'type' ) );
		$this->assertSame( 'input[text] name="q" placeholder="Search"', $issues[0]['context'] );
	}

	public function test_field_labelled_by_wrapping_label_for_or_aria() {
		$html = '<label>Name <input type="text"></label>'
			. '<input id="later" type="text"><label for="later">Later label</label>'
			. '<input type="search" aria-label="Search">'
			. '<input type="hidden" name="h"><input type="submit" value="Go">';
		$this->assertSame( array(), $this->types( $html ) );
	}

	public function test_label_for_other_field_does_not_count() {
		$this->assertSame( array( 'form_label' ), $this->types( '<label for="a">A</label><input id="b">' ) );
	}

	public function test_iframe_without_title_reports_host() {
		$issues = OATB_Checker::check( '<iframe src="https://player.vimeo.com/video/1"></iframe>' );
		$this->assertSame( array( array( 'type' => 'iframe_title', 'context' => 'player.vimeo.com' ) ), $issues );
	}

	public function test_unclosed_link_is_still_judged() {
		$this->assertSame( array( 'empty_link' ), $this->types( '<p><a href="/x"></p>' ) );
	}

	public function test_text_inside_script_does_not_name_a_link() {
		$this->assertSame( array( 'empty_link' ), $this->types( '<a href="/x"><script>var a = "text";</script></a>' ) );
	}

	public function test_long_context_is_shortened() {
		$issues = OATB_Checker::check( '<a href="https://example.com/' . str_repeat( 'a', 200 ) . '"></a>' );
		$this->assertSame( 90, strlen( $issues[0]['context'] ) );
		$this->assertStringEndsWith( '...', $issues[0]['context'] );
	}

	public function test_every_type_has_label_why_fix_severity_and_wcag() {
		$severities = array_keys( OATB_Checker::severities() );
		foreach ( OATB_Checker::types() as $id => $type ) {
			$this->assertNotEmpty( $type['label'], $id );
			$this->assertNotEmpty( $type['why'], $id );
			$this->assertNotEmpty( $type['fix'], $id );
			$this->assertContains( $type['severity'], $severities, $id );
			$this->assertMatchesRegularExpression( '/^\d\.\d\.\d+$/', $type['wcag'], $id );
			$this->assertContains( $type['level'], array( 'A', 'AA' ), $id );
			$this->assertStringStartsWith( 'https://www.w3.org/WAI/WCAG22/Understanding/', OATB_Checker::wcag_url( $type ), $id );
		}
	}

	public function test_wcag_url_rejects_odd_slugs() {
		$this->assertSame( '', OATB_Checker::wcag_url( array( 'doc' => '../evil' ) ) );
		$this->assertSame( '', OATB_Checker::wcag_url( array() ) );
	}

	public function test_sort_by_severity() {
		$this->assertSame(
			array( 'img_alt', 'form_label', 'empty_link', 'heading_skip', 'vague_link' ),
			OATB_Checker::sort_by_severity( array( 'vague_link', 'heading_skip', 'empty_link', 'form_label', 'img_alt' ) )
		);
	}

	public function test_issue_types_filter_adds_a_type() {
		add_filter(
			'oatb_issue_types',
			static function ( $types ) {
				$types['addon_check'] = array(
					'label'    => 'Add-on',
					'fix'      => 'Fix it',
					'severity' => 'critical',
				);
				return $types;
			}
		);
		$this->assertArrayHasKey( 'addon_check', OATB_Checker::types() );
		$this->assertSame( array( 'addon_check', 'heading_skip' ), OATB_Checker::sort_by_severity( array( 'heading_skip', 'addon_check' ) ) );
		remove_all_filters( 'oatb_issue_types' );
	}

	public function test_vague_link_text() {
		$issues = OATB_Checker::check( '<p>Our prices: <a href="/pricing">Click here!</a></p>' );
		$this->assertSame( array( array( 'type' => 'vague_link', 'context' => '"click here" /pricing' ) ), $issues );
		$this->assertSame( array( 'vague_link' ), $this->types( '<a href="/x">Read <em>more</em></a>' ) );
	}

	public function test_descriptive_or_labelled_links_are_not_vague() {
		$html = '<a href="/a">Read more<span class="screen-reader-text"> about our prices</span></a>'
			. '<a href="/b" aria-label="Read more about the team">Read more</a>'
			. '<a href="/c">Here is our guide to accessible forms</a>';
		$this->assertSame( array(), $this->types( $html ) );
	}

	public function test_image_alt_counts_as_link_text() {
		$this->assertSame( array( 'vague_link' ), $this->types( '<a href="/x"><img src="a.png" alt="More"></a>' ) );
	}

	public function test_positive_tabindex() {
		$issues = OATB_Checker::check( '<div tabindex="3" id="promo">x</div><a href="/a" tabindex="0">A</a><span tabindex="-1">y</span>' );
		$this->assertSame( array( 'positive_tabindex' ), array_column( $issues, 'type' ) );
		$this->assertSame( 'div tabindex="3" id="promo"', $issues[0]['context'] );
	}

	public function test_autoplaying_media() {
		$this->assertSame( array( 'autoplay_media' ), $this->types( '<video src="/v/intro.mp4" autoplay></video>' ) );
		$this->assertSame( array( 'autoplay_media' ), $this->types( '<audio src="/a.mp3" autoplay></audio>' ) );
		$this->assertSame( array(), $this->types( '<video src="/v/bg.mp4" autoplay muted loop></video><video src="/v.mp4" controls></video>' ) );
	}

	public function test_tables_need_header_cells() {
		$this->assertSame( array( 'table_headers' ), $this->types( '<table class="prices"><tr><td>A</td><td>1</td></tr></table>' ) );
		$this->assertSame( array(), $this->types( '<table><thead><tr><th>Name</th></tr></thead><tr><td>A</td></tr></table>' ) );
		$this->assertSame( array(), $this->types( '<table role="presentation"><tr><td>Layout</td></tr></table>' ) );
	}

	public function test_nested_tables_are_judged_separately() {
		$html = '<table><tr><th>Outer</th></tr><tr><td><table><tr><td>inner</td></tr></table></td></tr></table>';
		$this->assertSame( array( 'table_headers' ), $this->types( $html ) );
	}

	public function test_unclosed_table_is_still_judged() {
		$this->assertSame( array( 'table_headers' ), $this->types( '<table><tr><td>A' ) );
	}
}
