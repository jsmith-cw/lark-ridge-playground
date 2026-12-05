<?php
/**
 * Text normalization shared by every matching rule.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * Puts names and searches into one comparable form, so "Sarah K. Lund",
 * "sarah k lund" and "SARAH  K LUND" all read the same:
 *
 * - accents removed (Søren and Soren match), lowercase;
 * - apostrophes dropped (O'Neil reads as oneil), other punctuation becomes a space;
 * - runs of spaces collapsed.
 */
final class Text {

	public static function normalize( string $text ): string {
		if ( function_exists( 'remove_accents' ) ) {
			$text = remove_accents( $text );
		}
		$text = mb_strtolower( $text );
		$text = str_replace( array( "'", '’', '‘' ), '', $text );
		$text = preg_replace( '/[^a-z0-9]+/', ' ', $text );
		return trim( (string) $text );
	}

	/**
	 * @return string[]
	 */
	public static function tokens( string $text ): array {
		$text = self::normalize( $text );
		return '' === $text ? array() : explode( ' ', $text );
	}

	/**
	 * Edit distance between two words, counting a swap of two neighboring
	 * letters as one edit (optimal string alignment), so "jsutin" is one
	 * edit from "justin".
	 */
	public static function distance( string $a, string $b ): int {
		$la = strlen( $a );
		$lb = strlen( $b );
		if ( 0 === $la ) {
			return $lb;
		}
		if ( 0 === $lb ) {
			return $la;
		}
		$d = array();
		for ( $i = 0; $i <= $la; $i++ ) {
			$d[ $i ][0] = $i;
		}
		for ( $j = 0; $j <= $lb; $j++ ) {
			$d[0][ $j ] = $j;
		}
		for ( $i = 1; $i <= $la; $i++ ) {
			for ( $j = 1; $j <= $lb; $j++ ) {
				$cost        = $a[ $i - 1 ] === $b[ $j - 1 ] ? 0 : 1;
				$d[ $i ][ $j ] = min( $d[ $i - 1 ][ $j ] + 1, $d[ $i ][ $j - 1 ] + 1, $d[ $i - 1 ][ $j - 1 ] + $cost );
				if ( $i > 1 && $j > 1 && $a[ $i - 1 ] === $b[ $j - 2 ] && $a[ $i - 2 ] === $b[ $j - 1 ] ) {
					$d[ $i ][ $j ] = min( $d[ $i ][ $j ], $d[ $i - 2 ][ $j - 2 ] + 1 );
				}
			}
		}
		return $d[ $la ][ $lb ];
	}

	/**
	 * The typo threshold: how many edits a searched word may be from a name
	 * and still count as a close spelling. Short words get none, because
	 * one edit turns "moe" into "joe".
	 *
	 * 1 to 3 letters: 0 edits. 4 to 6 letters: 1 edit. 7 or more: 2 edits.
	 */
	public static function allowed_edits( string $word ): int {
		$length = strlen( $word );
		if ( $length <= 3 ) {
			return 0;
		}
		return $length <= 6 ? 1 : 2;
	}

	public static function is_close( string $searched, string $name ): bool {
		$allowed = self::allowed_edits( $searched );
		if ( 0 === $allowed || abs( strlen( $searched ) - strlen( $name ) ) > $allowed ) {
			return false;
		}
		return self::distance( $searched, $name ) <= $allowed;
	}
}
