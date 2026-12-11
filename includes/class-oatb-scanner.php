<?php
/**
 * Runs the checker over published content in small batches and stores the results.
 *
 * @package OpenAccessToolbar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Content scanner and site checks.
 */
class OATB_Scanner {

	const OPTION = 'oatb_check';

	/**
	 * Posts per batch request.
	 */
	const BATCH = 10;

	/**
	 * At most this many issues are kept per post.
	 */
	const MAX_ISSUES = 20;

	/**
	 * At most this many posts with problems are stored, so the option stays far
	 * below MySQL's max_allowed_packet on big sites; the rest are only counted.
	 */
	const MAX_POSTS = 500;

	/**
	 * Post types to scan: public ones with content, except attachments.
	 *
	 * @return string[]
	 */
	public static function post_types() {
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );

		/**
		 * Filters the post types the accessibility check scans.
		 *
		 * @param string[] $types Post type names.
		 */
		return array_values( array_filter( (array) apply_filters( 'oatb_check_post_types', $types ), 'post_type_exists' ) );
	}

	/**
	 * Stored results.
	 *
	 * @return array{started:int,finished:int,total:int,done:int,omitted:int,posts:array<int,array<string,mixed>>}
	 */
	public static function results() {
		$saved = get_option( self::OPTION, array() );
		return array_merge(
			array(
				'started'  => 0,
				'finished' => 0,
				'total'    => 0,
				'done'     => 0,
				'omitted'  => 0,
				'posts'    => array(),
			),
			is_array( $saved ) ? $saved : array()
		);
	}

	/**
	 * Starts a new scan and returns the number of posts to check.
	 *
	 * @return int
	 */
	public static function start() {
		$total = self::count_posts();
		update_option(
			self::OPTION,
			array(
				'started'  => time(),
				'finished' => 0,
				'total'    => $total,
				'done'     => 0,
				'omitted'  => 0,
				'posts'    => array(),
			),
			false
		);
		return $total;
	}

	/**
	 * Checks the next batch.
	 *
	 * @param int $offset Posts already checked.
	 * @return array{done:int,total:int,finished:bool}
	 */
	public static function batch( $offset ) {
		$results = self::results();
		$ids     = self::query_ids( max( 0, (int) $offset ), self::BATCH );

		foreach ( $ids as $id ) {
			$issues = self::check_post( $id );
			if ( $issues && ! isset( $results['posts'][ $id ] ) && count( $results['posts'] ) >= self::MAX_POSTS ) {
				++$results['omitted'];
			} elseif ( $issues ) {
				$results['posts'][ $id ] = array(
					'title'  => get_the_title( $id ),
					'type'   => get_post_type( $id ),
					'issues' => array_slice( $issues, 0, self::MAX_ISSUES ),
					'more'   => max( 0, count( $issues ) - self::MAX_ISSUES ),
				);
			} else {
				unset( $results['posts'][ $id ] );
			}
		}

		$results['done'] = min( $results['total'], (int) $offset + count( $ids ) );
		$finished        = count( $ids ) < self::BATCH || $results['done'] >= $results['total'];
		if ( $finished ) {
			$results['finished'] = time();
			$results['done']     = $results['total'];
		}
		update_option( self::OPTION, $results, false );

		if ( $finished ) {
			/**
			 * Fires when a content check has finished and its results are saved.
			 *
			 * @param array<string,mixed> $results The stored results (see OATB_Scanner::results()).
			 */
			do_action( 'oatb_check_finished', $results );
		}

		return array(
			'done'     => $results['done'],
			'total'    => $results['total'],
			'finished' => $finished,
		);
	}

	/**
	 * Checks one post's rendered content.
	 *
	 * Blocks and shortcodes are rendered so images and embeds they produce are
	 * seen; anything a block or shortcode prints directly is discarded.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int,array{type:string,context:string}>
	 */
	public static function check_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$previous = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		// Rendering blocks needs the global post, as on the front end.
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- blocks read the global post, as on the front end; restored below.
		setup_postdata( $post );

		ob_start();
		$html = do_shortcode( do_blocks( $post->post_content ) );
		ob_end_clean();

		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restores the post saved above.
		if ( $previous instanceof WP_Post ) {
			setup_postdata( $previous );
		}

		$issues = OATB_Checker::check( $html, 1 );

		/**
		 * Filters the problems found in one post's rendered content.
		 *
		 * Add-ons can add their own findings here (each an array with a `type`
		 * registered through `oatb_issue_types` and a short `context`).
		 *
		 * @param array<int,array{type:string,context:string}> $issues  Problems found.
		 * @param int                                          $post_id Post ID.
		 * @param string                                       $html    Rendered content that was checked.
		 */
		$filtered = apply_filters( 'oatb_post_issues', $issues, (int) $post_id, $html );
		return is_array( $filtered ) ? array_values( $filtered ) : $issues;
	}

	/**
	 * Address of a page the full-page check may load: the home page, or a published,
	 * publicly viewable post or page of this site.
	 *
	 * @param int $post_id Post ID, or 0 for the home page.
	 * @return string '' when the post can't be checked.
	 */
	public static function page_url( $post_id ) {
		$post_id = (int) $post_id;
		if ( 0 === $post_id ) {
			return home_url( '/' );
		}
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== $post->post_password || ! is_post_type_viewable( $post->post_type ) ) {
			return '';
		}
		$url = get_permalink( $post );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Loads one page of this site as visitors get it and checks it whole: what the
	 * theme controls (language, zoom, skip link...) and every element on the page.
	 *
	 * @param int $post_id Post ID, or 0 for the home page.
	 * @return array{url:string,checks:array<int,array<string,string>>,issues:array<int,array{type:string,context:string}>}|WP_Error
	 */
	public static function site_check( $post_id = 0 ) {
		$url = self::page_url( $post_id );
		if ( '' === $url ) {
			return new WP_Error( 'oatb_page', __( 'That page is not published, or is not public.', 'readwell-bar' ) );
		}
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 3,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'oatb_http', sprintf( __( 'The page answered with HTTP status %d.', 'readwell-bar' ), $code ) );
		}
		$html   = wp_remote_retrieve_body( $response );
		$result = array(
			'url'    => $url,
			'checks' => self::analyze_page( $html ),
			'issues' => OATB_Checker::check( $html, 0 ),
		);

		/**
		 * Filters the result of a full-page check.
		 *
		 * @param array<string,mixed> $result  `url`, `checks` (page-level checks) and `issues` (problems in the page's elements).
		 * @param int                 $post_id Post ID checked, 0 for the home page.
		 * @param string              $html    The page HTML that was checked.
		 */
		$filtered = apply_filters( 'oatb_page_check', $result, (int) $post_id, $html );
		return is_array( $filtered ) ? $filtered : $result;
	}

	/**
	 * Checks a full HTML page for language, zoom, skip link and main landmark.
	 *
	 * @param string $html Full page HTML.
	 * @return array<int,array{id:string,status:string,label:string,detail:string}>
	 */
	public static function analyze_page( $html ) {
		$p         = new WP_HTML_Tag_Processor( $html );
		$lang      = null;
		$zoom      = true;
		$skip      = false;
		$main      = false;
		$title     = '';
		$in_body   = false;
		$links     = 0;
		$skip_tags = array( 'A', 'HTML', 'META', 'MAIN', 'TITLE', 'BODY' );

		while ( $p->next_tag() ) {
			$tag = $p->get_tag();
			if ( ! in_array( $tag, $skip_tags, true ) && 'main' !== $p->get_attribute( 'role' ) ) {
				continue;
			}
			if ( 'BODY' === $tag ) {
				$in_body = true;
				continue;
			}
			if ( 'TITLE' === $tag ) {
				// The document title is in the head; an SVG <title> in the body is not it.
				if ( ! $in_body && '' === $title ) {
					$title = trim( preg_replace( '/\s+/', ' ', $p->get_modifiable_text() ) );
				}
				continue;
			}
			if ( 'HTML' === $tag && null === $lang ) {
				$value = $p->get_attribute( 'lang' );
				$lang  = is_string( $value ) ? trim( $value ) : '';
			} elseif ( 'META' === $tag && 'viewport' === strtolower( (string) $p->get_attribute( 'name' ) ) ) {
				$zoom = self::viewport_allows_zoom( (string) $p->get_attribute( 'content' ) );
			} elseif ( 'A' === $tag && $links < 5 && null !== $p->get_attribute( 'href' ) ) {
				// A skip link is one of the first links on the page and points to an anchor.
				++$links;
				if ( 0 === strpos( (string) $p->get_attribute( 'href' ), '#' ) && strlen( (string) $p->get_attribute( 'href' ) ) > 1 ) {
					$skip = true;
				}
			}
			if ( 'MAIN' === $tag || 'main' === $p->get_attribute( 'role' ) ) {
				$main = true;
			}
		}

		$checks = array(
			array(
				'id'     => 'lang',
				'status' => $lang ? 'pass' : 'fail',
				'label'  => __( 'Page language is set', 'readwell-bar' ),
				/* translators: %s: language code such as en-US. */
				'detail' => $lang ? sprintf( __( 'The page declares lang="%s".', 'readwell-bar' ), $lang ) : __( 'The <html> tag has no lang attribute, so screen readers may read the page in the wrong language. Your theme should print language_attributes().', 'readwell-bar' ),
			),
			array(
				'id'     => 'zoom',
				'status' => $zoom ? 'pass' : 'fail',
				'label'  => __( 'Visitors can zoom', 'readwell-bar' ),
				'detail' => $zoom ? __( 'The viewport does not block pinch zoom.', 'readwell-bar' ) : __( 'The viewport meta tag blocks zooming (user-scalable=no or a low maximum-scale). Ask your theme author to remove it.', 'readwell-bar' ),
			),
			array(
				'id'     => 'skip',
				'status' => $skip ? 'pass' : 'warn',
				'label'  => __( 'Skip link', 'readwell-bar' ),
				'detail' => $skip ? __( 'One of the first links jumps to a section of the page.', 'readwell-bar' ) : __( 'No "skip to content" link found near the top of the page. Readwell Bar can add one for you (Settings > Accessibility).', 'readwell-bar' ),
			),
			array(
				'id'     => 'main',
				'status' => $main ? 'pass' : 'warn',
				'label'  => __( 'Main content landmark', 'readwell-bar' ),
				'detail' => $main ? __( 'The page marks its main content with <main>.', 'readwell-bar' ) : __( 'No <main> element found, so screen reader users cannot jump straight to the content.', 'readwell-bar' ),
			),
			array(
				'id'     => 'title',
				'status' => '' !== $title ? 'pass' : 'fail',
				'label'  => __( 'Page title', 'readwell-bar' ),
				/* translators: %s: the page title. */
				'detail' => '' !== $title ? sprintf( __( 'The page is titled "%s".', 'readwell-bar' ), $title ) : __( 'The page has no <title>, so visitors cannot tell browser tabs apart and screen readers announce no page name. Your theme should declare title-tag support.', 'readwell-bar' ),
			),
		);

		$meta = self::page_check_meta();
		foreach ( $checks as $i => $check ) {
			$checks[ $i ] = array_merge( $check, $meta[ $check['id'] ] );
		}
		return $checks;
	}

	/**
	 * WCAG reference, severity and the plugin fix (setting key) for each page-level check.
	 *
	 * @return array<string,array{severity:string,wcag:string,wcag_name:string,level:string,doc:string,fix_setting:string}>
	 */
	public static function page_check_meta() {
		return array(
			'lang'  => array(
				'severity'    => 'serious',
				'wcag'        => '3.1.1',
				'wcag_name'   => 'Language of Page',
				'level'       => 'A',
				'doc'         => 'language-of-page',
				'fix_setting' => 'fix_lang',
			),
			'zoom'  => array(
				'severity'    => 'critical',
				'wcag'        => '1.4.4',
				'wcag_name'   => 'Resize Text',
				'level'       => 'AA',
				'doc'         => 'resize-text',
				'fix_setting' => 'fix_zoom',
			),
			'skip'  => array(
				'severity'    => 'moderate',
				'wcag'        => '2.4.1',
				'wcag_name'   => 'Bypass Blocks',
				'level'       => 'A',
				'doc'         => 'bypass-blocks',
				'fix_setting' => 'skip_link',
			),
			'main'  => array(
				'severity'    => 'moderate',
				'wcag'        => '1.3.1',
				'wcag_name'   => 'Info and Relationships',
				'level'       => 'A',
				'doc'         => 'info-and-relationships',
				'fix_setting' => '',
			),
			'title' => array(
				'severity'    => 'serious',
				'wcag'        => '2.4.2',
				'wcag_name'   => 'Page Titled',
				'level'       => 'A',
				'doc'         => 'page-titled',
				'fix_setting' => '',
			),
		);
	}

	/**
	 * Whether a viewport meta content value allows pinch zoom.
	 *
	 * @param string $content The content attribute.
	 * @return bool
	 */
	public static function viewport_allows_zoom( $content ) {
		$content = strtolower( preg_replace( '/\s+/', '', $content ) );
		if ( preg_match( '/user-scalable=(no|0)(?:[,;]|$)/', $content ) ) {
			return false;
		}
		if ( preg_match( '/maximum-scale=([0-9.]+)/', $content, $m ) && (float) $m[1] < 2 ) {
			return false;
		}
		return true;
	}

	/**
	 * Number of published posts to scan.
	 *
	 * @return int
	 */
	private static function count_posts() {
		$total = 0;
		foreach ( self::post_types() as $type ) {
			$counts = wp_count_posts( $type );
			$total += isset( $counts->publish ) ? (int) $counts->publish : 0;
		}
		return $total;
	}

	/**
	 * Published post IDs in a stable order.
	 *
	 * @param int $offset Offset.
	 * @param int $limit  Limit.
	 * @return int[]
	 */
	private static function query_ids( $offset, $limit ) {
		$types = self::post_types();
		if ( ! $types ) {
			return array();
		}
		$query = new WP_Query(
			array(
				'post_type'              => $types,
				'post_status'            => 'publish',
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'fields'                 => 'ids',
				'posts_per_page'         => $limit,
				'offset'                 => $offset,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
			)
		);
		return array_map( 'intval', $query->posts );
	}
}
