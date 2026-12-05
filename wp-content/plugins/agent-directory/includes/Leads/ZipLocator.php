<?php
/**
 * Places a ZIP code on the map, offline.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

defined( 'ABSPATH' ) || exit;

/**
 * Looks up ZIP centers in the bundled data/zip-centroids.json, with a
 * three-digit-area fallback the finder doesn't need. Distance comes from the
 * finder's Places::miles() so routing and search always agree.
 */
final class ZipLocator {

	private static ?array $zips = null;

	/**
	 * The ZIP's center, or the average center of its three-digit area when the
	 * exact ZIP isn't in the file. Null when it can't be placed.
	 *
	 * @return array{zip: string, city: string, lat: float, lng: float, exact: bool}|null
	 */
	public static function locate( string $zip ): ?array {
		$zip  = substr( preg_replace( '/\D+/', '', $zip ), 0, 5 );
		$zips = self::zips();
		if ( 5 !== strlen( $zip ) ) {
			return null;
		}
		if ( isset( $zips[ $zip ] ) ) {
			return array(
				'zip'   => $zip,
				'city'  => (string) $zips[ $zip ]['city'],
				'lat'   => (float) $zips[ $zip ]['lat'],
				'lng'   => (float) $zips[ $zip ]['lng'],
				'exact' => true,
			);
		}
		$area = array_filter( $zips, static fn( $key ) => str_starts_with( (string) $key, substr( $zip, 0, 3 ) ), ARRAY_FILTER_USE_KEY );
		if ( ! $area ) {
			return null;
		}
		return array(
			'zip'   => $zip,
			'city'  => '',
			'lat'   => array_sum( array_column( $area, 'lat' ) ) / count( $area ),
			'lng'   => array_sum( array_column( $area, 'lng' ) ) / count( $area ),
			'exact' => false,
		);
	}

	/**
	 * Great-circle distance in miles, shared with the finder.
	 */
	public static function miles( float $lat1, float $lng1, float $lat2, float $lng2 ): float {
		return \AgentDirectory\Search\Places::miles( $lat1, $lng1, $lat2, $lng2 );
	}

	private static function zips(): array {
		if ( null === self::$zips ) {
			$file       = \AgentDirectory\DIR . '/data/zip-centroids.json';
			$data       = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
			self::$zips = is_array( $data['zips'] ?? null ) ? $data['zips'] : array();
		}
		return self::$zips;
	}
}
