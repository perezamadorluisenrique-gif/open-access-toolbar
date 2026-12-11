<?php
/**
 * Finds common accessibility problems in a piece of HTML.
 *
 * Pure analysis with WP_HTML_Tag_Processor: no database, no output. Each
 * issue is an array with a `type` (one of the TYPE keys of self::types())
 * and a short `context` that helps the site owner find it in the editor.
 *
 * @package OpenAccessToolbar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML accessibility checker.
 */
class OATB_Checker {

	/**
	 * Input types that need no visible label.
	 *
	 * @var string[]
	 */
	const UNLABELLED_INPUTS = array( 'hidden', 'submit', 'button', 'image', 'reset' );

	/**
	 * Severity levels, most serious first.
	 *
	 * Critical: some visitors cannot use the content at all. Serious: it is
	 * very hard for some visitors. Moderate: it is confusing or tiring.
	 *
	 * @return array<string,string>
	 */
	public static function severities() {
		return array(
			'critical' => __( 'Critical', 'readwell-bar' ),
			'serious'  => __( 'Serious', 'readwell-bar' ),
			'moderate' => __( 'Moderate', 'readwell-bar' ),
		);
	}

	/**
	 * Issue types with their labels, why they matter, how to fix them, severity and WCAG 2.2 reference.
	 *
	 * `wcag` is the success criterion number, `wcag_name` its title, `level` A or AA,
	 * and `doc` the slug of its "Understanding" page at w3.org.
	 *
	 * @return array<string,array{label:string,why:string,fix:string,severity:string,wcag:string,wcag_name:string,level:string,doc:string}>
	 */
	public static function types() {
		$types = array(
			'img_alt'           => array(
				'label'     => __( 'Image without alt text', 'readwell-bar' ),
				'why'       => __( 'Screen readers cannot tell blind visitors what the image shows; some read out the file name instead.', 'readwell-bar' ),
				'fix'       => __( 'Describe the image in its "Alternative text" field. Use empty alt text only for purely decorative images.', 'readwell-bar' ),
				'severity'  => 'critical',
				'wcag'      => '1.1.1',
				'wcag_name' => 'Non-text Content',
				'level'     => 'A',
				'doc'       => 'non-text-content',
			),
			'empty_link'        => array(
				'label'     => __( 'Link with no text', 'readwell-bar' ),
				'why'       => __( 'Screen readers announce only "link", so visitors cannot know where it goes.', 'readwell-bar' ),
				'fix'       => __( 'Give the link visible text, or alt text on the image inside it, that says where it goes.', 'readwell-bar' ),
				'severity'  => 'serious',
				'wcag'      => '2.4.4',
				'wcag_name' => 'Link Purpose (In Context)',
				'level'     => 'A',
				'doc'       => 'link-purpose-in-context',
			),
			'empty_button'      => array(
				'label'     => __( 'Button with no text', 'readwell-bar' ),
				'why'       => __( 'Screen readers announce only "button", so visitors cannot know what it does.', 'readwell-bar' ),
				'fix'       => __( 'Give the button visible text or an accessible name (aria-label).', 'readwell-bar' ),
				'severity'  => 'critical',
				'wcag'      => '4.1.2',
				'wcag_name' => 'Name, Role, Value',
				'level'     => 'A',
				'doc'       => 'name-role-value',
			),
			'form_label'        => array(
				'label'     => __( 'Form field without a label', 'readwell-bar' ),
				'why'       => __( 'Visitors using a screen reader or voice control cannot tell what to type in the field.', 'readwell-bar' ),
				'fix'       => __( 'Add a label to the field. Placeholder text alone is not a label.', 'readwell-bar' ),
				'severity'  => 'critical',
				'wcag'      => '1.3.1',
				'wcag_name' => 'Info and Relationships',
				'level'     => 'A',
				'doc'       => 'info-and-relationships',
			),
			'iframe_title'      => array(
				'label'     => __( 'Embedded frame without a title', 'readwell-bar' ),
				'why'       => __( 'Screen reader users hear "frame" with no hint of what the embed contains.', 'readwell-bar' ),
				'fix'       => __( 'Add a title attribute that says what the embed is, for example "Video: product tour".', 'readwell-bar' ),
				'severity'  => 'serious',
				'wcag'      => '4.1.2',
				'wcag_name' => 'Name, Role, Value',
				'level'     => 'A',
				'doc'       => 'name-role-value',
			),
			'positive_tabindex' => array(
				'label'     => __( 'Element forced into the Tab order', 'readwell-bar' ),
				'why'       => __( 'A tabindex above 0 makes the keyboard jump around the page in an unexpected order.', 'readwell-bar' ),
				'fix'       => __( 'Remove the tabindex attribute, or set it to 0, and put the element where it belongs in the page instead.', 'readwell-bar' ),
				'severity'  => 'serious',
				'wcag'      => '2.4.3',
				'wcag_name' => 'Focus Order',
				'level'     => 'A',
				'doc'       => 'focus-order',
			),
			'autoplay_media'    => array(
				'label'     => __( 'Video or audio that plays sound on its own', 'readwell-bar' ),
				'why'       => __( 'Sound that starts by itself talks over screen readers and can make the page impossible to use.', 'readwell-bar' ),
				'fix'       => __( 'Turn off autoplay, or mute the video (the "Muted" option of the video block).', 'readwell-bar' ),
				'severity'  => 'serious',
				'wcag'      => '1.4.2',
				'wcag_name' => 'Audio Control',
				'level'     => 'A',
				'doc'       => 'audio-control',
			),
			'table_headers'     => array(
				'label'     => __( 'Table without header cells', 'readwell-bar' ),
				'why'       => __( 'Screen reader users cannot tell which column or row a value belongs to.', 'readwell-bar' ),
				'fix'       => __( 'Turn on "Header section" in the table block settings, or mark the first row or column as headers.', 'readwell-bar' ),
				'severity'  => 'moderate',
				'wcag'      => '1.3.1',
				'wcag_name' => 'Info and Relationships',
				'level'     => 'A',
				'doc'       => 'info-and-relationships',
			),
			'heading_skip'      => array(
				'label'     => __( 'Skipped heading level', 'readwell-bar' ),
				'why'       => __( 'Screen reader users move through a page by its headings; a jump makes it look as if a section is missing.', 'readwell-bar' ),
				'fix'       => __( 'Use heading levels in order (H2, then H3 inside it) so screen reader users can follow the structure.', 'readwell-bar' ),
				'severity'  => 'moderate',
				'wcag'      => '1.3.1',
				'wcag_name' => 'Info and Relationships',
				'level'     => 'A',
				'doc'       => 'info-and-relationships',
			),
			'empty_heading'     => array(
				'label'     => __( 'Empty heading', 'readwell-bar' ),
				'why'       => __( 'Screen readers list it as a heading with nothing in it, which is confusing.', 'readwell-bar' ),
				'fix'       => __( 'Remove the empty heading block or give it text.', 'readwell-bar' ),
				'severity'  => 'moderate',
				'wcag'      => '2.4.6',
				'wcag_name' => 'Headings and Labels',
				'level'     => 'AA',
				'doc'       => 'headings-and-labels',
			),
			'vague_link'        => array(
				'label'     => __( 'Link text that does not say where it goes', 'readwell-bar' ),
				'why'       => __( 'Screen reader users often list all links on a page; several "click here" links sound the same.', 'readwell-bar' ),
				'fix'       => __( 'Reword the link so it makes sense on its own, for example "Read our pricing guide" instead of "click here".', 'readwell-bar' ),
				'severity'  => 'moderate',
				'wcag'      => '2.4.4',
				'wcag_name' => 'Link Purpose (In Context)',
				'level'     => 'A',
				'doc'       => 'link-purpose-in-context',
			),
		);

		/**
		 * Filters the issue types the Accessibility Check knows about.
		 *
		 * Add-ons that report their own issues (see `oatb_post_issues`) add their type here
		 * with the same keys, so the results screen can show it.
		 *
		 * @param array<string,array<string,string>> $types Issue types keyed by id.
		 */
		$filtered = apply_filters( 'oatb_issue_types', $types );
		return is_array( $filtered ) ? $filtered : $types;
	}

