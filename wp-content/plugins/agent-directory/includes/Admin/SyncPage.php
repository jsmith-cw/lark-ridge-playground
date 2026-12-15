<?php
/**
 * Agents > Sync: connector status, last sync, payload preview and the Sync button.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Admin;

use AgentDirectory\AgentMeta;
use AgentDirectory\Plugin;
use AgentDirectory\PostType;
use AgentDirectory\Source\SourceException;
use AgentDirectory\Sync\Syncer;

use const AgentDirectory\DIR;
use const AgentDirectory\FILE;

defined( 'ABSPATH' ) || exit;

final class SyncPage {

	public const SLUG       = 'agent-directory-sync';
	public const ACTION     = 'agent_directory_sync';
	public const RESET      = 'agent_directory_reset';
	public const CAPABILITY = 'manage_options';

	private const SCRIPT = 'agent-directory-sync-preview';

	private static string $hook = '';

	/** @var array{plan: ?array, records: array, raw: array, error: ?string}|null */
	private static ?array $preview = null;

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
		add_action( 'admin_post_' . self::RESET, array( self::class, 'handle_reset' ) );
	}

	public static function menu(): void {
		self::$hook = (string) add_submenu_page(
			'edit.php?post_type=' . PostType::NAME,
			__( 'Sync agents', 'agent-directory' ),
			__( 'Sync', 'agent-directory' ),
			self::CAPABILITY,
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	public static function url( array $args = array() ): string {
		return add_query_arg(
			array(
				'post_type' => PostType::NAME,
				'page'      => self::SLUG,
			) + $args,
			admin_url( 'edit.php' )
		);
	}

	public static function handle(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to sync agents.', 'agent-directory' ), 403 );
		}
		check_admin_referer( self::ACTION );

		try {
			( new Syncer( Plugin::source() ) )->run();
			$args = array( 'synced' => 1 );
		} catch ( \Throwable $e ) {
			set_transient( 'agent_directory_sync_error', $e->getMessage(), MINUTE_IN_SECONDS );
			$args = array( 'sync-error' => 1 );
		}

		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/**
	 * Reset button: deletes every agent profile and the sync history.
	 *
	 * A demo tool, shown on every environment to anyone with CAPABILITY so
	 * the demo can start over anywhere. Before real use, decide whether
	 * a production site should have this button at all and which roles get it.
	 */
	public static function handle_reset(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to reset agents.', 'agent-directory' ), 403 );
		}
		check_admin_referer( self::RESET );

		wp_safe_redirect( self::url( array( 'reset' => Syncer::reset() ) ) );
		exit;
	}

	/**
	 * What a sync would do right now: a dry run, computed once per request.
	 */
	private static function preview(): array {
		if ( null !== self::$preview ) {
			return self::$preview;
		}
		$source  = Plugin::source();
		$preview = array(
			'plan'    => null,
			'records' => array(),
			'raw'     => array(),
			'error'   => null,
		);
		try {
			$preview['plan'] = ( new Syncer( $source ) )->run( true );
			$preview['raw']  = $source->sample( 1 );
			foreach ( $source->fetch() as $record ) {
				$preview['records'][ $record->source_id ] = $record;
			}
		} catch ( SourceException $e ) {
			$preview['error'] = $e->getMessage();
		}
		self::$preview = $preview;
		return $preview;
	}

	/**
	 * The preview is a DataViews table (search, filters, sorting), built from
	 * src/sync-preview/. Its rows come from the dry run, passed inline.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public static function enqueue( string $hook_suffix ): void {
		$asset_file = DIR . '/build/sync-preview/index.asset.php';
		if ( '' === self::$hook || self::$hook !== $hook_suffix || ! is_readable( $asset_file ) ) {
			return;
		}
		$preview = self::preview();
		if ( ! $preview['plan'] ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script( self::SCRIPT, plugins_url( 'build/sync-preview/index.js', FILE ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::SCRIPT, 'agent-directory' );
		// DataViews needs core's component styles loaded first.
		wp_enqueue_style( self::SCRIPT, plugins_url( 'build/sync-preview/index.css', FILE ), array( 'wp-components' ), $asset['version'] );

		$rows  = array();
		$towns = array();
		foreach ( $preview['plan']['agents'] as $row ) {
			$record = $preview['records'][ $row['source_id'] ] ?? null;
			if ( ! $record ) {
				continue;
			}
			$cities = array_values( array_unique( array_map( static fn( $office ) => $office['city'], $record->offices ) ) );
			$towns  = array_merge( $towns, $cities );
			$rows[] = array(
				'id'       => $row['source_id'],
				'name'     => $row['name'],
				'note'     => implode(
					'. ',
					array_filter(
						array(
							'' !== $record->preferred_name
								/* translators: %s: legal first name. */
								? sprintf( __( 'Legal first name: %s', 'agent-directory' ), $record->first_name )
								: '',
							'departed' === $record->status ? __( 'Departed', 'agent-directory' ) : '',
						)
					)
				),
				'status'   => $row['status'],
				'action'   => $row['action'],
				'url'      => '/agents/' . $row['slug'],
				'editLink' => $row['post_id'] ? (string) get_edit_post_link( $row['post_id'], 'raw' ) : '',
				'towns'    => $cities,
				'offices'  => implode( '; ', array_map( static fn( $office ) => $office['city'] . ' (' . $office['zip'] . ')', $record->offices ) ),
				'lines'    => $record->lines,
			);
		}
		$towns = array_values( array_unique( $towns ) );
		sort( $towns );

		wp_add_inline_script(
			self::SCRIPT,
			'window.agentDirectorySyncPreview = ' . wp_json_encode(
				array(
					'rows'     => $rows,
					'towns'    => $towns,
					'lines'    => AgentMeta::LINES,
					'statuses' => array(
						'active'   => __( 'Active', 'agent-directory' ),
						'departed' => __( 'Departed', 'agent-directory' ),
					),
					'actions'  => self::action_labels(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * What the next sync will do to each agent, in plain words.
	 *
	 * @return array<string, string>
	 */
	private static function action_labels(): array {
		return array(
			'created'   => __( 'New: will be added as a draft', 'agent-directory' ),
			'updated'   => __( 'Changed: details will update', 'agent-directory' ),
			'renamed'   => __( 'Renamed: new URL, old one redirects', 'agent-directory' ),
			'unchanged' => __( 'Up to date', 'agent-directory' ),
			'trashed'   => __( 'In the trash: skipped', 'agent-directory' ),
		);
	}

	public static function render(): void {
		$source  = Plugin::source();
		$status  = $source->status();
		$last    = get_option( Syncer::LAST_SYNC_OPTION );
		$preview = self::preview();
		$plan    = $preview['plan'];
		$error   = $preview['error'];
		$raw     = $preview['raw'];
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Sync agents', 'agent-directory' ); ?></h1>
			<div style="max-width: 46rem;">
				<p><?php esc_html_e( 'Agent details come from the agent system, the company\'s official list of agents. Syncing brings WordPress up to date with it.', 'agent-directory' ); ?></p>
				<ul style="list-style: disc; padding-left: 1.25rem;">
					<li><?php esc_html_e( 'New agents are added as draft profiles. Nothing is published until someone on your team publishes it.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'For existing agents, the sync updates only the details marked "From agent system": name, phone, email, offices and lines of business.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'It never changes anything your team has written or added to a profile.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'To correct an agent\'s details, change them in the agent system, then sync. They are locked in WordPress so the two always match.', 'agent-directory' ); ?></li>
				</ul>
			</div>

			<?php if ( isset( $_GET['synced'] ) && is_array( $last ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: created count, 2: updated count, 3: unchanged count. */
							__( 'Sync complete: %1$d added as drafts, %2$d updated, %3$d already up to date.', 'agent-directory' ),
							$last['counts']['created'],
							$last['counts']['updated'] + $last['counts']['renamed'],
							$last['counts']['unchanged']
						)
					);
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['synced'] ) && is_array( $last ) && '' !== Syncer::removal_note( $last ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-warning"><p><?php echo esc_html( Syncer::removal_note( $last ) ); ?></p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of agent profiles deleted. */
							_n( 'Reset complete: %d agent profile deleted. Sync to bring agents back from the agent system.', 'Reset complete: %d agent profiles deleted. Sync to bring agents back from the agent system.', absint( $_GET['reset'] ), 'agent-directory' ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
							absint( $_GET['reset'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
						)
					);
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( isset( $_GET['sync-error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. ?>
				<div class="notice notice-error"><p>
					<?php echo esc_html( sprintf( /* translators: %s: error message. */ __( 'Sync failed: %s', 'agent-directory' ), (string) get_transient( 'agent_directory_sync_error' ) ) ); ?>
				</p></div>
			<?php endif; ?>

			<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr)); gap: 1rem; max-width: 64rem; margin-top: 1rem;">
				<div class="card" style="margin: 0; max-width: none;">
					<h2 class="title"><?php esc_html_e( 'Connector', 'agent-directory' ); ?></h2>
					<p>
						<strong><?php echo esc_html( $source->label() ); ?></strong><br>
						<?php if ( $status['ok'] ) : ?>
							<span style="color: #007017;">&#9679; <?php echo esc_html( $status['message'] ); ?></span>
						<?php else : ?>
							<span style="color: #b32d2e;">&#9679; <?php echo esc_html( $status['message'] ); ?></span>
						<?php endif; ?>
					</p>
					<?php self::definition_list( $status['details'] ); ?>
				</div>

				<div class="card" style="margin: 0; max-width: none;">
					<h2 class="title"><?php esc_html_e( 'Last sync', 'agent-directory' ); ?></h2>
					<?php if ( is_array( $last ) ) : ?>
						<?php
						$timestamp = strtotime( $last['time'] . ' UTC' );
						$rows      = array(
							__( 'When', 'agent-directory' )            => sprintf(
								/* translators: 1: time ago, 2: date and time. */
								__( '%1$s ago (%2$s)', 'agent-directory' ),
								human_time_diff( $timestamp ),
								wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp )
							),
							__( 'Agents received', 'agent-directory' ) => (string) $last['total'],
							// A CLI sync with --publish publishes new agents instead of drafting them.
							( empty( $last['publish'] ) ? __( 'Added as drafts', 'agent-directory' ) : __( 'Added and published', 'agent-directory' ) ) => (string) $last['counts']['created'],
							__( 'Updated', 'agent-directory' )         => (string) ( $last['counts']['updated'] + $last['counts']['renamed'] ),
							__( 'Up to date', 'agent-directory' )      => (string) $last['counts']['unchanged'],
							__( 'In WordPress, not in the agent system', 'agent-directory' ) => (string) $last['counts']['missing'],
							__( 'Marked departed (not in the agent system)', 'agent-directory' ) => (string) ( $last['counts']['removed'] ?? 0 ),
						);
						// Syncs from before this count existed don't have it; leave the row out rather than show a wrong 0.
						if ( isset( $last['departed'] ) ) {
							$rows = array_slice( $rows, 0, 5, true )
								+ array( __( 'Departed in the agent system', 'agent-directory' ) => (string) $last['departed'] )
								+ array_slice( $rows, 5, null, true );
						}
						self::definition_list( $rows );
						?>
						<?php if ( '' !== Syncer::removal_note( $last ) ) : ?>
							<p><?php echo esc_html( Syncer::removal_note( $last ) ); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<p><?php esc_html_e( 'No sync has run yet.', 'agent-directory' ); ?></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
						<?php wp_nonce_field( self::ACTION ); ?>
						<?php submit_button( __( 'Sync agents', 'agent-directory' ), 'primary large', 'submit', false, $status['ok'] ? array() : array( 'disabled' => 'disabled' ) ); ?>
					</form>
					<p class="description"><?php echo wp_kses( __( 'Also available from the command line: <code>wp agents sync</code>', 'agent-directory' ), array( 'code' => array() ) ); ?></p>

					<?php $agent_count = count( Syncer::all_post_ids() ); ?>
					<hr style="margin: 1.25rem 0 1rem;">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
						onsubmit="return window.confirm( <?php echo esc_attr( (string) wp_json_encode( sprintf( /* translators: %d: number of agent profiles. */ _n( 'Permanently delete %d agent profile, including anything your team added to it? This cannot be undone.', 'Permanently delete all %d agent profiles, including anything your team added to them? This cannot be undone.', $agent_count, 'agent-directory' ), $agent_count ) ) ); ?> );">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::RESET ); ?>">
						<?php wp_nonce_field( self::RESET ); ?>
						<button type="submit" class="button-link button-link-delete" <?php disabled( 0, $agent_count ); ?>>
							<?php esc_html_e( 'Reset agents', 'agent-directory' ); ?>
						</button>
					</form>
					<p class="description">
						<?php esc_html_e( 'For demos and rehearsals: permanently deletes every agent profile and the sync history, so the next sync starts from scratch. Nothing in the agent system changes.', 'agent-directory' ); ?>
						<?php echo wp_kses( __( 'Command line: <code>wp agents reset</code>', 'agent-directory' ), array( 'code' => array() ) ); ?>
					</p>
				</div>
			</div>

			<h2 style="margin-top: 2rem;"><?php esc_html_e( 'What the agent system is sending', 'agent-directory' ); ?></h2>
			<?php if ( $error ) : ?>
				<p><?php echo esc_html( $error ); ?></p>
			<?php elseif ( $plan ) : ?>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: number of agents, 2: new, 3: changed. */
							__( '%1$d agents. If you sync now: %2$d new, %3$d changed.', 'agent-directory' ),
							$plan['total'],
							$plan['counts']['created'],
							$plan['counts']['updated'] + $plan['counts']['renamed']
						)
					);
					?>
				</p>
				<div id="agent-directory-sync-preview" class="agent-directory-sync-preview">
					<p><?php esc_html_e( 'Loading the preview...', 'agent-directory' ); ?></p>
				</div>
				<?php if ( $raw ) : ?>
					<details style="margin-top: 1rem; max-width: 80rem;">
						<summary><?php esc_html_e( 'Raw response from the agent system (first record)', 'agent-directory' ); ?></summary>
						<pre style="background: #f6f7f7; padding: 1rem; overflow: auto;"><?php echo esc_html( (string) wp_json_encode( $raw[0], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></pre>
					</details>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param array<string, string> $items Term => description.
	 */
	private static function definition_list( array $items ): void {
		if ( ! $items ) {
			return;
		}
		echo '<table class="form-table" role="presentation" style="margin-top: 0;"><tbody>';
		foreach ( $items as $term => $value ) {
			printf(
				'<tr><th scope="row" style="padding: 0.4rem 0;">%s</th><td style="padding: 0.4rem 0;">%s</td></tr>',
				esc_html( $term ),
				esc_html( $value )
			);
		}
		echo '</tbody></table>';
	}
}
