<?php
/**
 * Office display helpers for the office map block.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

use AgentDirectory\Bindings\AgentData;

defined( 'ABSPATH' ) || exit;

/**
 * Turns `agent_offices` into what the office map shows: addresses, phone
 * formats (from AgentData, so they match the rest of the profile), map links
 * and a position on a drawing of North Dakota.
 *
 * The drawing is a simplified state outline projected from latitude and
 * longitude, painted with theme colors. It needs no map tiles, no API key and
 * no outside request, so it works offline and sets no cookies.
 */
final class Offices {

	// State bounds, degrees. Corners of North Dakota, rounded.
	private const WEST  = -104.05;
	private const EAST  = -96.55;
	private const SOUTH = 45.93;
	private const NORTH = 49.0;

	/** Drawing size in SVG units. */
	public const WIDTH = 600;
	private const PAD  = 14;

	/**
	 * Simplified outline, [lat, lng]: straight west, north and south borders,
	 * and the Red River on the east.
	 */
	private const OUTLINE = array(
		array( 49.0, -104.05 ),
		array( 49.0, -97.23 ),
		array( 48.75, -97.16 ),
		array( 48.5, -97.15 ),
		array( 48.25, -97.13 ),
		array( 48.0, -97.07 ),
		array( 47.75, -96.98 ),
		array( 47.5, -96.85 ),
		array( 47.25, -96.84 ),
		array( 47.0, -96.82 ),
		array( 46.75, -96.79 ),
		array( 46.5, -96.7 ),
		array( 46.25, -96.6 ),
		array( 45.935, -96.56 ),
		array( 45.935, -104.05 ),
	);

	/** Larger towns drawn faintly for orientation, [lat, lng]. */
	private const LANDMARKS = array(
		'Williston'   => array( 48.147, -103.618 ),
		'Minot'       => array( 48.233, -101.296 ),
		'Dickinson'   => array( 46.879, -102.789 ),
		'Bismarck'    => array( 46.808, -100.784 ),
		'Jamestown'   => array( 46.911, -98.708 ),
		'Grand Forks' => array( 47.925, -97.033 ),
		'Fargo'       => array( 46.877, -96.79 ),
	);

	/**
	 * Landmark towns to draw, leaving out any too close to an office pin to read.
	 *
	 * @param array<int, array<string, mixed>> $offices Decorated offices.
	 * @return array<int, array{name: string, x: float, y: float, anchor: string}>
	 */
	public static function landmarks( array $offices ): array {
		$out = array();
		foreach ( self::LANDMARKS as $name => $point ) {
			[ $x, $y ] = self::project( $point[0], $point[1] );
			foreach ( $offices as $office ) {
				if ( $office['has_coordinates'] && hypot( $office['x'] - $x, $office['y'] - $y ) < 40 ) {
					continue 2;
				}
			}
			$out[] = array(
				'name'   => $name,
				'x'      => $x,
				'y'      => $y,
				// Label toward the middle of the state, so it stays inside the drawing.
				'anchor' => $x > self::WIDTH / 2 ? 'end' : 'start',
			);
		}
		return $out;
	}

	/**
	 * The agent's offices, primary first, with display strings added.
	 *
	 * @param bool $primary_only Only the primary office.
	 * @return array<int, array<string, mixed>>
	 */
	public static function for_agent( int $post_id, bool $primary_only = false ): array {
		$offices = array_values( array_filter( (array) get_post_meta( $post_id, 'agent_offices', true ), 'is_array' ) );
		if ( $primary_only ) {
			$offices = array_slice( $offices, 0, 1 );
		}
		return array_map( array( self::class, 'decorate' ), $offices );
	}

	/**
	 * Adds display strings and links to one stored office.
	 *
	 * @param array<string, mixed> $office One item of `agent_offices`.
	 * @return array<string, mixed>
	 */
	public static function decorate( array $office ): array {
		$city_state = trim( implode( ', ', array_filter( array( $office['city'] ?? '', $office['state'] ?? '' ) ) ) );
		$address    = trim( ( $office['street'] ?? '' ) . ', ' . $city_state . ' ' . ( $office['zip'] ?? '' ), ', ' );
		$phone      = (string) ( $office['phone'] ?? '' );
		[ $x, $y ]  = self::project( (float) ( $office['lat'] ?? 0 ), (float) ( $office['lng'] ?? 0 ) );

		return $office + array(
			'address'         => $address,
			'city_state'      => $city_state,
			'phone_display'   => AgentData::format_phone( $phone ),
			'phone_link'      => AgentData::phone_link( $phone ),
			// Google Maps URLs need no key and open the app on phones.
			'directions_url'  => 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $address ),
			'x'               => $x,
			'y'               => $y,
			'has_coordinates' => ! empty( $office['lat'] ) && ! empty( $office['lng'] ),
		);
	}

	/**
	 * OpenStreetMap's embed page (keyless) framing every office, with a marker on the first.
	 *
	 * @param array<int, array<string, mixed>> $offices Decorated offices.
	 */
	public static function street_map_url( array $offices ): string {
		$points = array_filter( $offices, static fn( $office ) => $office['has_coordinates'] );
		if ( ! $points ) {
			return '';
		}
		$lats = array_map( static fn( $office ) => (float) $office['lat'], $points );
		$lngs = array_map( static fn( $office ) => (float) $office['lng'], $points );
		$pad  = 0.04;
		$bbox = array( min( $lngs ) - $pad * 1.5, min( $lats ) - $pad, max( $lngs ) + $pad * 1.5, max( $lats ) + $pad );
		$main = reset( $points );

		return add_query_arg(
			array(
				'bbox'   => implode( ',', array_map( static fn( $n ) => round( $n, 4 ), $bbox ) ),
				'layer'  => 'mapnik',
				'marker' => round( (float) $main['lat'], 4 ) . ',' . round( (float) $main['lng'], 4 ),
			),
			'https://www.openstreetmap.org/export/embed.html'
		);
	}

	/**
	 * Height of the drawing for WIDTH, keeping the state's proportions.
	 */
	public static function height(): int {
		[ , $bottom ] = self::project( self::SOUTH, self::WEST );
		return (int) ceil( $bottom + self::PAD );
	}

	/**
	 * SVG path data for the state outline.
	 */
	public static function outline_path(): string {
		$points = array_map(
			static function ( array $point ): string {
				[ $x, $y ] = self::project( $point[0], $point[1] );
				return $x . ' ' . $y;
			},
			self::OUTLINE
		);
		return 'M' . implode( ' L', $points ) . ' Z';
	}

	/**
	 * Equirectangular projection scaled by cos(latitude), good enough for one state.
	 *
	 * @return array{0: float, 1: float}
	 */
	private static function project( float $lat, float $lng ): array {
		$k     = cos( deg2rad( ( self::NORTH + self::SOUTH ) / 2 ) );
		$scale = ( self::WIDTH - 2 * self::PAD ) / ( ( self::EAST - self::WEST ) * $k );
		$x     = self::PAD + ( $lng - self::WEST ) * $k * $scale;
		$y     = self::PAD + ( self::NORTH - $lat ) * $scale;
		return array( round( $x, 1 ), round( $y, 1 ) );
	}
}