	/**
	 * Address of the W3C "Understanding" page for an issue type, or '' when it has none.
	 *
	 * @param array<string,string> $type One entry of self::types().
	 * @return string
	 */
	public static function wcag_url( array $type ) {
		if ( empty( $type['doc'] ) || ! preg_match( '/^[a-z0-9-]+$/', $type['doc'] ) ) {
			return '';
		}
		return 'https://www.w3.org/WAI/WCAG22/Understanding/' . $type['doc'] . '.html';
	}

	/**
	 * Sorts issue type ids by severity, most serious first, keeping the order of self::types() within a level.
	 *
	 * @param string[] $ids Issue type ids.
	 * @return string[]
	 */
	public static function sort_by_severity( array $ids ) {
		$types = self::types();
		$rank  = array_flip( array_keys( self::severities() ) );
		$order = array_flip( array_keys( $types ) );
		usort(
			$ids,
			static function ( $a, $b ) use ( $types, $rank, $order ) {
				$ra = isset( $types[ $a ]['severity'], $rank[ $types[ $a ]['severity'] ] ) ? $rank[ $types[ $a ]['severity'] ] : count( $rank );
				$rb = isset( $types[ $b ]['severity'], $rank[ $types[ $b ]['severity'] ] ) ? $rank[ $types[ $b ]['severity'] ] : count( $rank );
				if ( $ra !== $rb ) {
					return $ra - $rb;
				}
				return ( isset( $order[ $a ] ) ? $order[ $a ] : PHP_INT_MAX ) <=> ( isset( $order[ $b ] ) ? $order[ $b ] : PHP_INT_MAX );
			}
		);
		return $ids;
	}

