<?php
/**
 * North Dakota towns and ZIP codes, and the distance between two points.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * Looks up where a ZIP code or town is, from the bundled
 * data/zip-centroids.json (town centers, including towns with no agent).
 * Distances are computed here in PHP, not in SQL, so they work the same on
 * MySQL and on Playground's SQLite, with no map service or API key.
 */
final class Places {

	/** Mean radius of the Earth in miles, for haversine. */
	private const EARTH_RADIUS_MILES = 3958.8;

	/** @var array<string, array{city: string, state: string, lat: float, lng: float}> */
	private array $zips;

	/** @var array<string, array{name: string, state: string, lat: float, lng: float, zips: string[]}> Keyed by town name, normalized with spaces removed. */
	private array $towns = array();

	/**
	 * @param array<string, array{city: string, state: string, lat: float|int, lng: float|int}> $zips ZIP => centroid.
	 */
	public function __construct( array $zips ) {
		$this->zips = array();
		$by_town    = array();
		foreach ( $zips as $zip => $place ) {
			$zip                = (string) $zip;
			$this->zips[ $zip ] = array(
				'city'  => (string) $place['city'],
				'state' => (string) $place['state'],
				'lat'   => (float) $place['lat'],
				'lng'   => (float) $place['lng'],
			);
			$by_town[ self::town_key( (string) $place['city'] ) ][] = $zip;
		}
		// A town with several ZIP codes (Fargo has four) is placed at their average center.
		foreach ( $by_town as $key => $town_zips ) {
			$lat = 0.0;
			$lng = 0.0;
			foreach ( $town_zips as $zip ) {
				$lat += $this->zips[ $zip ]['lat'];
				$lng += $this->zips[ $zip ]['lng'];
			}
			$first                 = $this->zips[ $town_zips[0] ];
			$this->towns[ $key ] = array(
				'name'  => $first['city'],
				'state' => $first['state'],
				'lat'   => $lat / count( $town_zips ),
				'lng'   => $lng / count( $town_zips ),
				'zips'  => $town_zips,
			);
		}
	}

	public static function from_file( string $path ): self {
		$data = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled local file.
		return new self( is_array( $data['zips'] ?? null ) ? $data['zips'] : array() );
	}

	/**
	 * "Devils Lake", "devilslake" and "DEVILS-LAKE" share one key; so do "LaMoure" and "La Moure".
	 */
	private static function town_key( string $name ): string {
		return str_replace( ' ', '', Text::normalize( $name ) );
	}

	/**
	 * The place for a five-digit ZIP code, or null if it isn't in the list.
	 *
	 * @return array{label: string, kind: string, zip: string, lat: float, lng: float}|null
	 */
	public function zip( string $zip ): ?array {
		$place = $this->zips[ $zip ] ?? null;
		if ( null === $place ) {
			return null;
		}
		return array(
			'label' => sprintf( '%s, %s %s', $place['city'], $place['state'], $zip ),
			'kind'  => 'zip',
			'zip'   => $zip,
			'lat'   => $place['lat'],
			'lng'   => $place['lng'],
		);
	}

	/**
	 * The town a search names exactly (ignoring case, spaces and a trailing
	 * "ND" or "North Dakota"), or null.
	 *
	 * @return array{label: string, kind: string, zip: string, lat: float, lng: float}|null
	 */
	public function town( string $text ): ?array {
		$key  = self::town_key( self::strip_state( $text ) );
		$town = '' === $key ? null : ( $this->towns[ $key ] ?? null );
		if ( null === $town ) {
			return null;
		}
		return array(
			'label' => sprintf( '%s, %s', $town['name'], $town['state'] ),
			'kind'  => 'town',
			'zip'   => '',
			'lat'   => $town['lat'],
			'lng'   => $town['lng'],
		);
	}

	/**
	 * Towns that start with the search ("Far" for Fargo, at least three letters,
	 * up to three towns), then towns whose names are a close spelling of it
	 * ("Bismark"), for "Did you mean".
	 *
	 * @return string[] Town names.
	 */
	public function similar_towns( string $text ): array {
		$key = self::town_key( self::strip_state( $text ) );
		if ( '' === $key ) {
			return array();
		}
		// Towns that start with what was typed first ("Far" offers Fargo while
		// someone is still typing it), up to three, then close spellings.
		$starts = array();
		if ( mb_strlen( $key ) >= 3 ) {
			foreach ( $this->towns as $town_key => $town ) {
				if ( str_starts_with( $town_key, $key ) && $town_key !== $key ) {
					$starts[] = $town['name'];
				}
			}
			sort( $starts );
			$starts = array_slice( $starts, 0, 3 );
		}
		$found = $starts;
		foreach ( $this->towns as $town_key => $town ) {
			if ( Text::is_close( $key, $town_key ) && ! in_array( $town['name'], $found, true ) ) {
				$found[] = $town['name'];
			}
		}
		return $found;
	}

	/**
	 * Splits "john olson minot" into the name part and a town at the end, if
	 * the last one to three words name a town.
	 *
	 * @param string[] $tokens Normalized words.
	 * @return array{0: string[], 1: array}|null Remaining words and the town, or null.
	 */
	public function trailing_town( array $tokens ): ?array {
		for ( $take = min( 3, count( $tokens ) - 1 ); $take >= 1; $take-- ) {
			$town = $this->town( implode( ' ', array_slice( $tokens, -$take ) ) );
			if ( null !== $town ) {
				return array( array_slice( $tokens, 0, -$take ), $town );
			}
		}
		return null;
	}

	private static function strip_state( string $text ): string {
		$text = Text::normalize( $text );
		return trim( (string) preg_replace( '/\s+(nd|north dakota)$/', '', $text ) );
	}

	/**
	 * Great-circle distance in miles (haversine).
	 */
	public static function miles( float $lat1, float $lng1, float $lat2, float $lng2 ): float {
		$d_lat = deg2rad( $lat2 - $lat1 );
		$d_lng = deg2rad( $lng2 - $lng1 );
		$a     = sin( $d_lat / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $d_lng / 2 ) ** 2;
		return self::EARTH_RADIUS_MILES * 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );
	}
}
