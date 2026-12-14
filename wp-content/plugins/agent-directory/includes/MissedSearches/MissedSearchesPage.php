<?php
/**
 * Agents > Missed searches: searches that found no agent, and place searches that had to look farther.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * A plain admin screen with two tabs, read from Log:
 *
 * - No results: grouped by phrase. Each row offers Add a rule, which opens
 *   Search rules with the phrase filled in, or says Rule added once a rule
 *   answers that phrase.
 * - Had to widen: grouped by phrase and the place the finder found, with
 *   the distance it searched and the nearest agent. Places that show up
 *   here have no agent nearby: a recruiting signal, not something a rule fixes.
 *
 * Each group shows its total, the last 30 days against the 30 before (the
 * trend), and when it was first and last searched. Opening the screen also
 * deletes rows older than Log::KEEP_DAYS, in case WP-Cron hasn't run.
 */
final class MissedSearchesPage {

	public const SLUG = 'agent-directory-missed-searches';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . PostType::NAME,
			__( 'Missed searches', 'agent-directory' ),
			__( 'Missed searches', 'agent-directory' ),
			MissedSearches::CAPABILITY,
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

	public static function render(): void {
		if ( ! current_user_can( MissedSearches::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to see missed searches.', 'agent-directory' ), 403 );
		}
		Log::purge();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Which tab to show; changes nothing.
		$tab     = isset( $_GET['tab'] ) && 'widened' === $_GET['tab'] ? 'widened' : 'none';
		$none    = Log::grouped( 'none' );
		$widened = Log::grouped( 'widened' );
		$rows    = 'widened' === $tab ? $widened : $none;
		$tabs    = array(
			/* translators: %d: number of different searches. */
			'none'    => sprintf( __( 'No results (%d)', 'agent-directory' ), count( $none ) ),
			/* translators: %d: number of different searches. */
			'widened' => sprintf( __( 'Had to widen (%d)', 'agent-directory' ), count( $widened ) ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Missed searches', 'agent-directory' ); ?></h1>
			<div style="max-width: 46rem;">
				<p><?php esc_html_e( 'What visitors searched for on the agent finder and in site search, and didn’t find. Use it to teach the finder new words with a search rule, and to see where an agent is needed.', 'agent-directory' ); ?></p>
				<ul style="list-style: disc; padding-left: 1.25rem;">
					<li><?php esc_html_e( 'Searches by your team aren’t counted: anyone signed in who can edit the site can test the finder freely.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'Results that appear while someone is still typing count only when they press Search, so half-typed words don’t fill the list.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'A site search counts here only when it found nothing at all on the site, not when it found pages.', 'agent-directory' ); ?></li>
					<li>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: number of days. */
								__( 'Each search keeps only the words, the date and what the finder found. Nothing about the visitor is stored. Searches are deleted after %d days.', 'agent-directory' ),
								Log::KEEP_DAYS
							)
						);
						?>
					</li>
				</ul>
			</div>

			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Missed searches', 'agent-directory' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( 'none' === $key ? array() : array( 'tab' => $key ) ) ); ?>" class="nav-tab<?php echo $key === $tab ? ' nav-tab-active' : ''; ?>"<?php echo $key === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<p style="max-width: 46rem;">
				<?php
				if ( 'widened' === $tab ) {
					echo esc_html(
						sprintf(
							/* translators: %d: miles. */
							__( 'Town and ZIP code searches with no agent within %d miles, so the finder looked farther. A place that keeps coming up here may need an agent.', 'agent-directory' ),
							\AgentDirectory\Search\Finder::DEFAULT_RADIUS
						)
					);
				} else {
					esc_html_e( 'Searches that found no agent. Add a rule to say what a search means: another search, such as a line of business or the right spelling of a town, or one agent.', 'agent-directory' );
				}
				?>
			</p>

			<?php if ( ! $rows ) : ?>
				<p><em>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of days. */
							__( 'Nothing here from the last %d days.', 'agent-directory' ),
							Log::KEEP_DAYS
						)
					);
					?>
				</em></p>
			<?php elseif ( 'widened' === $tab ) : ?>
				<?php self::widened_table( $rows ); ?>
			<?php else : ?>
				<?php self::none_table( $rows ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * @param array[] $rows From Log::grouped( 'none' ).
	 */
	private static function none_table( array $rows ): void {
		$rules = Rules::for_finder();
		?>
		<table class="widefat striped" style="max-width: 72rem;">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Search', 'agent-directory' ); ?></th>
					<?php self::count_headings(); ?>
					<th scope="col"><?php esc_html_e( 'Search rule', 'agent-directory' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php $rule = $rules[ $row['phrase'] ] ?? null; ?>
					<tr>
						<td><strong><?php echo esc_html( $row['phrase'] ); ?></strong></td>
						<?php self::count_cells( $row ); ?>
						<td>
							<?php if ( null !== $rule ) : ?>
								<a href="<?php echo esc_url( SearchRulesPage::url( array( 'edit' => $rule['id'] ) ) ); ?>"><?php esc_html_e( 'Rule added', 'agent-directory' ); ?></a>
							<?php else : ?>
								<a class="button button-small" href="<?php echo esc_url( SearchRulesPage::url( array( 'phrase' => $row['phrase'] ) ) ); ?>">
									<?php esc_html_e( 'Add a rule', 'agent-directory' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( /* translators: %s: search phrase. */ __( 'for “%s”', 'agent-directory' ), $row['phrase'] ) ); ?></span>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * @param array[] $rows From Log::grouped( 'widened' ).
	 */
	private static function widened_table( array $rows ): void {
		?>
		<table class="widefat striped" style="max-width: 80rem;">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Search', 'agent-directory' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Place found', 'agent-directory' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Nearest agent', 'agent-directory' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Searched within', 'agent-directory' ); ?></th>
					<?php self::count_headings(); ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $row['phrase'] ); ?></strong></td>
						<td><?php echo esc_html( $row['place'] ); ?></td>
						<td>
							<?php
							echo esc_html(
								$row['nearest']
									/* translators: %d: miles. */
									? sprintf( _n( '%d mile away', '%d miles away', $row['nearest'], 'agent-directory' ), $row['nearest'] )
									: __( 'Not known', 'agent-directory' )
							);
							?>
						</td>
						<td>
							<?php
							/* translators: %d: miles. */
							echo esc_html( sprintf( __( '%d miles', 'agent-directory' ), $row['radius'] ) );
							?>
						</td>
						<?php self::count_cells( $row ); ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private static function count_headings(): void {
		?>
		<th scope="col"><?php esc_html_e( 'Searches', 'agent-directory' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Last 30 days', 'agent-directory' ); ?></th>
		<th scope="col"><?php esc_html_e( 'The 30 days before', 'agent-directory' ); ?></th>
		<th scope="col"><?php esc_html_e( 'First searched', 'agent-directory' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Last searched', 'agent-directory' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Where', 'agent-directory' ); ?></th>
		<?php
	}

	/**
	 * @param array $row One group from Log::grouped().
	 */
	private static function count_cells( array $row ): void {
		if ( $row['recent'] > $row['before'] ) {
			$trend = __( 'up', 'agent-directory' );
		} elseif ( $row['recent'] < $row['before'] ) {
			$trend = __( 'down', 'agent-directory' );
		} else {
			$trend = __( 'same', 'agent-directory' );
		}
		if ( $row['finder'] && $row['site'] ) {
			$where = __( 'Agent finder and site search', 'agent-directory' );
		} else {
			$where = $row['site'] ? __( 'Site search', 'agent-directory' ) : __( 'Agent finder', 'agent-directory' );
		}
		?>
		<td><?php echo esc_html( number_format_i18n( $row['searches'] ) ); ?></td>
		<td><?php echo esc_html( sprintf( '%s (%s)', number_format_i18n( $row['recent'] ), $trend ) ); ?></td>
		<td><?php echo esc_html( number_format_i18n( $row['before'] ) ); ?></td>
		<td><?php echo esc_html( self::date( $row['first_seen'] ) ); ?></td>
		<td><?php echo esc_html( self::date( $row['last_seen'] ) ); ?></td>
		<td><?php echo esc_html( $where ); ?></td>
		<?php
	}

	/**
	 * A stored UTC datetime as a date in the site's time zone and format.
	 */
	private static function date( string $utc ): string {
		$time = strtotime( $utc . ' UTC' );
		return false === $time ? '' : wp_date( (string) get_option( 'date_format' ), $time );
	}
}
