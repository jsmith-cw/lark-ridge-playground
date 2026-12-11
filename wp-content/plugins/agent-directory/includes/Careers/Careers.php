<?php
/**
 * Job openings from the HR system's job feed, and the Careers page.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Careers;

use AgentDirectory\Search\FinderPage;
use AgentDirectory\Source\SourceException;

defined( 'ABSPATH' ) || exit;

/**
 * How a job reaches the site:
 *
 * 1. The HR system publishes its open jobs as a feed. IT owns that
 *    connection: a JobSource adapter (see JobSource) that reads the feed.
 *    On this site it's MockJobSource, reading data/jobs.json.
 * 2. Marketing places the Job openings block on any page, and chooses a
 *    department and how many jobs to show in its settings.
 * 3. The block lists the jobs open at that moment, each linking to the
 *    job's page on the HR system, where people apply. Nothing is copied
 *    into WordPress, so a job closed in the HR system leaves the site too.
 *
 * `wp agents setup-pages` creates a Careers page holding the block.
 */
final class Careers {

	public const SLUG = 'careers';

	public const BLOCK = 'agent-directory/job-openings';

	public static function register(): void {
		add_action( 'agent_directory_setup_pages', array( self::class, 'setup_page' ), 30, 0 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
	}

	/**
	 * The connector to the HR system's job feed.
	 *
	 * A real adapter plugs in here: return a JobSource from the
	 * `agent_directory_job_source` filter, or replace the default below.
	 */
	public static function source(): JobSource {
		$source = apply_filters( 'agent_directory_job_source', null );
		if ( $source instanceof JobSource ) {
			return $source;
		}
		return new MockJobSource( \AgentDirectory\DIR . '/data/jobs.json' );
	}

	/**
	 * Every open job, or null when the feed can't be read.
	 *
	 * @return JobRecord[]|null
	 */
	public static function open_jobs(): ?array {
		try {
			return self::source()->open_jobs();
		} catch ( SourceException $e ) {
			return null;
		}
	}

	/**
	 * Departments with open jobs, by name.
	 *
	 * @param JobRecord[] $jobs Open jobs.
	 * @return array<string, string> Names, keyed by slug.
	 */
	public static function departments( array $jobs ): array {
		$departments = array();
		foreach ( $jobs as $job ) {
			if ( '' !== $job->department ) {
				$departments[ $job->department_slug() ] = $job->department;
			}
		}
		asort( $departments, SORT_NATURAL | SORT_FLAG_CASE );
		return $departments;
	}

	/**
	 * The published Careers page's address, or '' when there isn't one.
	 */
	public static function page_url(): string {
		$page = get_page_by_path( self::SLUG, OBJECT, 'page' );
		return $page instanceof \WP_Post && 'publish' === $page->post_status ? (string) get_permalink( $page ) : '';
	}

	/**
	 * What the editor needs: the departments for the block's setting, and
	 * the Careers page for the Promotion block's Now hiring starting content.
	 */
	public static function editor_data(): void {
		$handle = generate_block_asset_handle( self::BLOCK, 'editorScript' );
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}
		$departments = array();
		foreach ( self::departments( self::open_jobs() ?? array() ) as $slug => $name ) {
			$departments[] = array(
				'value' => $slug,
				'label' => $name,
			);
		}
		wp_add_inline_script(
			$handle,
			'window.agentDirectoryCareers = ' . wp_json_encode(
				array(
					'departments' => $departments,
					'pageUrl'     => self::page_url(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Runs on agent_directory_setup_pages: creates the Careers page at
	 * /careers/ if nothing is there. An existing page is never changed, and
	 * a page in the trash is left alone (WordPress frees its address).
	 */
	public static function setup_page(): void {
		$existing = get_page_by_path( self::SLUG, OBJECT, 'page' );
		if ( $existing && 'trash' !== $existing->post_status ) {
			/* translators: %d: page ID. */
			self::report( sprintf( __( 'The Careers page (ID %d) already exists; unchanged.', 'agent-directory' ), $existing->ID ) );
			return;
		}
		$intro = __( 'Lark Ridge people look after farms, homes and businesses across the region, in our main offices and in local agents’ offices. These are the jobs open today. Each one links to its full description, where you can apply.', 'agent-directory' );
		$id    = FinderPage::save(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Careers', 'agent-directory' ),
				'post_name'    => self::SLUG,
				'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html( $intro ) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:" . self::BLOCK . ' /-->',
				// No page_template: the theme's default page template shows the title.
			)
		);
		if ( is_wp_error( $id ) ) {
			self::report( $id->get_error_message(), true );
			return;
		}
		/* translators: 1: page ID, 2: URL path. */
		self::report( sprintf( __( 'Created the Careers page (ID %1$d) at /%2$s/ with the Job openings block.', 'agent-directory' ), $id, self::SLUG ) );
	}

	private static function report( string $message, bool $warn = false ): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$warn ? \WP_CLI::warning( $message ) : \WP_CLI::log( $message );
		}
	}
}
