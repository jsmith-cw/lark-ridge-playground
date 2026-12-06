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

	/**
	 * Larger towns drawn faintly for orientation: [lat, lng, preferred label side].
	 * Bismarck's label goes under its dot, so it clears both Dickinson's and Jamestown's.
	 */
	private const LANDMARKS = array(
		'Williston'   => array( 48.147, -103.618, '' ),
		'Minot'       => array( 48.233, -101.296, '' ),
		'Dickinson'   => array( 46.879, -102.789, '' ),
		'Bismarck'    => array( 46.808, -100.784, 'below' ),
		'Jamestown'   => array( 46.911, -98.708, '' ),
		'Grand Forks' => array( 47.925, -97.033, '' ),
		'Fargo'       => array( 46.877, -96.79, '' ),
	);

	/**
	 * Label size in SVG units, for the 20px labels in style.css. The width per
	 * letter is on the generous side for the three looks' body fonts.
	 */
	private const LABEL_LETTER = 11;
	private const LABEL_HEIGHT = 22;
	private const LABEL_GAP    = 10;

	/**
	 * Labels for the drawing. Each office pin is named first, in the pin's
	 * color, so an office in a small town (or in a landmark town, whose own
	 * label it replaces) is never an unnamed dot. Then the landmark towns,
	 * each label placed where it overlaps no pin, no other town dot and no
	 * other label. A landmark too close to an office to read, or any label
	 * that fits nowhere, is left out; numbered pins still match the list.
	 *
	 * @param array<int, array<string, mixed>> $offices Decorated offices.
	 * @return array{pins: array<int, array{name: string, label_x: float, label_y: float, anchor: string}>, towns: array<int, array{name: string, x: float, y: float, label_x: float, label_y: float, anchor: string}>}
	 */
	public static function labels( array $offices ): array {
		$pin_radius = ( count( $offices ) > 1 ? 16 : 12 ) + 4;
		$pins       = array_filter( $offices, static fn( $office ) => $office['has_coordinates'] );

		// Landmark dots that are drawn: none within reading distance of a pin.
		$dots = array();
		foreach ( self::LANDMARKS as $name => $point ) {
			[ $x, $y ] = self::project( $point[0], $point[1] );
			foreach ( $pins as $office ) {
				if ( hypot( $office['x'] - $x, $office['y'] - $y ) < 40 ) {
					continue 2;
				}
			}
			$dots[ $name ] = array( $x, $y );
		}

		$placed = array();
		$place  = static function ( string $name, float $x, float $y, array $sides, float $gap ) use ( $dots, $pins, $pin_radius, &$placed ): ?array {
			foreach ( $sides as $side ) {
				$label = self::label_box( $x, $y, mb_strlen( $name ) * self::LABEL_LETTER, $side, $gap );
				if ( self::label_fits( $label, $name, $dots, $pins, $pin_radius, $placed ) ) {
					$placed[] = $label;
					return $label;
				}
			}
			return null;
		};
		// Toward the middle of the state first, so labels stay inside the drawing.
		$sides = static function ( float $x, string $preferred = '' ): array {
			$inward = $x > self::WIDTH / 2 ? 'left' : 'right';
			return array_values( array_unique( array_filter( array( $preferred, $inward, 'left' === $inward ? 'right' : 'left', 'below', 'above' ) ) ) );
		};

		$out = array(
			'pins'  => array(),
			'towns' => array(),
		);
		$named = array();
		foreach ( $pins as $office ) {
			$name = (string) ( $office['city'] ?? '' );
			if ( '' === $name || isset( $named[ $name ] ) ) {
				continue;
			}
			$named[ $name ] = true;
			// Clear of the pin's own circle and its outline.
			$label = $place( $name, (float) $office['x'], (float) $office['y'], $sides( (float) $office['x'] ), $pin_radius );
			if ( $label ) {
				$out['pins'][] = array(
					'name'    => $name,
					'label_x' => $label['text_x'],
					'label_y' => $label['text_y'],
					'anchor'  => $label['anchor'],
				);
			}
		}
		foreach ( $dots as $name => [ $x, $y ] ) {
			$label = $place( $name, $x, $y, $sides( $x, self::LANDMARKS[ $name ][2] ), self::LABEL_GAP );
			if ( $label ) {
				$out['towns'][] = array(
					'name'    => $name,
					'x'       => $x,
					'y'       => $y,
					'label_x' => $label['text_x'],
					'label_y' => $label['text_y'],
					'anchor'  => $label['anchor'],
				);
			}
		}
		return $out;
	}

	/**
	 * Where a label sits on one side of its dot, $gap away: its box, and the text position and anchor.
	 *
	 * @return array{left: float, right: float, top: float, bottom: float, text_x: float, text_y: float, anchor: string}
	 */
	private static function label_box( float $x, float $y, float $width, string $side, float $gap = self::LABEL_GAP ): array {
		$half = self::LABEL_HEIGHT / 2;
		switch ( $side ) {
			case 'left':
				return array( 'left' => $x - $gap - $width, 'right' => $x - $gap, 'top' => $y - $half, 'bottom' => $y + $half, 'text_x' => $x - $gap, 'text_y' => $y, 'anchor' => 'end' );
			case 'below':
			case 'above':
				$text_y = 'below' === $side ? $y + $gap + $half : $y - $gap - $half;
				return array( 'left' => $x - $width / 2, 'right' => $x + $width / 2, 'top' => $text_y - $half, 'bottom' => $text_y + $half, 'text_x' => $x, 'text_y' => $text_y, 'anchor' => 'middle' );
			default:
				return array( 'left' => $x + $gap, 'right' => $x + $gap + $width, 'top' => $y - $half, 'bottom' => $y + $half, 'text_x' => $x + $gap, 'text_y' => $y, 'anchor' => 'start' );
		}
	}

	/**
	 * Whether a label box stays inside the drawing and clear of pins, other town dots and placed labels.
	 *
	 * @param array<string, float>             $box        Label box.
	 * @param string                           $name       The label's own town.
	 * @param array<string, array{0: float, 1: float}> $dots Town dots by name.
	 * @param array<int, array<string, mixed>> $pins       Offices with coordinates.
	 * @param float                            $pin_radius Pin radius plus clearance.
	 * @param array<int, array<string, float>> $placed     Labels already placed.
	 */
	private static function label_fits( array $box, string $name, array $dots, array $pins, float $pin_radius, array $placed ): bool {
		if ( $box['left'] < 0 || $box['right'] > self::WIDTH || $box['top'] < 0 || $box['bottom'] > self::height() ) {
			return false;
		}
		$near = static function ( float $cx, float $cy, float $radius ) use ( $box ): bool {
			$dx = $cx - max( $box['left'], min( $cx, $box['right'] ) );
			$dy = $cy - max( $box['top'], min( $cy, $box['bottom'] ) );
			return hypot( $dx, $dy ) < $radius;
		};
		foreach ( $pins as $office ) {
			if ( $near( (float) $office['x'], (float) $office['y'], $pin_radius ) ) {
				return false;
			}
		}
		foreach ( $dots as $other => $dot ) {
			if ( $other !== $name && $near( $dot[0], $dot[1], 8 ) ) {
				return false;
			}
		}
		foreach ( $placed as $label ) {
			if ( $box['left'] < $label['right'] + 4 && $label['left'] < $box['right'] + 4 && $box['top'] < $label['bottom'] && $label['top'] < $box['bottom'] ) {
				return false;
			}
		}
		return true;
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
