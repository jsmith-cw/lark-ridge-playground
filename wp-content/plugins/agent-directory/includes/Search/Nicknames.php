<?php
/**
 * Nickname equivalents for first names.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * A small, bundled list of common short forms of first names, so "Will
 * Hagen" finds William Hagen and "Nate" finds Nathan. Each row is a formal
 * name and the short forms people use for it. Two names are equivalent when
 * one is a short form of the other, or both are short forms of the same
 * name (Bill and Will).
 *
 * It is deliberately small and plain so the client's team can read and
 * extend it. The agent system's preferred name ("goes by Bill") is matched
 * exactly and doesn't depend on this list. Add rows with the
 * `agent_directory_nicknames` filter.
 */
final class Nicknames {

	private const GROUPS = array(
		'alexander'   => array( 'alex', 'al', 'xander' ),
		'amanda'      => array( 'mandy', 'manda' ),
		'andrew'      => array( 'andy', 'drew' ),
		'anthony'     => array( 'tony' ),
		'benjamin'    => array( 'ben', 'benny', 'benji' ),
		'cassandra'   => array( 'cassie', 'cass' ),
		'catherine'   => array( 'cathy', 'cate', 'kate', 'katie' ),
		'charles'     => array( 'charlie', 'chuck', 'chas' ),
		'christopher' => array( 'chris', 'topher' ),
		'daniel'      => array( 'dan', 'danny' ),
		'david'       => array( 'dave', 'davey' ),
		'deborah'     => array( 'deb', 'debbie' ),
		'donald'      => array( 'don', 'donnie' ),
		'douglas'     => array( 'doug' ),
		'edward'      => array( 'ed', 'eddie', 'ted', 'ned' ),
		'elizabeth'   => array( 'liz', 'beth', 'betsy', 'libby', 'eliza' ),
		'frederick'   => array( 'fred', 'freddie' ),
		'gerald'      => array( 'jerry' ),
		'gregory'     => array( 'greg' ),
		'henry'       => array( 'hank', 'harry' ),
		'james'       => array( 'jim', 'jimmy', 'jamie' ),
		'jennifer'    => array( 'jen', 'jenny' ),
		'jessica'     => array( 'jess', 'jessie' ),
		'john'        => array( 'jon', 'johnny', 'jack' ),
		'joseph'      => array( 'joe', 'joey' ),
		'katherine'   => array( 'kathy', 'kate', 'katie', 'kat' ),
		'kenneth'     => array( 'ken', 'kenny' ),
		'kimberly'    => array( 'kim' ),
		'kristin'     => array( 'kris', 'kristi', 'krissy' ),
		'lawrence'    => array( 'larry' ),
		'margaret'    => array( 'maggie', 'peggy', 'meg' ),
		'matthew'     => array( 'matt' ),
		'michael'     => array( 'mike', 'mikey', 'mick' ),
		'mitchell'    => array( 'mitch' ),
		'nathan'      => array( 'nate' ),
		'nicholas'    => array( 'nick', 'nicky' ),
		'patricia'    => array( 'pat', 'patty', 'trish' ),
		'patrick'     => array( 'pat', 'paddy' ),
		'peter'       => array( 'pete' ),
		'rebecca'     => array( 'becky', 'becca' ),
		'richard'     => array( 'rick', 'rich', 'dick' ),
		'robert'      => array( 'rob', 'bob', 'bobby', 'robbie', 'bert' ),
		'ronald'      => array( 'ron', 'ronnie' ),
		'samuel'      => array( 'sam', 'sammy' ),
		'stephen'     => array( 'steve', 'stevie' ),
		'steven'      => array( 'steve', 'stevie' ),
		'susan'       => array( 'sue', 'susie' ),
		'thomas'      => array( 'tom', 'tommy' ),
		'timothy'     => array( 'tim', 'timmy' ),
		'william'     => array( 'bill', 'billy', 'will', 'willie', 'liam' ),
		'zachary'     => array( 'zach', 'zack' ),
	);

	/** @var array<string, string[]>|null */
	private static ?array $groups = null;

	/**
	 * @return array<string, string[]> Formal name => short forms, all normalized.
	 */
	public static function groups(): array {
		if ( null === self::$groups ) {
			$groups       = function_exists( 'apply_filters' ) ? apply_filters( 'agent_directory_nicknames', self::GROUPS ) : self::GROUPS;
			self::$groups = array();
			foreach ( (array) $groups as $formal => $short ) {
				self::$groups[ Text::normalize( (string) $formal ) ] = array_map( array( Text::class, 'normalize' ), (array) $short );
			}
		}
		return self::$groups;
	}

	/**
	 * Whether a name is one of the formal names in the list (William, not Bill).
	 */
	public static function is_formal( string $name ): bool {
		return array_key_exists( $name, self::groups() );
	}

	/**
	 * Whether two different first names are nickname equivalents.
	 */
	public static function equivalent( string $a, string $b ): bool {
		if ( '' === $a || '' === $b || $a === $b ) {
			return false;
		}
		foreach ( self::groups() as $formal => $short ) {
			$names = array_merge( array( $formal ), $short );
			if ( in_array( $a, $names, true ) && in_array( $b, $names, true ) ) {
				return true;
			}
		}
		return false;
	}
}
