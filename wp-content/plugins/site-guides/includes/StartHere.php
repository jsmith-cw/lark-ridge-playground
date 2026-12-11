<?php
/**
 * Start here: the first screen someone sees after opening the demo link.
 *
 * A top-level admin page that says what the site is and offers a short tour,
 * each step linking straight to the right screen and to its guide. Guides are
 * read on the same page (`&guide=<slug>`, see Reader), and `&open=<type>:<slug>`
 * redirects to one post's editor (see Links).
 *
 * The Playground link should land on admin.php?page=start-here.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class StartHere {

	public const SLUG       = 'start-here';
	public const CAPABILITY = 'edit_posts';

	private const STYLE = 'site-guides-admin';

	public static function register(): void {
		// Before core adds the Guides post type under this menu (admin_menu, 10).
		add_action( 'admin_menu', array( self::class, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'submenu_file', array( self::class, 'submenu_file' ) );
	}

	public static function url( array $args = array() ): string {
		return add_query_arg( array( 'page' => self::SLUG ) + $args, admin_url( 'admin.php' ) );
	}

	public static function menu(): void {
		$hook = add_menu_page(
			__( 'Start here', 'site-guides' ),
			__( 'Start here', 'site-guides' ),
			self::CAPABILITY,
			self::SLUG,
			array( self::class, 'render' ),
			'dashicons-welcome-learn-more',
			3
		);
		add_submenu_page( self::SLUG, __( 'Start here', 'site-guides' ), __( 'Start here', 'site-guides' ), self::CAPABILITY, self::SLUG );
		add_action( 'load-' . $hook, array( self::class, 'load' ) );
	}

	/**
	 * Redirects `&open=` links before any output.
	 */
	public static function load(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A link that only navigates.
		$target = isset( $_GET['open'] ) ? sanitize_text_field( wp_unslash( $_GET['open'] ) ) : '';
		if ( '' === $target ) {
			add_filter( 'admin_title', array( Reader::class, 'admin_title' ) );
			return;
		}
		$url = Links::open_target( $target );
		wp_safe_redirect( $url ?? self::url( array( 'missing' => $target ) ) );
		exit;
	}

	public static function enqueue( string $hook_suffix ): void {
		$screen = get_current_screen();
		$ours   = 'toplevel_page_' . self::SLUG === $hook_suffix
			|| 'index.php' === $hook_suffix
			|| ( $screen && isset( ScreenLinks::screens()[ $screen->id ] ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( self::STYLE, plugins_url( 'assets/admin.css', FILE ), array(), VERSION );
	}

	/**
	 * Highlights Guides in the menu while a guide is being read.
	 */
	public static function submenu_file( ?string $submenu_file ): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( isset( $_GET['page'], $_GET['guide'] ) && self::SLUG === $_GET['page'] ) {
			return 'edit.php?post_type=' . PostType::NAME;
		}
		return $submenu_file;
	}

	public static function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( isset( $_GET['guide'] ) ) {
			Reader::render( sanitize_title( wp_unslash( $_GET['guide'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$guides = PostType::published();
		?>
		<div class="wrap site-guides">
			<h1><?php esc_html_e( 'Start here', 'site-guides' ); ?></h1>
			<?php self::missing_notice(); ?>

			<div class="site-guides-intro">
				<p class="site-guides-lead">
					<?php esc_html_e( 'Lark Ridge Insurance is a made-up insurer with 61 made-up local agents in real towns. This site is a concept: one way Lark Ridge’s marketing team could run its website in WordPress.', 'site-guides' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Agent details arrive from the company’s agent system and stay in step with it. Marketing adds everything else in the block editor: promotions, ratings, teams, maps, and landing pages built from ready-made layouts. Visitors find the right agent, and every quote request is credited to the agent and the campaign that earned it.', 'site-guides' ); ?>
				</p>
				<p>
					<?php
					if ( self::is_playground() ) {
						esc_html_e( 'This copy of the site runs in your browser and belongs to you alone. Try anything: nothing you change reaches anyone else. Playground keeps your copy in this browser so you can come back to it, and opening the demo link again starts a fresh one.', 'site-guides' );
					} else {
						esc_html_e( 'Nothing here is real, so try anything.', 'site-guides' );
					}
					?>
				</p>
			</div>

			<h2 id="tour"><?php esc_html_e( 'Take the tour', 'site-guides' ); ?></h2>
			<p class="site-guides-section-intro"><?php esc_html_e( 'Eight things to try, about 25 minutes in all. Each button opens the right screen. The guide beside it walks you through what you’ll see.', 'site-guides' ); ?></p>

			<ol class="site-guides-tour">
				<?php foreach ( self::tour() as $step ) : ?>
					<?php $guide = $step['guide'] ? Reader::find( $step['guide'] ) : null; ?>
					<li class="card site-guides-step">
						<h3><?php echo esc_html( $step['title'] ); ?></h3>
						<p><?php echo esc_html( $step['text'] ); ?></p>
						<p class="site-guides-where"><?php echo esc_html( $step['where'] ); ?></p>
						<p class="site-guides-actions">
							<a class="button button-primary" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['action'] ); ?></a>
							<?php if ( $guide ) : ?>
								<a class="button" href="<?php echo esc_url( Reader::url( $guide ) ); ?>">
									<?php esc_html_e( 'Read the guide', 'site-guides' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $guide ) ); ?></span>
								</a>
								<?php // Only for guides that have the section, so an edited guide never gets a dead link. ?>
								<?php if ( str_contains( $guide->post_content, 'id="for-developers"' ) ) : ?>
									<a class="button" href="<?php echo esc_url( Reader::url( $guide ) . '#for-developers' ); ?>">
										<?php esc_html_e( 'For developers', 'site-guides' ); ?><span class="screen-reader-text">: <?php echo esc_html( get_the_title( $guide ) ); ?></span>
									</a>
								<?php endif; ?>
							<?php endif; ?>
						</p>
					</li>
				<?php endforeach; ?>
			</ol>

			<h2 id="guides"><?php esc_html_e( 'Guides', 'site-guides' ); ?></h2>
			<?php if ( $guides ) : ?>
				<ul class="site-guides-list">
					<?php foreach ( $guides as $guide ) : ?>
						<li>
							<a href="<?php echo esc_url( Reader::url( $guide ) ); ?>"><?php echo esc_html( get_the_title( $guide ) ); ?></a>
							<?php if ( has_excerpt( $guide ) ) : ?>
								<span class="description"><?php echo esc_html( get_the_excerpt( $guide ) ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'No guides yet.', 'site-guides' ); ?></p>
			<?php endif; ?>
			<p class="site-guides-section-intro">
				<?php
				printf(
					/* translators: %s: link to the Guides list. */
					esc_html__( 'These guides are ordinary WordPress content, written in the same block editor as the rest of the site. Open one in the editor to see how it’s made, or add your own under %s.', 'site-guides' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=' . PostType::NAME ) ) . '">' . esc_html__( 'Start here > Guides', 'site-guides' ) . '</a>'
				);
				?>
			</p>

			<h2 id="help"><?php esc_html_e( 'Help is built in', 'site-guides' ); ?></h2>
			<ul class="site-guides-help">
				<li><?php esc_html_e( 'Every block and layout explains itself. Open the block inserter (the + button) and hover over one to read what it’s for.', 'site-guides' ); ?></li>
				<li><?php esc_html_e( 'Screens with a guide show a link to it at the top, like the one on Agents > Sync.', 'site-guides' ); ?></li>
				<li><?php esc_html_e( 'Lost? Start here is in the bar at the top of every screen, and second in the admin menu.', 'site-guides' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * The tour, in order. Each step opens one screen and names its guide.
	 *
	 * @return array<int, array{title: string, text: string, where: string, action: string, url: string, guide: string}>
	 */
	public static function tour(): array {
		$steps = array(
			array(
				'title'  => __( 'See where agent details come from', 'site-guides' ),
				'text'   => __( 'Look at what the agent system is sending, then press Sync agents. Names, phones and offices update; nothing your team wrote is touched.', 'site-guides' ),
				'where'  => __( 'In the menu: Agents > Sync', 'site-guides' ),
				'action' => __( 'Open the Sync page', 'site-guides' ),
				'url'    => admin_url( 'edit.php?post_type=agent&page=agent-directory-sync' ),
				'guide'  => 'sync-agents',
			),
			array(
				'title'  => __( 'Add to an agent’s profile', 'site-guides' ),
				'text'   => __( 'Karen Ostlie has three offices. Her details from the agent system are locked; add a promotion or her team below them.', 'site-guides' ),
				'where'  => __( 'In the menu: Agents > All Agents', 'site-guides' ),
				'action' => __( 'Edit Karen Ostlie’s profile', 'site-guides' ),
				'url'    => Links::open( 'agent:karen-ostlie' ),
				'guide'  => 'enrich-an-agent-profile',
			),
			array(
				'title'  => __( 'Search like a visitor', 'site-guides' ),
				'text'   => __( 'There are two agents named John Olson. Then try Bill Hagen, a single letter, a misspelling or a town like Minot.', 'site-guides' ),
				'where'  => __( 'On the public site: Find an agent', 'site-guides' ),
				'action' => __( 'Open the agent finder', 'site-guides' ),
				'url'    => home_url( '/find-an-agent/?q=john+olson' ),
				'guide'  => 'how-the-agent-finder-works',
			),
			array(
				'title'  => __( 'Ask for a quote', 'site-guides' ),
				'text'   => __( 'Start from Bill Hagen’s page, as if you came from an email, and press Get a quote. The confirmation shows who gets the request and why.', 'site-guides' ),
				'where'  => __( 'On the public site: any agent’s page', 'site-guides' ),
				'action' => __( 'Open Bill Hagen’s page', 'site-guides' ),
				'url'    => home_url( '/agents/william-hagen/?utm_source=newsletter&utm_medium=email&utm_campaign=farm-checkup' ),
				'guide'  => 'follow-a-lead',
			),
			array(
				'title'  => __( 'Build a landing page', 'site-guides' ),
				'text'   => __( 'Open the + inserter, choose Patterns > Lark Ridge pages and pick a starter layout. Write your own headline, then switch the hero between its four styles.', 'site-guides' ),
				'where'  => __( 'In the menu: Pages > Add Page', 'site-guides' ),
				'action' => __( 'Start a new page', 'site-guides' ),
				'url'    => admin_url( 'post-new.php?post_type=page' ),
				'guide'  => 'build-a-landing-page',
			),
			array(
				'title'  => __( 'Change the whole site’s look', 'site-guides' ),
				'text'   => __( 'Try the three site looks: Kitchen Table, Section Line and County Road. Hover over each to see its name. Every page follows, and nothing needs rewriting.', 'site-guides' ),
				'where'  => __( 'In the menu: Appearance > Editor > Styles > Browse styles', 'site-guides' ),
				'action' => __( 'Browse site looks', 'site-guides' ),
				'url'    => admin_url( 'site-editor.php?p=%2Fstyles&section=%2Fvariations' ),
				'guide'  => 'build-a-landing-page',
			),
			array(
				'title'  => __( 'Send a page for review', 'site-guides' ),
				'text'   => __( 'A draft is already waiting for review, with notes from Compliance and the business. Reply to a note, copy the review link, and open it logged out to see what reviewers see.', 'site-guides' ),
				'where'  => __( 'In the editor: All notes (the speech bubble) in the top bar, and the Review panel in the sidebar', 'site-guides' ),
				'action' => __( 'Open the page waiting for review', 'site-guides' ),
				'url'    => Links::open( 'page:farm-and-ranch' ),
				'guide'  => 'send-a-page-for-review',
			),
			array(
				'title'  => __( 'Add your own pictures', 'site-guides' ),
				'text'   => __( 'Put a picture of your own on a new page, crop it in the editor, and describe it for people who can’t see it.', 'site-guides' ),
				'where'  => __( 'In the menu: Pages > Add Page', 'site-guides' ),
				'action' => __( 'Add a page', 'site-guides' ),
				'url'    => admin_url( 'post-new.php?post_type=page' ),
				'guide'  => 'add-images',
			),
		);

		/**
		 * Filters the Start here tour.
		 *
		 * @param array $steps Steps in order: title, text, where, action, url, guide (a guide slug or '').
		 */
		return (array) apply_filters( 'site_guides_tour', $steps );
	}

	/**
	 * Whether this copy runs in WordPress Playground (in the visitor's own browser).
	 */
	public static function is_playground(): bool {
		$playground = defined( 'SITE_GUIDES_PLAYGROUND' )
			? (bool) SITE_GUIDES_PLAYGROUND
			: str_contains( (string) ( $_SERVER['SERVER_SOFTWARE'] ?? '' ), 'PHP.wasm' );
		/**
		 * Filters whether Start here describes this site as a Playground copy.
		 *
		 * @param bool $playground Detected value.
		 */
		return (bool) apply_filters( 'site_guides_is_playground', $playground );
	}

	/**
	 * After an `&open=` link whose post doesn't exist, says what to do instead.
	 */
	private static function missing_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$missing = isset( $_GET['missing'] ) ? sanitize_text_field( wp_unslash( $_GET['missing'] ) ) : '';
		if ( '' === $missing ) {
			return;
		}
		if ( str_starts_with( $missing, 'agent:' ) ) {
			$message = sprintf(
				/* translators: %s: link to Agents > Sync. */
				esc_html__( 'That agent’s profile isn’t on this site yet. Sync agents first: %s', 'site-guides' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=agent&page=agent-directory-sync' ) ) . '">' . esc_html__( 'Agents > Sync', 'site-guides' ) . '</a>'
			);
		} else {
			$message = sprintf(
				/* translators: %s: link to Pages. */
				esc_html__( 'That page isn’t on this site yet. Pick another one from %s.', 'site-guides' ),
				'<a href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'Pages', 'site-guides' ) . '</a>'
			);
		}
		echo '<div class="notice notice-warning"><p>' . wp_kses( $message, array( 'a' => array( 'href' => array() ) ) ) . '</p></div>';
	}
}
