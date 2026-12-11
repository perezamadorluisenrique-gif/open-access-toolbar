<?php
/**
 * Admin screens: settings, fixes and statement (Settings > Accessibility) and the
 * checker (Tools > Accessibility Check).
 *
 * @package OpenAccessToolbar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens and AJAX handlers.
 */
class OATB_Admin {

	const SETTINGS_PAGE = 'readwell-bar';
	const CHECK_PAGE    = 'oatb-check';
	const NONCE         = 'oatb_check';

	/**
	 * Hooks the admin.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_oatb_statement', array( $this, 'create_statement' ) );
		add_action( 'wp_ajax_oatb_check_start', array( $this, 'ajax_start' ) );
		add_action( 'wp_ajax_oatb_check_batch', array( $this, 'ajax_batch' ) );
		add_action( 'wp_ajax_oatb_site_check', array( $this, 'ajax_site_check' ) );
	}

	/**
	 * Adds the two screens.
	 */
	public function menu() {
		add_options_page(
			__( 'Accessibility', 'readwell-bar' ),
			__( 'Accessibility', 'readwell-bar' ),
			'manage_options',
			self::SETTINGS_PAGE,
			array( $this, 'render_settings' )
		);
		add_management_page(
			__( 'Accessibility Check', 'readwell-bar' ),
			__( 'Accessibility Check', 'readwell-bar' ),
			'manage_options',
			self::CHECK_PAGE,
			array( $this, 'render_check' )
		);
	}

