<?php
/**
 * Fixes the site owner can switch on: small, real changes to the page's own HTML.
 *
 * Each fix only adds or corrects markup that is missing or wrong, and only where the
 * right value can be worked out from the page itself (the site language, a field's
 * placeholder, a social link's address). Nothing is guessed. The page is changed on
 * the server, so it works for every visitor and every assistive technology, with or
 * without JavaScript, and caching plugins store the fixed page.
 *
 * The HTML work is pure (self::apply) and unit tested; register() wires it to an
 * output buffer on front-end page views only.
 *
 * @package OpenAccessToolbar
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side page fixes.
 */
class OATB_Fixes {

	/**
	 * Setting keys of the fixes done here, in the order they run.
	 *
	 * @var string[]
	 */
	const KEYS = array( 'fix_lang', 'fix_zoom', 'fix_field_labels', 'fix_control_names' );

	/**
	 * Pages larger than this are left alone (bytes).
	 */
	const MAX_BYTES = 3145728;

	/**
	 * Fixes switched on for this request.
	 *
	 * @var string[]
	 */
	private $fixes = array();

	/**
	 * True once something flushed the buffer early; the rest of the page is passed through untouched.
	 *
	 * @var bool
	 */
	private $passthrough = false;

	/**
	 * Hooks the fixes; settings are read once the page view is known.
	 */
	public function register() {
		add_action( 'template_redirect', array( $this, 'start' ), 99 );
	}

	/**
	 * The fix keys switched on in the settings.
	 *
	 * @param array<string,mixed> $settings Plugin settings.
	 * @return string[]
	 */
	public static function enabled( array $settings ) {
		return array_values(
			array_filter(
				self::KEYS,
				static function ( $key ) use ( $settings ) {
					return ! empty( $settings[ $key ] );
				}
			)
		);
	}

	/**
	 * Starts buffering a front-end page view.
	 */
	public function start() {
		$this->fixes = self::enabled( OATB_Settings::get() );
		if ( ! $this->fixes || is_feed() || is_robots() || is_favicon() || is_trackback() || is_embed() || wp_is_json_request() || wp_doing_ajax() ) {
			return;
		}

		/**
		 * Filters whether the switched-on page fixes run on the current request.
		 *
		 * @param bool     $apply Whether to apply them.
		 * @param string[] $fixes Setting keys of the fixes that are on.
		 */
		if ( ! apply_filters( 'oatb_apply_fixes', true, $this->fixes ) ) {
			return;
		}
		ob_start( array( $this, 'filter_buffer' ) );
	}

