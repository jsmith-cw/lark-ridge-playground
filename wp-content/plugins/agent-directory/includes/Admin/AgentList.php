<?php
/**
 * Agents > All agents: Status and Last synced columns, and a Status filter.
 *
 * Both values come from the agent system, so Marketing can spot an agent
 * the agent system no longer sends (Departed) without opening each profile.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Admin;

use AgentDirectory\PostType;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class AgentList {

	/** The filter's query argument. */
	private const FILTER = 'agent_status';

	public static function register(): void {
		add_filter( 'manage_' . PostType::NAME . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . PostType::NAME . '_posts_custom_column', array( self::class, 'cell' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( self::class, 'filter' ) );
		add_action( 'pre_get_posts', array( self::class, 'apply_filter' ) );
	}

	/**
	 * Status and Last synced go right after the name.
	 *
	 * @param array<string, string> $columns Column keys and labels.
	 * @return array<string, string>
	 */
	public static function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['agent_status']    = __( 'Status', 'agent-directory' );
				$out['agent_synced_at'] = __( 'Last synced', 'agent-directory' );
			}
		}
		return $out;
	}

	public static function cell( string $column, int $post_id ): void {
		if ( 'agent_status' === $column ) {
			echo esc_html( self::status_label( (string) get_post_meta( $post_id, 'agent_status', true ) ) );
		} elseif ( 'agent_synced_at' === $column ) {
			// Stored in UTC, like post_date_gmt; shown in the site's time zone and formats.
			$synced = (string) get_post_meta( $post_id, 'agent_synced_at', true );
			if ( '' === $synced ) {
				esc_html_e( 'Never', 'agent-directory' );
				return;
			}
			echo esc_html(
				sprintf(
					/* translators: 1: date, 2: time. */
					__( '%1$s at %2$s', 'agent-directory' ),
					get_date_from_gmt( $synced, get_option( 'date_format' ) ),
					get_date_from_gmt( $synced, get_option( 'time_format' ) )
				)
			);
		}
	}

	public static function filter( string $post_type ): void {
		if ( PostType::NAME !== $post_type ) {
			return;
		}
		$current = self::requested();
		?>
		<label class="screen-reader-text" for="agent-directory-status-filter"><?php esc_html_e( 'Filter by status', 'agent-directory' ); ?></label>
		<select name="<?php echo esc_attr( self::FILTER ); ?>" id="agent-directory-status-filter">
			<option value=""><?php esc_html_e( 'All statuses', 'agent-directory' ); ?></option>
			<?php foreach ( array( 'active', 'departed' ) as $status ) : ?>
				<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $current, $status ); ?>><?php echo esc_html( self::status_label( $status ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	public static function apply_filter( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || PostType::NAME !== $query->get( 'post_type' ) ) {
			return;
		}
		$status = self::requested();
		if ( '' === $status ) {
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = array(
			'key'   => 'agent_status',
			'value' => $status,
		);
		$query->set( 'meta_query', $meta ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, fixed set of agents.
	}

	private static function status_label( string $status ): string {
		$labels = array(
			'active'   => __( 'Active', 'agent-directory' ),
			'departed' => __( 'Departed', 'agent-directory' ),
		);
		return $labels[ $status ] ?? __( 'Not from the agent system', 'agent-directory' );
	}

	private static function requested(): string {
		$status = sanitize_key( wp_unslash( $_GET[ self::FILTER ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A list filter, read only.
		return in_array( $status, array( 'active', 'departed' ), true ) ? $status : '';
	}
}
