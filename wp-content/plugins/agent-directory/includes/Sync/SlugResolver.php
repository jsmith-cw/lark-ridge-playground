<?php
/**
 * Deterministic agent slugs.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Sync;

use AgentDirectory\Source\AgentRecord;

defined( 'ABSPATH' ) || exit;

/**
 * Picks the slug for an agent who needs one (new, or renamed in the source).
 *
 * The slug is the legal first and last name: `john-olson`. Only when that's
 * already held by another agent does it add the primary office's town
 * (`john-olson-minot`), then the middle initial, then a number. Slugs come
 * only from the system of record, never from search input, and an agent keeps
 * theirs on every later sync. Callers resolve agents in source ID order, so
 * the same data always yields the same slugs.
 */
final class SlugResolver {

	/**
	 * @param array<string, string> $taken Slug => source ID of the agent holding it.
	 */
	public function __construct( private array $taken ) {}

	public static function base( AgentRecord $record ): string {
		return sanitize_title( remove_accents( $record->first_name . ' ' . $record->last_name ) );
	}

	/**
	 * Claims and returns the slug for this agent.
	 */
	public function claim( AgentRecord $record ): string {
		$base    = self::base( $record );
		$city    = sanitize_title( remove_accents( (string) ( $record->primary_office()['city'] ?? '' ) ) );
		$initial = sanitize_title( substr( $record->middle_name, 0, 1 ) );

		$candidates = array_values(
			array_unique(
				array_filter(
					array(
						$base,
						$city ? "{$base}-{$city}" : '',
						$city && $initial ? sanitize_title( "{$record->first_name}-{$initial}-{$record->last_name}-{$city}" ) : '',
					)
				)
			)
		);

		foreach ( $candidates as $slug ) {
			if ( $this->available( $slug, $record ) ) {
				return $this->take( $slug, $record );
			}
		}

		$stem = end( $candidates );
		for ( $n = 2; ; $n++ ) {
			if ( $this->available( "{$stem}-{$n}", $record ) ) {
				return $this->take( "{$stem}-{$n}", $record );
			}
		}
	}

	/**
	 * Lets go of a slug, for an agent who is being renamed.
	 */
	public function release( string $slug ): void {
		unset( $this->taken[ $slug ] );
	}

	private function available( string $slug, AgentRecord $record ): bool {
		return ! isset( $this->taken[ $slug ] ) || $this->taken[ $slug ] === $record->source_id;
	}

	private function take( string $slug, AgentRecord $record ): string {
		$this->taken[ $slug ] = $record->source_id;
		return $slug;
	}
}
