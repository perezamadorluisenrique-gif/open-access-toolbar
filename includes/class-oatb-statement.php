<?php
/**
 * Accessibility statement generator: the owner fills in a short form and gets a draft page.
 *
 * The outline follows the structure of the W3C's statement generator and adds the
 * parts the European Accessibility Act and US practice expect (a contact, a response
 * time, how to escalate). It is a template, not legal advice: the admin screen says so,
 * and nothing here states that a site complies with a law.
 *
 * @package OpenAccessToolbar
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Statement form data and page content.
 */
class OATB_Statement {

	const OPTION = 'oatb_statement';

	/**
	 * Standards the site can aim for.
	 *
	 * @return array<string,string>
	 */
	public static function standards() {
		return array(
			'wcag22aa' => __( 'WCAG 2.2 level AA', 'readwell-bar' ),
			'wcag21aa' => __( 'WCAG 2.1 level AA (the level EN 301 549 refers to)', 'readwell-bar' ),
		);
	}

	/**
	 * Conformance statuses, in W3C wording.
	 *
	 * @return array<string,string>
	 */
	public static function statuses() {
		return array(
			'partial' => __( 'Partially conforms: some parts do not fully meet the standard', 'readwell-bar' ),
			'full'    => __( 'Fully conforms: every part meets the standard, checked by an audit', 'readwell-bar' ),
			'non'     => __( 'Does not conform yet: many parts do not meet the standard', 'readwell-bar' ),
			'unknown' => __( 'Not assessed yet', 'readwell-bar' ),
		);
	}

	/**
	 * Where the site's visitors and business are.
	 *
	 * @return array<string,string>
	 */
	public static function regions() {
		return array(
			'eu'    => __( 'European Union (European Accessibility Act)', 'readwell-bar' ),
			'us'    => __( 'United States (ADA)', 'readwell-bar' ),
			'both'  => __( 'Both', 'readwell-bar' ),
			'other' => __( 'Elsewhere', 'readwell-bar' ),
		);
	}

	/**
	 * How the site was checked.
	 *
	 * @return array<string,string>
	 */
	public static function methods() {
		return array(
			'self'     => __( 'Our own review, with automated checks and manual testing', 'readwell-bar' ),
			'external' => __( 'An audit by an outside accessibility expert', 'readwell-bar' ),
			'both'     => __( 'Both our own review and an outside audit', 'readwell-bar' ),
		);
	}

	/**
	 * Empty form values.
	 *
	 * @return array<string,string>
	 */
	public static function defaults() {
		return array(
			'org'           => '',
			'email'         => '',
			'phone'         => '',
			'standard'      => 'wcag22aa',
			'status'        => 'partial',
			'region'        => 'other',
			'method'        => 'self',
			'measures'      => '',
			'limitations'   => '',
			'response_time' => '',
			'authority'     => '',
		);
	}

