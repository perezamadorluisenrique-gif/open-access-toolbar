<?php
/**
 * Tests for OATB_Statement: the accessibility statement generator.
 *
 * @package OpenAccessToolbar
 */

use PHPUnit\Framework\TestCase;

class StatementTest extends TestCase {

	private function headings( $content ) {
		preg_match_all( '#<h2 class="wp-block-heading">(.*?)</h2>#', $content, $m );
		return $m[1];
	}

	public function test_sanitize_drops_unknown_choices_and_bad_email() {
		$out = OATB_Statement::sanitize(
			array(
				'org'      => " Acme <b>Shop</b>\n",
				'email'    => 'not an email',
				'standard' => 'wcag30',
				'status'   => 'compliant',
				'region'   => 'mars',
				'method'   => array( 'x' ),
				'evil'     => 'dropped',
			)
		);
		$this->assertSame( 'Acme Shop', $out['org'] );
		$this->assertSame( '', $out['email'] );
		$this->assertSame( 'wcag22aa', $out['standard'] );
		$this->assertSame( 'partial', $out['status'], 'the default status never claims full conformance' );
		$this->assertSame( 'other', $out['region'] );
		$this->assertSame( 'self', $out['method'] );
		$this->assertArrayNotHasKey( 'evil', $out );
	}

	public function test_default_statement_has_the_core_sections_and_placeholders() {
		$content = OATB_Statement::content( OATB_Statement::defaults(), 'December 11, 2026' );
		$this->assertSame(
			array( 'Our commitment', 'Conformance status', 'What we have done', 'Known limitations', 'How we assessed this website', 'Feedback and contact', 'Date of this statement' ),
			$this->headings( $content )
		);
		$this->assertStringContainsString( '[Your organization]', $content );
		$this->assertStringContainsString( '[Add an email address, phone number or contact page link.]', $content );
		$this->assertStringContainsString( 'partially conforms to WCAG 2.2 level AA', $content );
		$this->assertStringContainsString( 'December 11, 2026', $content );
		$this->assertStringContainsString( '<!-- wp:paragraph -->', $content );
	}

	public function test_eu_statement_adds_the_eaa_and_the_complaint_route() {
		$content = OATB_Statement::content(
			array(
				'org'       => 'Acme',
				'region'    => 'eu',
				'standard'  => 'wcag21aa',
				'authority' => 'Agency X',
			),
			'today'
		);
		$this->assertContains( 'If you are not satisfied with our answer', $this->headings( $content ) );
		$this->assertStringContainsString( 'European Accessibility Act', $content );
		$this->assertStringContainsString( 'EN 301 549', $content );
		$this->assertStringContainsString( 'Agency X', $content );
		$this->assertStringContainsString( 'WCAG 2.1 level AA', $content );
		$this->assertStringNotContainsString( 'Americans with Disabilities Act', $content );
	}

	public function test_us_statement_mentions_the_ada_without_a_complaint_section() {
		$content = OATB_Statement::content( array( 'region' => 'us' ), 'today' );
		$this->assertStringContainsString( 'Americans with Disabilities Act', $content );
		$this->assertNotContains( 'If you are not satisfied with our answer', $this->headings( $content ) );
	}

	public function test_contact_details_and_lists_are_used() {
		$content = OATB_Statement::content(
			array(
				'email'         => 'a11y@example.com',
				'phone'         => '+1 555 0100',
				'response_time' => '5 business days',
				'limitations'   => "Old PDFs\n\nMap embed",
			),
			'today'
		);
		$this->assertStringContainsString( 'Email: a11y@example.com · Phone: +1 555 0100', $content );
		$this->assertStringContainsString( 'We aim to reply within 5 business days.', $content );
		$this->assertStringContainsString( '<p>Old PDFs</p>', $content );
		$this->assertStringContainsString( '<p>Map embed</p>', $content );
	}

	public function test_user_text_is_escaped() {
		$content = OATB_Statement::content( array( 'org' => 'Tom & Jerry' ), 'today' );
		$this->assertStringContainsString( 'Tom &amp; Jerry', $content );
	}

	public function test_no_status_claims_legal_compliance() {
		foreach ( array_keys( OATB_Statement::statuses() ) as $status ) {
			foreach ( array_keys( OATB_Statement::regions() ) as $region ) {
				$content = OATB_Statement::content(
					array(
						'status' => $status,
						'region' => $region,
					),
					'today'
				);
				$this->assertDoesNotMatchRegularExpression( '/\bcomplian(t|ce)\b/i', $content, "$status/$region" );
			}
		}
	}

	public function test_sections_filter() {
		add_filter(
			'oatb_statement_sections',
			static function ( $sections ) {
				$sections[] = array(
					'h' => 'Extra',
					'p' => array( 'Added by an add-on' ),
				);
				return $sections;
			}
		);
		$content = OATB_Statement::content( array(), 'today' );
		remove_all_filters( 'oatb_statement_sections' );
		$this->assertSame( 'Extra', array_slice( $this->headings( $content ), -1 )[0] );
	}
}