	/**
	 * Link texts that do not describe where a link goes, lowercase.
	 *
	 * @return string[]
	 */
	public static function vague_link_texts() {
		$english = array( 'click here', 'click', 'here', 'read more', 'more', 'learn more', 'more info', 'this link', 'link', 'continue', 'details', 'go' );
		/* translators: Comma-separated link texts that do not say where a link goes, in lowercase. Keep "click here, here, read more, more". */
		$local = explode( ',', __( 'click here, here, read more, more, learn more, this link, link, continue, details', 'readwell-bar' ) );
		$texts = array_merge( $english, $local );

		/**
		 * Filters the link texts the check reports as not saying where a link goes.
		 *
		 * @param string[] $texts Lowercase link texts.
		 */
		$texts = (array) apply_filters( 'oatb_vague_link_texts', $texts );
		return array_values( array_unique( array_filter( array_map( array( __CLASS__, 'normalize_text' ), $texts ) ) ) );
	}

	/**
	 * Lowercases a text and drops punctuation and extra spaces, for comparing link texts.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	public static function normalize_text( $text ) {
		$text = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', (string) $text );
		return trim( mb_strtolower( (string) $text ) );
	}

	/**
	 * Checks an HTML fragment.
	 *
	 * @param string $html          HTML (usually rendered post content).
	 * @param int    $heading_start Heading level that precedes the fragment (1: the post title is the H1).
	 * @return array<int,array{type:string,context:string}>
	 */
	public static function check( $html, $heading_start = 1 ) {
		$issues = array();
		if ( '' === trim( (string) $html ) ) {
			return $issues;
		}

		$p          = new WP_HTML_Tag_Processor( $html );
		$open       = array(); // Elements that need text: links, buttons, headings.
		$label_for  = array();
		$fields     = array();
		$in_label   = 0;
		$last_level = max( 0, (int) $heading_start );
		$svg_depth  = 0;
		$tables     = array(); // Open tables: whether each has a header cell yet.
		$vague      = null;

		while ( $p->next_token() ) {
			$token = $p->get_token_type();

			if ( '#text' === $token ) {
				$text = $p->get_modifiable_text();
				if ( self::has_text( $text ) ) {
					self::name_all( $open, $text );
				}
				continue;
			}

			if ( '#tag' !== $token ) {
				continue;
			}

			$tag    = $p->get_tag();
			$closer = $p->is_tag_closer();

			if ( 'SVG' === $tag ) {
				$svg_depth += $closer ? -1 : 1;
				$svg_depth  = max( 0, $svg_depth );
				if ( ! $closer && self::has_accessible_name( $p ) ) {
					self::name_all( $open );
				}
				continue;
			}

			if ( $closer ) {
				if ( 'LABEL' === $tag ) {
					$in_label = max( 0, $in_label - 1 );
				}
				if ( 'TABLE' === $tag && $tables ) {
					$table = array_pop( $tables );
					if ( null !== $table ) {
						$issues[] = $table;
					}
					continue;
				}
				for ( $i = count( $open ) - 1; $i >= 0; $i-- ) {
					if ( $open[ $i ]['tag'] === $tag ) {
						$item = $open[ $i ];
						array_splice( $open, $i );
						if ( ! $item['named'] ) {
							$issues[] = array(
								'type'    => $item['type'],
								'context' => $item['context'],
							);
						} elseif ( 'A' === $tag && empty( $item['labelled'] ) ) {
							$vague = null === $vague ? self::vague_link_texts() : $vague;
							$text  = self::normalize_text( $item['text'] );
							if ( in_array( $text, $vague, true ) ) {
								$issues[] = array(
									'type'    => 'vague_link',
									'context' => self::short( '"' . $text . '" ' . $item['context'] ),
								);
							}
						}
						break;
					}
				}
				continue;
			}

			if ( $svg_depth > 0 ) {
				// The tag processor reads <title> as one token whose text is its content.
				if ( 'TITLE' === $tag && self::has_text( $p->get_modifiable_text() ) ) {
					self::name_all( $open );
				}
				continue;
			}

			$tabindex = $p->get_attribute( 'tabindex' );
			if ( is_string( $tabindex ) && preg_match( '/^\s*\+?([0-9]+)\s*$/', $tabindex, $m ) && (int) $m[1] > 0 ) {
				$issues[] = array(
					'type'    => 'positive_tabindex',
					'context' => self::short( strtolower( $tag ) . ' tabindex="' . (int) $m[1] . '"' . self::describe( $p, array( 'id', 'class' ) ) ),
				);
			}

			switch ( $tag ) {
				case 'A':
					if ( null !== $p->get_attribute( 'href' ) && ! self::is_hidden( $p ) ) {
						$labelled = self::has_accessible_name( $p );
						$open[]   = array(
							'tag'      => 'A',
							'type'     => 'empty_link',
							'named'    => $labelled,
							'labelled' => $labelled,
							'text'     => '',
							'context'  => self::short( (string) $p->get_attribute( 'href' ) ),
						);
					}
					break;

				case 'TABLE':
					$role = strtolower( (string) $p->get_attribute( 'role' ) );
					// A layout table marked as such needs no headers; null means "nothing to report".
					$tables[] = self::is_presentational( $p ) || self::is_hidden( $p ) || in_array( $role, array( 'grid', 'treegrid' ), true )
						? null
						: array(
							'type'    => 'table_headers',
							'context' => self::short( 'table' . self::describe( $p, array( 'id', 'class' ) ) ),
						);
					break;

				case 'TH':
					if ( $tables ) {
						$tables[ count( $tables ) - 1 ] = null;
					}
					break;

				case 'VIDEO':
				case 'AUDIO':
					if ( null !== $p->get_attribute( 'autoplay' ) && ( 'AUDIO' === $tag || null === $p->get_attribute( 'muted' ) ) ) {
						$issues[] = array(
							'type'    => 'autoplay_media',
							'context' => self::short( strtolower( $tag ) . ' ' . self::file_name( (string) $p->get_attribute( 'src' ) ) ),
						);
					}
					break;

				case 'BUTTON':
					if ( ! self::is_hidden( $p ) ) {
						$open[] = array(
							'tag'     => 'BUTTON',
							'type'    => 'empty_button',
							'named'   => self::has_accessible_name( $p ),
							'context' => self::short( self::describe( $p, array( 'class', 'id', 'name' ) ) ),
						);
					}
					break;

				case 'H1':
				case 'H2':
				case 'H3':
				case 'H4':
				case 'H5':
				case 'H6':
					$level = (int) substr( $tag, 1 );
					if ( $last_level > 0 && $level > $last_level + 1 ) {
						$issues[] = array(
							'type'    => 'heading_skip',
							/* translators: 1: previous heading level, 2: this heading level. */
							'context' => sprintf( __( 'H%1$d followed by H%2$d', 'readwell-bar' ), $last_level, $level ),
						);
					}
					$last_level = $level;
					$open[]     = array(
						'tag'     => $tag,
						'type'    => 'empty_heading',
						'named'   => self::has_accessible_name( $p ),
						'context' => $tag,
					);
					break;

				case 'IMG':
					$alt = $p->get_attribute( 'alt' );
					if ( is_string( $alt ) && self::has_text( $alt ) ) {
						self::name_all( $open, $alt );
					} elseif ( self::has_accessible_name( $p ) ) {
						self::name_all( $open );
					} elseif ( null === $alt ) {
						if ( ! self::is_hidden( $p ) && ! self::is_presentational( $p ) ) {
							$issues[] = array(
								'type'    => 'img_alt',
								'context' => self::short( self::file_name( (string) $p->get_attribute( 'src' ) ) ),
							);
						}
					}
					break;

				case 'LABEL':
					++$in_label;
					$for = $p->get_attribute( 'for' );
					if ( is_string( $for ) && '' !== $for ) {
						$label_for[ $for ] = true;
					}
					break;

				case 'INPUT':
				case 'SELECT':
				case 'TEXTAREA':
					$type = strtolower( (string) $p->get_attribute( 'type' ) );
					if ( 'INPUT' === $tag && in_array( $type, self::UNLABELLED_INPUTS, true ) ) {
						break;
					}
					if ( self::is_hidden( $p ) ) {
						break;
					}
					$id       = $p->get_attribute( 'id' );
					$fields[] = array(
						'id'      => is_string( $id ) ? $id : '',
						'named'   => $in_label > 0 || self::has_accessible_name( $p ),
						'context' => self::short( strtolower( $tag ) . ( '' !== $type ? '[' . $type . ']' : '' ) . self::describe( $p, array( 'name', 'id', 'placeholder' ) ) ),
					);
					break;

				case 'IFRAME':
					$title = $p->get_attribute( 'title' );
					if ( ! ( is_string( $title ) && self::has_text( $title ) ) && ! self::has_accessible_name( $p ) && ! self::is_hidden( $p ) ) {
						$src      = (string) $p->get_attribute( 'src' );
						$host     = wp_parse_url( $src, PHP_URL_HOST );
						$issues[] = array(
							'type'    => 'iframe_title',
							'context' => self::short( $host ? $host : $src ),
						);
					}
					break;
			}
		}

		// Elements never closed (broken markup) are judged as they stand.
		foreach ( array_filter( $tables ) as $table ) {
			$issues[] = $table;
		}
		foreach ( $open as $item ) {
			if ( ! $item['named'] ) {
				$issues[] = array(
					'type'    => $item['type'],
					'context' => $item['context'],
				);
			}
		}

		foreach ( $fields as $field ) {
			if ( ! $field['named'] && ! ( '' !== $field['id'] && isset( $label_for[ $field['id'] ] ) ) ) {
				$issues[] = array(
					'type'    => 'form_label',
					'context' => $field['context'],
				);
			}
		}

		return $issues;
	}