	/**
	 * Saved form values (from the last statement made), merged over the defaults.
	 *
	 * @return array<string,string>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return self::sanitize( is_array( $saved ) ? array_merge( self::defaults(), $saved ) : self::defaults() );
	}

	/**
	 * Sanitizes the form values.
	 *
	 * @param mixed $input Raw values (already unslashed).
	 * @return array<string,string>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$out      = array();

		foreach ( array( 'org', 'phone', 'response_time', 'authority' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		}
		$out['email'] = isset( $input['email'] ) && is_scalar( $input['email'] ) ? (string) sanitize_email( (string) $input['email'] ) : '';
		foreach ( array( 'measures', 'limitations' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : '';
		}

		$choices = array(
			'standard' => self::standards(),
			'status'   => self::statuses(),
			'region'   => self::regions(),
			'method'   => self::methods(),
		);
		foreach ( $choices as $key => $options ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_string( $input[ $key ] ) && isset( $options[ $input[ $key ] ] ) ? $input[ $key ] : $defaults[ $key ];
		}

		return $out;
	}

	/**
	 * Block markup for the statement page. Parts the owner still has to fill in are in [brackets].
	 *
	 * @param array<string,string> $data Sanitized form values.
	 * @param string               $date Date to print as the statement date.
	 * @return string
	 */
	public static function content( array $data, $date ) {
		$data     = self::sanitize( $data );
		$org      = '' !== $data['org'] ? $data['org'] : __( '[Your organization]', 'readwell-bar' );
		$standard = 'wcag21aa' === $data['standard'] ? __( 'WCAG 2.1 level AA', 'readwell-bar' ) : __( 'WCAG 2.2 level AA', 'readwell-bar' );
		$eu       = in_array( $data['region'], array( 'eu', 'both' ), true );
		$us       = in_array( $data['region'], array( 'us', 'both' ), true );
		$sections = array();

		$commitment = array(
			/* translators: 1: organization name, 2: standard such as "WCAG 2.2 level AA". */
			sprintf( __( '%1$s wants everyone to be able to use this website, including people who use screen readers, keyboard navigation, magnification, voice control or other assistive technology. We aim to meet the Web Content Accessibility Guidelines (%2$s).', 'readwell-bar' ), $org, $standard ),
		);
		if ( $eu ) {
			$commitment[] = __( 'For visitors in the European Union, this statement is part of how we meet our duties under the European Accessibility Act. The harmonised standard EN 301 549 refers to WCAG 2.1 level AA.', 'readwell-bar' );
		}
		if ( $us ) {
			$commitment[] = __( 'For visitors in the United States, we work to make this website usable for people with disabilities, in the spirit of the Americans with Disabilities Act (ADA).', 'readwell-bar' );
		}
		$sections[] = array(
			'h' => __( 'Our commitment', 'readwell-bar' ),
			'p' => $commitment,
		);

		$status_text = array(
			/* translators: %s: standard such as "WCAG 2.2 level AA". */
			'partial' => sprintf( __( 'This website partially conforms to %s. This means that some parts of the content do not fully meet the standard yet.', 'readwell-bar' ), $standard ),
			/* translators: %s: standard such as "WCAG 2.2 level AA". */
			'full'    => sprintf( __( 'This website fully conforms to %s. This means that the content meets the standard without exceptions, as checked by the review described below.', 'readwell-bar' ), $standard ),
			/* translators: %s: standard such as "WCAG 2.2 level AA". */
			'non'     => sprintf( __( 'This website does not yet conform to %s. Many parts of the content do not meet the standard, and we are working on them.', 'readwell-bar' ), $standard ),
			/* translators: %s: standard such as "WCAG 2.2 level AA". */
			'unknown' => sprintf( __( 'We have not yet assessed this website against %s. We will update this statement when we have.', 'readwell-bar' ), $standard ),
		);
		$sections[]  = array(
			'h' => __( 'Conformance status', 'readwell-bar' ),
			'p' => array( $status_text[ $data['status'] ] ),
		);

		$sections[] = array(
			'h' => __( 'What we have done', 'readwell-bar' ),
			'p' => self::paragraphs( $data['measures'], __( '[Describe the steps you have taken, for example: images have text alternatives, headings are used in order, forms have labels, and the site can be used with a keyboard.]', 'readwell-bar' ) ),
		);

		$sections[] = array(
			'h' => __( 'Known limitations', 'readwell-bar' ),
			'p' => self::paragraphs( $data['limitations'], __( '[List any parts of the site that are not yet fully accessible, such as older PDF documents or third-party embeds, why, and when you plan to fix them or what alternative you offer.]', 'readwell-bar' ) ),
		);

		$methods    = array(
			'self'     => __( 'We assessed this website ourselves, with automated checks and manual testing with a keyboard and a screen reader.', 'readwell-bar' ),
			'external' => __( 'This website was assessed by an outside accessibility expert.', 'readwell-bar' ),
			'both'     => __( 'We assessed this website ourselves, with automated checks and manual testing, and it was also reviewed by an outside accessibility expert.', 'readwell-bar' ),
		);
		$sections[] = array(
			'h' => __( 'How we assessed this website', 'readwell-bar' ),
			'p' => array( $methods[ $data['method'] ] ),
		);

		$contact = array( __( 'If you have trouble using any part of this website, or need information in another format, please tell us. We will help you and work on a fix.', 'readwell-bar' ) );
		$ways    = array();
		if ( '' !== $data['email'] ) {
			/* translators: %s: email address. */
			$ways[] = sprintf( __( 'Email: %s', 'readwell-bar' ), $data['email'] );
		}
		if ( '' !== $data['phone'] ) {
			/* translators: %s: phone number. */
			$ways[] = sprintf( __( 'Phone: %s', 'readwell-bar' ), $data['phone'] );
		}
		$contact[] = $ways ? implode( ' · ', $ways ) : __( '[Add an email address, phone number or contact page link.]', 'readwell-bar' );
		/* translators: %s: response time such as "5 business days". */
		$contact[]  = sprintf( __( 'We aim to reply within %s.', 'readwell-bar' ), '' !== $data['response_time'] ? $data['response_time'] : __( '[number of] business days', 'readwell-bar' ) );
		$sections[] = array(
			'h' => __( 'Feedback and contact', 'readwell-bar' ),
			'p' => $contact,
		);

		if ( $eu ) {
			$sections[] = array(
				'h' => __( 'If you are not satisfied with our answer', 'readwell-bar' ),
				'p' => array(
					/* translators: %s: name of the national authority. */
					sprintf( __( 'You can contact the authority responsible for enforcing accessibility requirements in your country: %s.', 'readwell-bar' ), '' !== $data['authority'] ? $data['authority'] : __( '[name and website of the national enforcement authority]', 'readwell-bar' ) ),
				),
			);
		}

		$sections[] = array(
			'h' => __( 'Date of this statement', 'readwell-bar' ),
			/* translators: %s: date. */
			'p' => array( sprintf( __( 'This statement was prepared on %s. We review it at least once a year and whenever the website changes in a significant way.', 'readwell-bar' ), $date ) ),
		);

		/**
		 * Filters the sections of a generated accessibility statement.
		 *
		 * @param array<int,array{h:string,p:string[]}> $sections Heading and paragraphs of each section (plain text).
		 * @param array<string,string>                  $data     The form values.
		 */
		$sections = (array) apply_filters( 'oatb_statement_sections', $sections, $data );

		$blocks = '';
		foreach ( $sections as $section ) {
			if ( empty( $section['h'] ) || empty( $section['p'] ) ) {
				continue;
			}
			$blocks .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $section['h'] ) . "</h2>\n<!-- /wp:heading -->\n\n";
			foreach ( (array) $section['p'] as $paragraph ) {
				$blocks .= "<!-- wp:paragraph -->\n<p>" . esc_html( $paragraph ) . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
		}
		return $blocks;
	}

	/**
	 * Splits a textarea value into paragraphs, or returns the placeholder when it is empty.
	 *
	 * @param string $text        Text.
	 * @param string $placeholder Text to use when empty.
	 * @return string[]
	 */
	private static function paragraphs( $text, $placeholder ) {
		$parts = array_values( array_filter( array_map( 'trim', preg_split( '/\R+/', (string) $text ) ) ) );
		return $parts ? $parts : array( $placeholder );
	}
}