	/**
	 * Registers the option with the Settings API.
	 */
	public function register_setting() {
		register_setting(
			'oatb',
			OATB_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'OATB_Settings', 'sanitize' ),
				'default'           => OATB_Settings::defaults(),
			)
		);
	}

	/**
	 * Loads the admin script and stylesheet on our screens only.
	 *
	 * @param string $hook Screen hook suffix.
	 */
	public function enqueue( $hook ) {
		if ( 'settings_page_' . self::SETTINGS_PAGE !== $hook && 'tools_page_' . self::CHECK_PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'oatb-admin', OATB_URL . 'assets/admin.css', array(), OATB_VERSION );
		if ( 'tools_page_' . self::CHECK_PAGE === $hook ) {
			wp_enqueue_script( 'oatb-admin', OATB_URL . 'assets/admin.js', array(), OATB_VERSION, true );
			wp_localize_script(
				'oatb-admin',
				'oatbAdmin',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NONCE ),
					'i18n'    => array(
						/* translators: 1: posts checked so far, 2: total posts. */
						'progress' => __( 'Checked %1$d of %2$d', 'readwell-bar' ),
						'done'     => __( 'Check finished. Loading the results...', 'readwell-bar' ),
						'error'    => __( 'The check stopped because of an error. Reload the page and try again.', 'readwell-bar' ),
						'checking' => __( 'Loading and checking the page...', 'readwell-bar' ),
					),
				)
			);
		}
	}

	/**
	 * Settings screen: fixes, the optional toolbar and the statement generator.
	 */
	public function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = OATB_Settings::get();
		$name   = OATB_Settings::OPTION;
		$labels = array(
			'bottom-right' => __( 'Bottom right', 'readwell-bar' ),
			'bottom-left'  => __( 'Bottom left', 'readwell-bar' ),
			'top-right'    => __( 'Top right', 'readwell-bar' ),
			'top-left'     => __( 'Top left', 'readwell-bar' ),
		);
		$sizes  = array(
			'small'  => __( 'Small', 'readwell-bar' ),
			'medium' => __( 'Medium', 'readwell-bar' ),
			'large'  => __( 'Large', 'readwell-bar' ),
		);
		?>
		<div class="wrap oatb-wrap">
			<h1><?php esc_html_e( 'Accessibility', 'readwell-bar' ); ?></h1>
			<p class="oatb-intro">
				<?php esc_html_e( 'Readwell Bar helps you find and fix accessibility problems: a checker for your content and pages, fixes you can switch on, and an accessibility statement template. The visitor toolbar is an optional extra.', 'readwell-bar' ); ?>
				<a href="<?php echo esc_url( admin_url( 'tools.php?page=' . self::CHECK_PAGE ) ); ?>"><?php esc_html_e( 'Check your site for accessibility problems', 'readwell-bar' ); ?></a>
			</p>
			<p class="oatb-intro oatb-limits"><?php esc_html_e( 'Automated checks and fixes cover only part of accessibility. No plugin can make a website compliant with a law such as the ADA or the European Accessibility Act; that depends on your content, your theme and testing by people.', 'readwell-bar' ); ?></p>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'oatb' ); ?>
				<h2><?php esc_html_e( 'Fixes for every visitor', 'readwell-bar' ); ?></h2>
				<p class="oatb-intro"><?php esc_html_e( 'Each fix corrects your pages\' own HTML or CSS for every visitor, with or without the toolbar. They are off until you switch them on, and each one only acts where your theme or content leaves something out.', 'readwell-bar' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Fixes', 'readwell-bar' ); ?></th>
						<td>
							<fieldset class="oatb-fixes">
								<legend class="screen-reader-text"><?php esc_html_e( 'Fixes', 'readwell-bar' ); ?></legend>
								<?php foreach ( OATB_Settings::fixes() as $key => $fix ) : ?>
									<p>
										<label><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="1" <?php checked( $s[ $key ] ); ?>> <?php echo esc_html( $fix['label'] ); ?></label>
										<span class="description oatb-fix-detail">
											<?php echo esc_html( $fix['detail'] ); ?>
											<?php
											/* translators: %s: WCAG success criterion number such as 2.4.1. */
											echo esc_html( sprintf( __( '(WCAG %s)', 'readwell-bar' ), $fix['wcag'] ) );
											?>
										</span>
									</p>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Visitor toolbar (optional)', 'readwell-bar' ); ?></h2>
				<p class="oatb-intro"><?php esc_html_e( 'The toolbar lets each visitor adjust your site to how they read best: text size, spacing, contrast, a plainer font and more. It does not fix problems in your site; the checker and the fixes above do that. Visitors\' choices stay in their own browser: no cookies, no account and nothing sent to any server.', 'readwell-bar' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Toolbar', 'readwell-bar' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show the accessibility toolbar to visitors', 'readwell-bar' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Tools', 'readwell-bar' ); ?></th>
						<td>
							<fieldset class="oatb-tools">
								<legend class="screen-reader-text"><?php esc_html_e( 'Tools', 'readwell-bar' ); ?></legend>
								<?php foreach ( OATB_Settings::tools() as $key => $label ) : ?>
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[tools][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $s['tools'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oatb-position"><?php esc_html_e( 'Button position', 'readwell-bar' ); ?></label></th>
						<td>
							<select id="oatb-position" name="<?php echo esc_attr( $name ); ?>[position]">
								<?php foreach ( $labels as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oatb-size"><?php esc_html_e( 'Button size', 'readwell-bar' ); ?></label></th>
						<td>
							<select id="oatb-size" name="<?php echo esc_attr( $name ); ?>[size]">
								<?php foreach ( $sizes as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['size'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oatb-color"><?php esc_html_e( 'Button color', 'readwell-bar' ); ?></label></th>
						<td>
							<input type="color" id="oatb-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>">
							<p class="description"><?php esc_html_e( 'The icon is drawn in black or white, whichever has more contrast with this color.', 'readwell-bar' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Phones', 'readwell-bar' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[hide_on_mobile]" value="1" <?php checked( $s['hide_on_mobile'] ); ?>> <?php esc_html_e( 'Hide the toolbar on small screens', 'readwell-bar' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="oatb-statement"><?php esc_html_e( 'Accessibility statement', 'readwell-bar' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( $name ) . '[statement_page]',
									'id'                => 'oatb-statement',
									'selected'          => (int) $s['statement_page'],
									'show_option_none'  => esc_html__( '(none)', 'readwell-bar' ),
									'option_none_value' => '0',
									'post_status'       => array( 'publish', 'draft' ),
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'A published page chosen here is linked from the toolbar.', 'readwell-bar' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php $this->render_statement_form(); ?>
		</div>
		<?php
	}

	/**
	 * The accessibility statement generator form.
	 */
	private function render_statement_form() {
		$d = OATB_Statement::get();
		if ( '' === $d['org'] ) {
			$d['org'] = (string) get_bloginfo( 'name' );
		}
		$selects = array(
			'standard' => array( __( 'Standard you aim for', 'readwell-bar' ), OATB_Statement::standards() ),
			'status'   => array( __( 'How well the site meets it today', 'readwell-bar' ), OATB_Statement::statuses() ),
			'method'   => array( __( 'How you checked', 'readwell-bar' ), OATB_Statement::methods() ),
			'region'   => array( __( 'Where your visitors are', 'readwell-bar' ), OATB_Statement::regions() ),
		);
		$texts   = array(
			'org'           => array( __( 'Organization or site name', 'readwell-bar' ), 'text', '' ),
			'email'         => array( __( 'Email for accessibility feedback', 'readwell-bar' ), 'email', '' ),
			'phone'         => array( __( 'Phone (optional)', 'readwell-bar' ), 'text', '' ),
			'response_time' => array( __( 'How fast you reply', 'readwell-bar' ), 'text', __( 'for example: 5 business days', 'readwell-bar' ) ),
			'authority'     => array( __( 'Enforcement authority (EU only)', 'readwell-bar' ), 'text', __( 'name and website of the national authority', 'readwell-bar' ) ),
		);
		?>
		<h2 id="oatb-statement-generator"><?php esc_html_e( 'Accessibility statement generator', 'readwell-bar' ); ?></h2>
		<p class="oatb-intro"><?php esc_html_e( 'Fill in what you know and create a draft page. It follows the structure the W3C recommends: your commitment, how well the site meets the standard, known limitations, how visitors can report a problem and, for the EU, where they can complain. Review the draft, complete the parts in [brackets] and publish it when it is accurate.', 'readwell-bar' ); ?></p>
		<div class="oatb-note">
			<p><strong><?php esc_html_e( 'This is a template, not legal advice.', 'readwell-bar' ); ?></strong> <?php esc_html_e( 'It does not make your site compliant with any law, and it does not guarantee that the statement meets the rules that apply to you. Only describe what is true for your site, and ask a lawyer or an accessibility expert if you are unsure.', 'readwell-bar' ); ?></p>
		</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="oatb_statement">
			<?php wp_nonce_field( 'oatb_statement' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $texts as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="oatb-st-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td><input class="regular-text" type="<?php echo esc_attr( $field[1] ); ?>" id="oatb-st-<?php echo esc_attr( $key ); ?>" name="oatb_statement[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $d[ $key ] ); ?>" placeholder="<?php echo esc_attr( $field[2] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $selects as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="oatb-st-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<select id="oatb-st-<?php echo esc_attr( $key ); ?>" name="oatb_statement[<?php echo esc_attr( $key ); ?>]">
								<?php foreach ( $field[1] as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $d[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if ( 'status' === $key ) : ?>
								<p class="description"><?php esc_html_e( 'Choose "Fully conforms" only if a complete review, automated and by people, confirms it. Automated checks alone cannot.', 'readwell-bar' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<th scope="row"><label for="oatb-st-measures"><?php esc_html_e( 'What you have done', 'readwell-bar' ); ?></label></th>
					<td><textarea class="large-text" rows="3" id="oatb-st-measures" name="oatb_statement[measures]"><?php echo esc_textarea( $d['measures'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="oatb-st-limitations"><?php esc_html_e( 'Known limitations', 'readwell-bar' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="3" id="oatb-st-limitations" name="oatb_statement[limitations]"><?php echo esc_textarea( $d['limitations'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. The Accessibility Check can help you find them.', 'readwell-bar' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Create draft statement page', 'readwell-bar' ), 'secondary', 'oatb-statement-submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * Creates the draft statement page from the form and opens it in the editor.
	 */
	public function create_statement() {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'readwell-bar' ), 403 );
		}
		check_admin_referer( 'oatb_statement' );

		$raw  = isset( $_POST['oatb_statement'] ) && is_array( $_POST['oatb_statement'] ) ? wp_unslash( $_POST['oatb_statement'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized by OATB_Statement::sanitize() on the next line.
		$data = OATB_Statement::sanitize( $raw );
		if ( '' === $data['org'] ) {
			$data['org'] = (string) get_bloginfo( 'name' );
		}
		update_option( OATB_Statement::OPTION, $data, false );

		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Accessibility statement', 'readwell-bar' ),
				'post_content' => OATB_Statement::content( $data, wp_date( get_option( 'date_format' ) ) ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}

		$settings                   = OATB_Settings::get();
		$settings['statement_page'] = $id;
		update_option( OATB_Settings::OPTION, $settings );

		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		exit;
	}

	/**
	 * Prints a severity badge.
	 *
	 * @param string $severity Severity key.
	 */
	private static function severity_badge( $severity ) {
		$levels = OATB_Checker::severities();
		if ( ! isset( $levels[ $severity ] ) ) {
			return;
		}
		printf( '<span class="oatb-badge oatb-sev-%1$s">%2$s</span> ', esc_attr( $severity ), esc_html( $levels[ $severity ] ) );
	}

	/**
	 * "WCAG 2.2: 1.1.1 Non-text Content (A)" linked to the W3C explanation.
	 *
	 * @param array<string,string> $type Issue type or page check with wcag, wcag_name, level and doc.
	 * @return string HTML.
	 */
	private static function wcag_link( array $type ) {
		if ( empty( $type['wcag'] ) ) {
			return '';
		}
		$text = trim( sprintf( 'WCAG 2.2: %s %s (%s)', $type['wcag'], isset( $type['wcag_name'] ) ? $type['wcag_name'] : '', isset( $type['level'] ) ? $type['level'] : '' ) );
		$url  = OATB_Checker::wcag_url( $type );
		if ( '' === $url ) {
			return '<span class="oatb-wcag">' . esc_html( $text ) . '</span>';
		}
		return '<a class="oatb-wcag" href="' . esc_url( $url ) . '">' . esc_html( $text ) . '</a>';
	}

	/**
	 * Accessibility Check screen.
	 */
	public function render_check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$results  = OATB_Scanner::results();
		$types    = OATB_Checker::types();
		$counts   = array_fill_keys( array_keys( $types ), 0 );
		$unlisted = 0;
		foreach ( $results['posts'] as $post ) {
			foreach ( $post['issues'] as $issue ) {
				if ( isset( $counts[ $issue['type'] ] ) ) {
					++$counts[ $issue['type'] ];
				}
			}
			$unlisted += (int) ( $post['more'] ?? 0 );
		}
		$total_issues = array_sum( $counts ) + $unlisted;
		$order        = OATB_Checker::sort_by_severity( array_keys( array_filter( $counts ) ) );
		?>
		<div class="wrap oatb-wrap">
			<h1><?php esc_html_e( 'Accessibility Check', 'readwell-bar' ); ?></h1>
			<p class="oatb-intro"><?php esc_html_e( 'Finds common problems that make your site harder to use with a screen reader, a keyboard or zoom, explains each one in plain words with its WCAG 2.2 reference, and says how to fix it. Automated checks catch only part of what matters, so also test your site with a keyboard and a screen reader.', 'readwell-bar' ); ?>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::SETTINGS_PAGE ) ); ?>"><?php esc_html_e( 'Fixes you can switch on', 'readwell-bar' ); ?></a>
			</p>

			<div class="oatb-card">
				<h2><?php esc_html_e( 'Content', 'readwell-bar' ); ?></h2>
				<p><?php esc_html_e( 'Checks the content of each published post, page and other public item, one by one.', 'readwell-bar' ); ?></p>
				<?php if ( $results['finished'] ) : ?>
					<p>
						<?php
						printf(
							/* translators: 1: number of posts, 2: date and time. */
							esc_html__( 'Last check: %1$s posts and pages on %2$s.', 'readwell-bar' ),
							esc_html( number_format_i18n( $results['total'] ) ),
							esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $results['finished'] ) )
						);
						?>
					</p>
				<?php elseif ( $results['started'] ) : ?>
					<p><?php esc_html_e( 'The last check did not finish. Run it again to see complete results.', 'readwell-bar' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Your content has not been checked yet.', 'readwell-bar' ); ?></p>
				<?php endif; ?>
				<p>
					<button type="button" class="button button-primary" id="oatb-start"><?php echo esc_html( $results['started'] ? __( 'Check again', 'readwell-bar' ) : __( 'Check my content', 'readwell-bar' ) ); ?></button>
				</p>
				<div id="oatb-progress" class="oatb-progress" hidden>
					<progress max="100" value="0"></progress>
					<p role="status" aria-live="polite"></p>
				</div>
			</div>

			<?php if ( $results['finished'] ) : ?>
				<div class="oatb-card">
					<?php if ( 0 === $total_issues ) : ?>
						<p class="oatb-ok"><?php esc_html_e( 'No problems found in your content by the automated checks.', 'readwell-bar' ); ?></p>
					<?php else : ?>
						<h2>
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: "N problems" text, 2: "N items" text. */
									__( '%1$s found in %2$s', 'readwell-bar' ),
									/* translators: %s: number of problems. */
									sprintf( _n( '%s problem', '%s problems', $total_issues, 'readwell-bar' ), number_format_i18n( $total_issues ) ),
									/* translators: %s: number of posts or pages. */
									sprintf( _n( '%s item', '%s items', count( $results['posts'] ), 'readwell-bar' ), number_format_i18n( count( $results['posts'] ) ) )
								)
							);
							?>
						</h2>
						<ul class="oatb-summary">
							<?php foreach ( $order as $type ) : ?>
								<li>
									<?php self::severity_badge( $types[ $type ]['severity'] ?? '' ); ?>
									<strong><?php echo esc_html( number_format_i18n( $counts[ $type ] ) ); ?></strong>
									<?php echo esc_html( $types[ $type ]['label'] ); ?>
									<span class="oatb-fix">
										<?php echo esc_html( $types[ $type ]['why'] ?? '' ); ?>
										<strong><?php esc_html_e( 'How to fix:', 'readwell-bar' ); ?></strong> <?php echo esc_html( $types[ $type ]['fix'] ); ?>
										<?php echo wp_kses_post( self::wcag_link( $types[ $type ] ) ); ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
						<?php if ( ! empty( $results['omitted'] ) ) : ?>
							<p class="description">
								<?php
								/* translators: 1: number of items listed, 2: number of further items with problems. */
								echo esc_html( sprintf( __( 'The first %1$s items with problems are listed below. %2$s more have problems too; fix these first and check again to see them.', 'readwell-bar' ), number_format_i18n( OATB_Scanner::MAX_POSTS ), number_format_i18n( $results['omitted'] ) ) );
								?>
							</p>
						<?php endif; ?>
						<table class="widefat striped oatb-results">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Item', 'readwell-bar' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Problems', 'readwell-bar' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $results['posts'] as $post_id => $post ) : ?>
									<tr>
										<td>
											<strong><?php echo esc_html( '' !== $post['title'] ? $post['title'] : __( '(no title)', 'readwell-bar' ) ); ?></strong>
											<div class="oatb-meta"><?php echo esc_html( self::type_label( $post['type'] ) ); ?></div>
											<div class="row-actions visible">
												<?php if ( current_user_can( 'edit_post', $post_id ) ) : ?>
													<a href="<?php echo esc_url( (string) get_edit_post_link( $post_id ) ); ?>"><?php esc_html_e( 'Edit', 'readwell-bar' ); ?></a> |
												<?php endif; ?>
												<a href="<?php echo esc_url( (string) get_permalink( $post_id ) ); ?>"><?php esc_html_e( 'View', 'readwell-bar' ); ?></a>
											</div>
										</td>
										<td>
											<?php self::render_issue_list( $post['issues'], (int) ( $post['more'] ?? 0 ) ); ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="oatb-card">
				<h2><?php esc_html_e( 'Full page', 'readwell-bar' ); ?></h2>
				<p><?php esc_html_e( 'Loads one page of your site as visitors get it, theme and plugins included, and checks it whole: the page language, zoom, skip link, main landmark and title, and every link, image, heading and field on the page.', 'readwell-bar' ); ?></p>
				<p>
					<?php
					$oatb_pages = wp_dropdown_pages(
						array(
							'name'              => 'oatb_site_page',
							'id'                => 'oatb-site-page',
							'show_option_none'  => esc_html__( 'Home page', 'readwell-bar' ),
							'option_none_value' => '0',
							'echo'              => 0,
						)
					);
					if ( '' !== $oatb_pages ) :
						?>
						<label for="oatb-site-page"><?php esc_html_e( 'Page to check', 'readwell-bar' ); ?></label>
						<?php
						// wp_dropdown_pages() builds and escapes this <select>; only its markup is allowed through.
						echo wp_kses(
							$oatb_pages,
							array(
								'select' => array(
									'name' => true,
									'id'   => true,
								),
								'option' => array(
									'value'    => true,
									'selected' => true,
									'class'    => true,
								),
							)
						);
					endif;
					?>
					<button type="button" class="button" id="oatb-site-check"><?php esc_html_e( 'Check this page', 'readwell-bar' ); ?></button>
				</p>
				<div id="oatb-site-results" aria-live="polite"></div>
			</div>

			<?php
			/**
			 * Fires at the end of the Accessibility Check screen, inside its wrapper.
			 *
			 * @param array<string,mixed> $results The stored content check results.
			 */
			do_action( 'oatb_check_screen_after', $results );
			?>
		</div>
		<?php
	}

	/**
	 * Prints a list of issues with severity and context.
	 *
	 * @param array<int,array{type:string,context:string}> $issues Issues.
	 * @param int                                          $more   Further issues not listed.
	 */
	private static function render_issue_list( array $issues, $more = 0 ) {
		$types = OATB_Checker::types();
		echo '<ul class="oatb-issues">';
		foreach ( $issues as $issue ) {
			$type = isset( $types[ $issue['type'] ] ) ? $types[ $issue['type'] ] : array();
			echo '<li>';
			self::severity_badge( $type['severity'] ?? '' );
			echo esc_html( isset( $type['label'] ) ? $type['label'] : $issue['type'] );
			if ( '' !== $issue['context'] ) {
				echo ' <code>' . esc_html( $issue['context'] ) . '</code>';
			}
			echo '</li>';
		}
		if ( $more > 0 ) {
			/* translators: %s: number of further problems. */
			echo '<li>' . esc_html( sprintf( __( 'and %s more', 'readwell-bar' ), number_format_i18n( $more ) ) ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Post type singular label.
	 *
	 * @param string $type Post type.
	 * @return string
	 */
	private static function type_label( $type ) {
		$object = get_post_type_object( $type );
		return $object ? $object->labels->singular_name : $type;
	}

	/**
	 * Common guard for the AJAX handlers.
	 */
	private function guard() {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to do that.', 'readwell-bar' ) ), 403 );
		}
	}

	/**
	 * Starts a content check.
	 */
	public function ajax_start() {
		$this->guard();
		wp_send_json_success( array( 'total' => OATB_Scanner::start() ) );
	}

	/**
	 * Checks the next batch of posts.
	 */
	public function ajax_batch() {
		$this->guard();
		$offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		wp_send_json_success( OATB_Scanner::batch( $offset ) );
	}

	/**
	 * Runs the full-page check on one page and returns the results as HTML.
	 */
	public function ajax_site_check() {
		$this->guard();
		$page   = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		$result = OATB_Scanner::site_check( $page );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					/* translators: %s: error message. */
					'html' => '<p class="oatb-fail">' . esc_html( sprintf( __( 'Could not load the page: %s', 'readwell-bar' ), $result->get_error_message() ) ) . '</p>',
				)
			);
		}

		ob_start();
		self::render_page_check( $result, OATB_Settings::get() );
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * Prints the result of a full-page check.
	 *
	 * @param array<string,mixed> $result   Result of OATB_Scanner::site_check().
	 * @param array<string,mixed> $settings Plugin settings.
	 */
	private static function render_page_check( array $result, array $settings ) {
		$status = array(
			'pass' => __( 'Pass', 'readwell-bar' ),
			'warn' => __( 'Check', 'readwell-bar' ),
			'fail' => __( 'Problem', 'readwell-bar' ),
		);
		$fixes  = OATB_Settings::fixes();
		echo '<p class="oatb-meta">' . esc_html( (string) $result['url'] ) . '</p>';
		echo '<ul class="oatb-site">';
		foreach ( (array) $result['checks'] as $check ) {
			$fix_key = isset( $check['fix_setting'] ) ? (string) $check['fix_setting'] : '';
			if ( 'skip' === $check['id'] && 'pass' !== $check['status'] && ! empty( $settings['skip_link'] ) ) {
				// The skip link is added in the browser, so the HTML loaded here does not show it.
				$check['status'] = 'pass';
				$check['detail'] = __( 'Readwell Bar adds a skip link for visitors (the fix is on).', 'readwell-bar' );
			}
			$state = isset( $status[ $check['status'] ] ) ? $check['status'] : 'warn';
			printf(
				'<li class="oatb-%1$s"><span class="oatb-badge">%2$s</span> <strong>%3$s</strong><br>%4$s',
				esc_attr( $state ),
				esc_html( $status[ $state ] ),
				esc_html( $check['label'] ),
				esc_html( $check['detail'] )
			);
			if ( 'pass' !== $state && '' !== $fix_key && isset( $fixes[ $fix_key ] ) && empty( $settings[ $fix_key ] ) ) {
				/* translators: %s: name of the fix. */
				echo '<br><em>' . esc_html( sprintf( __( 'Readwell Bar can fix this: switch on "%s" in Settings > Accessibility.', 'readwell-bar' ), $fixes[ $fix_key ]['label'] ) ) . '</em>';
			}
			echo ' ' . wp_kses_post( self::wcag_link( $check ) ) . '</li>';
		}
		echo '</ul>';

		$issues = (array) $result['issues'];
		if ( ! $issues ) {
			echo '<p class="oatb-ok oatb-page-issues">' . esc_html__( 'No problems found in the page\'s links, images, headings and fields by the automated checks.', 'readwell-bar' ) . '</p>';
			return;
		}
		$types = OATB_Checker::types();
		$found = array();
		foreach ( $issues as $issue ) {
			$found[ $issue['type'] ][] = $issue;
		}
		echo '<h3>' . esc_html(
			/* translators: %s: number of problems. */
			sprintf( _n( '%s problem in the page\'s elements', '%s problems in the page\'s elements', count( $issues ), 'readwell-bar' ), number_format_i18n( count( $issues ) ) )
		) . '</h3>';
		echo '<ul class="oatb-summary oatb-page-issues">';
		foreach ( OATB_Checker::sort_by_severity( array_keys( $found ) ) as $type_id ) {
			$type = isset( $types[ $type_id ] ) ? $types[ $type_id ] : array(
				'label' => $type_id,
				'fix'   => '',
			);
			echo '<li>';
			self::severity_badge( $type['severity'] ?? '' );
			echo '<strong>' . esc_html( number_format_i18n( count( $found[ $type_id ] ) ) ) . '</strong> ' . esc_html( $type['label'] );
			echo '<span class="oatb-fix">' . esc_html( $type['why'] ?? '' ) . ' <strong>' . esc_html__( 'How to fix:', 'readwell-bar' ) . '</strong> ' . esc_html( $type['fix'] ) . ' ' . wp_kses_post( self::wcag_link( $type ) ) . '</span>';
			$contexts = array_slice( array_filter( array_unique( array_column( $found[ $type_id ], 'context' ) ) ), 0, 5 );
			foreach ( $contexts as $context ) {
				echo ' <code>' . esc_html( $context ) . '</code>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
}