	/**
	 * Output buffer callback.
	 *
	 * @param string $buffer Page output.
	 * @param int    $phase  PHP_OUTPUT_HANDLER_* bitmask.
	 * @return string
	 */
	public function filter_buffer( $buffer, $phase ) {
		if ( ! $this->passthrough && ( $phase & PHP_OUTPUT_HANDLER_CLEAN ) && ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
			// Discarded by ob_clean(); what follows is still the whole page.
			return '';
		}
		if ( $this->passthrough || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) ) {
			// Something flushed part of the page early; that part is already on its way, so leave the page as it is.
			$this->passthrough = true;
			return $buffer;
		}
		if ( ! is_string( $buffer ) || '' === $buffer || strlen( $buffer ) > self::MAX_BYTES || ! self::is_html_response() ) {
			return $buffer;
		}
		try {
			$fixed = self::apply( $buffer, $this->fixes, (string) get_bloginfo( 'language' ) );

			/**
			 * Filters the page HTML after Readwell Bar's switched-on fixes ran.
			 *
			 * @param string   $fixed    Fixed page HTML.
			 * @param string   $original Page HTML as the theme printed it.
			 * @param string[] $fixes    Setting keys of the fixes that are on.
			 */
			$filtered = apply_filters( 'oatb_fixed_page_html', $fixed, $buffer, $this->fixes );
			return is_string( $filtered ) ? $filtered : $fixed;
		} catch ( Throwable $e ) {
			return $buffer;
		}
	}

	/**
	 * Whether the response being sent is an HTML page.
	 *
	 * @return bool
	 */
	private static function is_html_response() {
		foreach ( headers_list() as $header ) {
			if ( 0 === stripos( $header, 'content-type:' ) ) {
				return false !== stripos( $header, 'text/html' );
			}
		}
		return true;
	}

	/**
	 * Applies the given fixes to a full HTML page.
	 *
	 * @param string   $html  Page HTML.
	 * @param string[] $fixes Setting keys of the fixes to apply.
	 * @param string   $lang  Site language (for example en-US), used when the page declares none.
	 * @return string
	 */
	public static function apply( $html, array $fixes, $lang ) {
		$html = (string) $html;
		if ( ! $fixes || false === stripos( $html, '<html' ) ) {
			return $html;
		}

		$lang     = self::sanitize_lang( $lang );
		$do_lang  = in_array( 'fix_lang', $fixes, true ) && '' !== $lang;
		$do_zoom  = in_array( 'fix_zoom', $fixes, true );
		$names    = in_array( 'fix_control_names', $fixes, true );
		$labels   = in_array( 'fix_field_labels', $fixes, true );
		$planned  = ( $names || $labels ) ? self::plan_names( $html, $names, $labels ) : array();
		$lang_set = false;

		$p        = new WP_HTML_Tag_Processor( $html );
		$counters = array();
		$svg      = 0;
		while ( $p->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
			$tag = $p->get_tag();
			if ( 'SVG' === $tag ) {
				$svg = max( 0, $svg + ( $p->is_tag_closer() ? -1 : 1 ) );
				continue;
			}
			if ( $p->is_tag_closer() ) {
				continue;
			}

			if ( 'HTML' === $tag && ! $lang_set ) {
				$lang_set = true;
				$current  = $p->get_attribute( 'lang' );
				if ( $do_lang && ( ! is_string( $current ) || '' === trim( $current ) ) ) {
					$p->set_attribute( 'lang', $lang );
				}
				continue;
			}

			if ( 'META' === $tag && $do_zoom && 'viewport' === strtolower( trim( (string) $p->get_attribute( 'name' ) ) ) ) {
				$content = (string) $p->get_attribute( 'content' );
				$fixed   = self::viewport_content( $content );
				if ( $fixed !== $content ) {
					$p->set_attribute( 'content', $fixed );
				}
				continue;
			}

			if ( $svg > 0 || ! $planned ) {
				continue;
			}
			$group = self::name_group( $tag );
			if ( null === $group ) {
				continue;
			}
			$index              = isset( $counters[ $group ] ) ? $counters[ $group ] : 0;
			$counters[ $group ] = $index + 1;
			if ( isset( $planned[ $group ][ $index ] ) ) {
				$p->set_attribute( 'aria-label', $planned[ $group ][ $index ] );
			}
		}

		return $p->get_updated_html();
	}

	/**
	 * Groups whose elements are counted in document order by both passes.
	 *
	 * @param string $tag Tag name.
	 * @return string|null
	 */
	private static function name_group( $tag ) {
		if ( 'A' === $tag || 'BUTTON' === $tag ) {
			return $tag;
		}
		if ( 'INPUT' === $tag || 'SELECT' === $tag || 'TEXTAREA' === $tag ) {
			return 'FIELD';
		}
		return null;
	}

	/**
	 * First pass: finds links, buttons and fields with no accessible name whose name can be worked out.
	 *
	 * @param string $html   Page HTML.
	 * @param bool   $names  Plan names for links and buttons.
	 * @param bool   $labels Plan labels for form fields.
	 * @return array<string,array<int,string>> Group => element index in document order => name.
	 */
	public static function plan_names( $html, $names, $labels ) {
		$p         = new WP_HTML_Tag_Processor( $html );
		$planned   = array();
		$counters  = array();
		$open      = array();
		$fields    = array();
		$label_for = array();
		$in_label  = 0;
		$svg       = 0;

		while ( $p->next_token() ) {
			$token = $p->get_token_type();
			if ( '#text' === $token ) {
				if ( OATB_Checker::has_text( $p->get_modifiable_text() ) ) {
					self::mark_named( $open );
				}
				continue;
			}
			if ( '#tag' !== $token ) {
				continue;
			}

			$tag    = $p->get_tag();
			$closer = $p->is_tag_closer();

			if ( 'SVG' === $tag ) {
				$svg = max( 0, $svg + ( $closer ? -1 : 1 ) );
				if ( ! $closer ) {
					if ( OATB_Checker::has_accessible_name( $p ) ) {
						self::mark_named( $open );
					}
					self::offer_hint( $open, self::keyword_label( (string) $p->get_attribute( 'class' ) ) );
				}
				continue;
			}

			if ( $closer ) {
				if ( 'LABEL' === $tag ) {
					$in_label = max( 0, $in_label - 1 );
				}
				for ( $i = count( $open ) - 1; $i >= 0; $i-- ) {
					if ( $open[ $i ]['tag'] === $tag ) {
						$item = $open[ $i ];
						array_splice( $open, $i );
						if ( null !== $item['index'] && ! $item['named'] && '' !== $item['hint'] ) {
							$planned[ $tag ][ $item['index'] ] = $item['hint'];
						}
						break;
					}
				}
				continue;
			}

			if ( $svg > 0 ) {
				if ( 'TITLE' === $tag && OATB_Checker::has_text( $p->get_modifiable_text() ) ) {
					self::mark_named( $open );
				} elseif ( 'USE' === $tag ) {
					$ref = $p->get_attribute( 'href' );
					$ref = is_string( $ref ) ? $ref : $p->get_attribute( 'xlink:href' );
					self::offer_hint( $open, self::keyword_label( (string) strstr( (string) $ref, '#' ) ) );
				}
				continue;
			}

			$group = self::name_group( $tag );
			$index = null;
			if ( null !== $group ) {
				$index              = isset( $counters[ $group ] ) ? $counters[ $group ] : 0;
				$counters[ $group ] = $index + 1;
			}

			switch ( $tag ) {
				case 'A':
				case 'BUTTON':
					$wanted = $names && ! OATB_Checker::is_hidden( $p ) && ( 'BUTTON' === $tag || null !== $p->get_attribute( 'href' ) );
					$hint   = '';
					if ( $wanted && 'A' === $tag ) {
						$hint = self::link_label( (string) $p->get_attribute( 'href' ) );
					}
					if ( $wanted && '' === $hint ) {
						$hint = self::keyword_label( $p->get_attribute( 'class' ) . ' ' . $p->get_attribute( 'id' ) );
					}
					$open[] = array(
						'tag'   => $tag,
						'index' => $wanted ? $index : null,
						'named' => OATB_Checker::has_accessible_name( $p ),
						'hint'  => $hint,
					);
					break;

				case 'IMG':
					$alt = $p->get_attribute( 'alt' );
					if ( ( is_string( $alt ) && OATB_Checker::has_text( $alt ) ) || OATB_Checker::has_accessible_name( $p ) ) {
						self::mark_named( $open );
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
					if ( ! $labels || $in_label > 0 || OATB_Checker::is_hidden( $p ) || OATB_Checker::has_accessible_name( $p ) ) {
						break;
					}
					$type = strtolower( trim( (string) $p->get_attribute( 'type' ) ) );
					if ( 'INPUT' === $tag && in_array( $type, OATB_Checker::UNLABELLED_INPUTS, true ) ) {
						break;
					}
					$placeholder = trim( preg_replace( '/\s+/', ' ', (string) $p->get_attribute( 'placeholder' ) ) );
					if ( '' === $placeholder && 'INPUT' === $tag && 'search' === $type ) {
						$placeholder = __( 'Search', 'readwell-bar' );
					}
					if ( '' !== $placeholder ) {
						$id       = $p->get_attribute( 'id' );
						$fields[] = array(
							'index' => $index,
							'id'    => is_string( $id ) ? $id : '',
							'label' => $placeholder,
						);
					}
					break;

				default:
					// Icons inside a link or button (an <i> or <span> with a class such as "fa-facebook") hint at its name.
					if ( $open ) {
						self::offer_hint( $open, self::keyword_label( (string) $p->get_attribute( 'class' ) ) );
					}
			}
		}

		foreach ( $open as $item ) {
			if ( null !== $item['index'] && ! $item['named'] && '' !== $item['hint'] ) {
				$planned[ $item['tag'] ][ $item['index'] ] = $item['hint'];
			}
		}
		foreach ( $fields as $field ) {
			// A <label for> anywhere on the page already names the field.
			if ( '' === $field['id'] || ! isset( $label_for[ $field['id'] ] ) ) {
				$planned['FIELD'][ $field['index'] ] = $field['label'];
			}
		}
		return $planned;
	}

	/**
	 * Marks every open link and button as named.
	 *
	 * @param array<int,array<string,mixed>> $open Open elements (by reference).
	 */
	private static function mark_named( array &$open ) {
		foreach ( $open as $i => $item ) {
			$open[ $i ]['named'] = true;
		}
	}

	/**
	 * Gives a name hint to the innermost open element that has none yet.
	 *
	 * @param array<int,array<string,mixed>> $open Open elements (by reference).
	 * @param string                         $hint Name.
	 */
	private static function offer_hint( array &$open, $hint ) {
		if ( '' === $hint || ! $open ) {
			return;
		}
		$last = count( $open ) - 1;
		if ( '' === $open[ $last ]['hint'] ) {
			$open[ $last ]['hint'] = $hint;
		}
	}

	/**
	 * Name for a link worked out from its address: email, phone or a well-known site.
	 *
	 * @param string $href Link address.
	 * @return string '' when it cannot be worked out.
	 */
	public static function link_label( $href ) {
		$href = trim( $href );
		if ( 0 === stripos( $href, 'mailto:' ) ) {
			return __( 'Email', 'readwell-bar' );
		}
		if ( 0 === stripos( $href, 'tel:' ) ) {
			return __( 'Phone', 'readwell-bar' );
		}
		$host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return '';
		}
		foreach ( self::sites() as $domain => $name ) {
			if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				return $name;
			}
		}
		return '';
	}

	/**
	 * Name worked out from class names or an icon reference, such as "fa-facebook" or "menu-toggle".
	 *
	 * @param string $classes Class attribute (or any text made of words joined by -, _ or spaces).
	 * @return string '' when no known word is found.
	 */
	public static function keyword_label( $classes ) {
		$words = preg_split( '/[^a-z0-9]+/', strtolower( (string) $classes ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! $words ) {
			return '';
		}
		$keywords = self::keywords();
		foreach ( $words as $word ) {
			if ( isset( $keywords[ $word ] ) ) {
				return $keywords[ $word ];
			}
		}
		return '';
	}

	/**
	 * Words in class names that say what an icon-only link or button is.
	 *
	 * Brand names are not translated. Ambiguous words (such as "x", which can mean
	 * the X network or "close") are left out on purpose.
	 *
	 * @return array<string,string>
	 */
	public static function keywords() {
		$keywords = array(
			'facebook'  => 'Facebook',
			'twitter'   => 'X (Twitter)',
			'instagram' => 'Instagram',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'pinterest' => 'Pinterest',
			'tiktok'    => 'TikTok',
			'github'    => 'GitHub',
			'mastodon'  => 'Mastodon',
			'whatsapp'  => 'WhatsApp',
			'telegram'  => 'Telegram',
			'bluesky'   => 'Bluesky',
			'vimeo'     => 'Vimeo',
			'reddit'    => 'Reddit',
			'rss'       => __( 'RSS feed', 'readwell-bar' ),
			'envelope'  => __( 'Email', 'readwell-bar' ),
			'email'     => __( 'Email', 'readwell-bar' ),
			'search'    => __( 'Search', 'readwell-bar' ),
			'menu'      => __( 'Menu', 'readwell-bar' ),
			'hamburger' => __( 'Menu', 'readwell-bar' ),
			'close'     => __( 'Close', 'readwell-bar' ),
			'cart'      => __( 'Cart', 'readwell-bar' ),
		);

		/**
		 * Filters the class-name words the "name icon links and buttons" fix understands.
		 *
		 * @param array<string,string> $keywords Lowercase word => accessible name.
		 */
		$filtered = apply_filters( 'oatb_fix_keywords', $keywords );
		return is_array( $filtered ) ? $filtered : $keywords;
	}

	/**
	 * Well-known sites, by domain, for naming icon links to them.
	 *
	 * @return array<string,string>
	 */
	private static function sites() {
		return array(
			'facebook.com'    => 'Facebook',
			'fb.com'          => 'Facebook',
			'twitter.com'     => 'X (Twitter)',
			'x.com'           => 'X (Twitter)',
			'instagram.com'   => 'Instagram',
			'linkedin.com'    => 'LinkedIn',
			'youtube.com'     => 'YouTube',
			'youtu.be'        => 'YouTube',
			'pinterest.com'   => 'Pinterest',
			'tiktok.com'      => 'TikTok',
			'github.com'      => 'GitHub',
			'wa.me'           => 'WhatsApp',
			'whatsapp.com'    => 'WhatsApp',
			't.me'            => 'Telegram',
			'telegram.me'     => 'Telegram',
			'bsky.app'        => 'Bluesky',
			'vimeo.com'       => 'Vimeo',
			'reddit.com'      => 'Reddit',
			'threads.net'     => 'Threads',
			'mastodon.social' => 'Mastodon',
		);
	}

	/**
	 * Removes what blocks zooming from a viewport meta tag's content.
	 *
	 * Drops user-scalable=no (or 0) and a maximum-scale below 2; keeps everything else as written.
	 *
	 * @param string $content Content attribute.
	 * @return string
	 */
	public static function viewport_content( $content ) {
		$content = (string) $content;
		if ( OATB_Scanner::viewport_allows_zoom( $content ) ) {
			return $content;
		}
		$kept = array();
		foreach ( preg_split( '/[,;]/', $content ) as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			$pair  = array_map( 'trim', explode( '=', $part, 2 ) );
			$key   = strtolower( $pair[0] );
			$value = isset( $pair[1] ) ? strtolower( $pair[1] ) : '';
			if ( 'user-scalable' === $key && in_array( $value, array( 'no', '0' ), true ) ) {
				continue;
			}
			if ( 'maximum-scale' === $key && is_numeric( $value ) && (float) $value < 2 ) {
				continue;
			}
			$kept[] = $part;
		}
		return implode( ', ', $kept );
	}

	/**
	 * Accepts a language tag such as en, en-US or zh-Hant-TW (also en_US), returns it with hyphens or ''.
	 *
	 * @param string $lang Language tag.
	 * @return string
	 */
	public static function sanitize_lang( $lang ) {
		$lang = str_replace( '_', '-', trim( (string) $lang ) );
		return preg_match( '/^[a-zA-Z]{2,3}(-[a-zA-Z0-9]{2,8})*$/', $lang ) ? $lang : '';
	}
}