	/**
	 * Whether a string has visible characters (non-breaking spaces don't count).
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_text( $text ) {
		return '' !== preg_replace( '/[\s\x{00A0}\x{200B}]+/u', '', (string) $text );
	}

	/**
	 * Marks every open link, button and heading as having a name, and adds the text to open links.
	 *
	 * @param array<int,array<string,mixed>> $open Open elements (by reference).
	 * @param string                         $text Text that names them, if it is visible text or alt text.
	 */
	private static function name_all( array &$open, $text = '' ) {
		foreach ( $open as $i => $item ) {
			$open[ $i ]['named'] = true;
			if ( isset( $item['text'] ) ) {
				$open[ $i ]['text'] .= ' ' . $text;
			}
		}
	}

	/**
	 * Whether the current tag carries an accessible name of its own.
	 *
	 * @param WP_HTML_Tag_Processor $p Processor on an opening tag.
	 * @return bool
	 */
	public static function has_accessible_name( $p ) {
		foreach ( array( 'aria-label', 'aria-labelledby', 'title' ) as $attribute ) {
			$value = $p->get_attribute( $attribute );
			if ( is_string( $value ) && self::has_text( $value ) ) {
				return true;
			}
		}
		if ( 'INPUT' === $p->get_tag() ) {
			$value = $p->get_attribute( 'value' );
			$type  = strtolower( (string) $p->get_attribute( 'type' ) );
			return in_array( $type, array( 'submit', 'button', 'reset' ), true ) && is_string( $value ) && self::has_text( $value );
		}
		return false;
	}

	/**
	 * Whether the current tag is hidden from assistive technology.
	 *
	 * @param WP_HTML_Tag_Processor $p Processor on an opening tag.
	 * @return bool
	 */
	public static function is_hidden( $p ) {
		return 'true' === $p->get_attribute( 'aria-hidden' ) || null !== $p->get_attribute( 'hidden' );
	}

	/**
	 * Whether the current tag is marked as decorative.
	 *
	 * @param WP_HTML_Tag_Processor $p Processor on an opening tag.
	 * @return bool
	 */
	public static function is_presentational( $p ) {
		$role = strtolower( (string) $p->get_attribute( 'role' ) );
		return 'presentation' === $role || 'none' === $role;
	}

	/**
	 * A short "#id .class name=..." description of the current tag.
	 *
	 * @param WP_HTML_Tag_Processor $p          Processor on an opening tag.
	 * @param string[]              $attributes Attributes to include, in order.
	 * @return string
	 */
	private static function describe( $p, array $attributes ) {
		$parts = array();
		foreach ( $attributes as $attribute ) {
			$value = $p->get_attribute( $attribute );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				$parts[] = $attribute . '="' . trim( $value ) . '"';
			}
		}
		return $parts ? ' ' . implode( ' ', $parts ) : '';
	}

	/**
	 * The last path segment of a URL.
	 *
	 * @param string $url URL.
	 * @return string
	 */
	private static function file_name( $url ) {
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$name = basename( $path );
		return '' !== $name ? $name : $url;
	}

	/**
	 * Trims a context string to a readable length.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function short( $text ) {
		$text = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
		return mb_strlen( $text ) > 90 ? mb_substr( $text, 0, 87 ) . '...' : $text;
	}
}
