<?php
/**
 * The finder test plan as data, and the checks that run it.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * Every finder scenario, run by `wp agents search-check`.
 *
 * Each expected row reads "Name, Home town: rule". Home town is the agent's
 * primary office, which tells the two John Olsons and the two Sarah Lunds
 * apart. For searches measured from a place it adds the straight-line miles
 * and the office they were measured to: "Karen Ostlie, Rugby: nearby, 0 mi
 * to Towner". Rows are listed in the order the finder shows them.
 *
 * Some scenarios also check the distance actually searched, the note shown
 * when the search widened, the departed agent named, and which agents are
 * marked as writing the same lines as that agent.
 *
 * The search rules scenarios (R) run on rules() below, not the site's own
 * rules: `wp agents search-check` puts them in place with the
 * MissedSearches\Rules filter for the whole run, so a rule someone adds or
 * deletes under Agents > Search rules can't change the result.
 *
 * When a scenario changes here, regenerate the tables in the test plan with
 * `wp agents search-check --format=markdown`.
 */
final class Scenarios {

	/**
	 * @return array<int, array{id: string, area: string, title: string, query: string, radius?: int, lines?: string[], status: string, matches: string[], did_you_mean: string[], also?: array, why: string}>
	 */
	public static function all(): array {
		// Every agent who writes farm and ranch, by last name: what a search for that line lists.
		$farm_ranch = array( 'Heidi Aaland, Stanley: listed', 'Greg Bauer, Bismarck: listed', 'Justin Berg, Valley City: listed', 'Arlo Bitz, Linton: listed', 'Neil Brandvold, Cando: listed', 'Cassie Dukart, Killdeer: listed', 'Colby Ekre, Williston: listed', 'Joel Fugleberg, Hillsboro: listed', 'Bill Hagen, Jamestown: listed', 'Renee Heinrich, Ellendale: listed', 'Paul Hovde, Langdon: listed', 'Rachel Kessel, Dickinson: listed', 'Dana Krause, Lisbon: listed', 'Brady Lindgren, West Fargo: listed', 'Wade Lorenz, Beach: listed', 'Travis Nelson, Garrison: listed', 'Jill Ness, Cooperstown: listed', 'John Olson, Minot: listed', 'Darla Olstad, Kenmare: listed', 'Karen Ostlie, Rugby: listed', 'Shelby Pfeifer, Bowman: listed', 'Anna Ressler, Casselton: listed', 'Gary Rognlien, Crosby: listed', 'Leah Schaff, Mandan: listed', 'Roger Schlenker, McClusky: listed', 'Peter Sorum, Walhalla: listed', 'Cody Tveit, Watford City: listed', 'Carl Vigen, Grand Forks: listed', 'Marcus Wiese, Oakes: listed', 'Owen Zachmeier, Hettinger: listed' );

		return array(
			// Exact names.
			self::make( 'A1', 'Exact names', 'Two agents with the same name', 'John Olson', 'results', array( 'John Olson, Fargo: exact', 'John Olson, Minot: exact' ), array(), 'Both John Olsons are listed with their towns. Nobody lands on the wrong John.' ),
			self::make( 'A2', 'Exact names', 'Last name first, with a comma', 'Olson, John', 'results', array( 'John Olson, Fargo: exact', 'John Olson, Minot: exact' ), array(), '"Last, First" is read as "First Last".' ),
			self::make( 'A3', 'Exact names', 'Last name only', 'Olson', 'results', array( 'John Olson, Fargo: exact', 'John Olson, Minot: exact' ), array(), 'A last name alone finds everyone with it. Olstad is not a match: it doesn\'t start with "olson" and is too far off to be a typo.' ),
			self::make( 'A4', 'Exact names', 'Two agents named Sarah Lund', 'Sarah Lund', 'results', array( 'Sarah Lund, Bismarck: exact', 'Sarah Lund, Devils Lake: exact' ), array(), 'Same name, different towns, both listed.' ),
			self::make( 'A5', 'Exact names', 'Agent with three offices', 'Karen Ostlie', 'results', array( 'Karen Ostlie, Rugby: exact' ), array(), 'Listed once, with the primary office and the other office towns (Towner, Bottineau).', array( 'other_towns' => array( 'Karen Ostlie' => array( 'Towner', 'Bottineau' ) ) ) ),

			// Middle names and initials.
			self::make( 'B1', 'Middle names and initials', 'Full middle name narrows two John Olsons to one', 'John Allen Olson', 'results', array( 'John Olson, Fargo: exact' ), array( 'John Olson, Minot: middle_differs' ), 'The other John Olson is still offered, labeled with that agent\'s different middle name.' ),
			self::make( 'B2', 'Middle names and initials', 'Middle initial', 'John R Olson', 'results', array( 'John Olson, Minot: exact' ), array( 'John Olson, Fargo: middle_differs' ), 'An initial matches the middle name that starts with it.' ),
			self::make( 'B3', 'Middle names and initials', 'Middle initial with a period', 'Sarah K. Lund', 'results', array( 'Sarah Lund, Bismarck: exact' ), array( 'Sarah Lund, Devils Lake: middle_differs' ), 'Periods are ignored.' ),
			self::make( 'B4', 'Middle names and initials', 'Full middle name, the other Sarah', 'Sarah Marie Lund', 'results', array( 'Sarah Lund, Devils Lake: exact' ), array( 'Sarah Lund, Bismarck: middle_differs' ), '' ),
			self::make( 'B5', 'Middle names and initials', 'Middle initial that neither agent has', 'John K Olson', 'suggestions', array(), array( 'John Olson, Fargo: middle_differs', 'John Olson, Minot: middle_differs' ), 'No exact match, so the no-results message appears, with both John Olsons under "Did you mean".' ),
			self::make( 'B6', 'Middle names and initials', 'Someone who goes by their middle name', 'Paul Solberg', 'results', array( 'Erik Solberg, Fargo: middle_name' ), array(), 'Erik Paul Solberg is found by middle name and last name.' ),

			// Nicknames and preferred names.
			self::make( 'C1', 'Nicknames and preferred names', 'The name an agent goes by', 'Bill Hagen', 'results', array( 'Bill Hagen, Jamestown: exact' ), array(), 'The agent system records William Hagen as going by Bill.' ),
			self::make( 'C2', 'Nicknames and preferred names', 'The legal name of an agent who goes by a nickname', 'William Hagen', 'results', array( 'Bill Hagen, Jamestown: exact' ), array(), 'The result explains: legal first name William, goes by Bill.' ),
			self::make( 'C3', 'Nicknames and preferred names', 'A different nickname for the same name', 'Will Hagen', 'results', array( 'Bill Hagen, Jamestown: nickname' ), array(), 'Will is a known short form of William.' ),
			self::make( 'C4', 'Nicknames and preferred names', 'Preferred first name alone', 'Ben', 'results', array( 'Ben Tollefson, Fargo: exact' ), array(), '' ),
			self::make( 'C5', 'Nicknames and preferred names', 'Legal first name alone', 'Benjamin', 'results', array( 'Ben Tollefson, Fargo: exact' ), array(), '' ),
			self::make( 'C6', 'Nicknames and preferred names', 'Nickname not recorded in the agent system', 'Nate Fisk', 'results', array( 'Nathan Fisk, Bismarck: nickname' ), array(), 'The bundled nickname list knows Nate is short for Nathan.' ),
			self::make( 'C7', 'Nicknames and preferred names', 'Formal name of an agent listed by a nickname', 'Cassandra Dukart', 'results', array( 'Cassie Dukart, Killdeer: nickname' ), array(), 'Works in both directions.' ),
			self::make( 'C8', 'Nicknames and preferred names', 'Variant spelling of a first name', 'Jon Olson', 'results', array( 'John Olson, Fargo: nickname', 'John Olson, Minot: nickname' ), array(), '' ),

			// Prefixes and partial names.
			self::make( 'D1', 'Partial names', 'A single letter', 'J', 'results', array( 'Justin Berg, Valley City: prefix', 'Joel Fugleberg, Hillsboro: prefix', 'Jared Lunde, New Town: prefix', 'Justus Moe, Williston: prefix', 'Jill Ness, Cooperstown: prefix', 'John Olson, Fargo: prefix', 'John Olson, Minot: prefix', 'Justine Thorson, Grand Forks: prefix' ), array(), 'Every agent whose first or last name starts with J, all eight, sorted by last name. Never a partial list.' ),
			self::make( 'D2', 'Partial names', 'Three names that share a beginning', 'Jus', 'results', array( 'Justin Berg, Valley City: prefix', 'Justus Moe, Williston: prefix', 'Justine Thorson, Grand Forks: prefix' ), array(), '' ),
			self::make( 'D3', 'Partial names', 'Justin, not Justine or Justus', 'Justin', 'results', array( 'Justin Berg, Valley City: exact', 'Justine Thorson, Grand Forks: prefix' ), array(), 'The exact match comes first. Justine also starts with "justin", so Justine Thorson is listed and labeled. Justus is two letters off, beyond the typo threshold for a six-letter word.' ),
			self::make( 'D4', 'Partial names', 'Justine', 'Justine', 'results', array( 'Justine Thorson, Grand Forks: exact' ), array( 'Justin Berg, Valley City: close_spelling' ), 'Justin is one letter off, so Justin Berg is offered under "Did you mean".' ),
			self::make( 'D5', 'Partial names', 'Last name that starts another last name', 'Lund', 'results', array( 'Sarah Lund, Bismarck: exact', 'Sarah Lund, Devils Lake: exact', 'Jared Lunde, New Town: prefix' ), array(), '' ),
			self::make( 'D6', 'Partial names', 'Short last name', 'Moe', 'results', array( 'Justus Moe, Williston: exact', 'Ingrid Moen, Minot: prefix' ), array(), 'Three letters or fewer get no typo matching, so "Moe" doesn\'t offer "Joe" or "Roe".' ),
			self::make( 'D7', 'Partial names', 'Start of first and last name', 'Bil Hag', 'results', array( 'Bill Hagen, Jamestown: prefix' ), array(), '' ),
			self::make( 'D8', 'Partial names', 'A letter no agent\'s name starts with', 'X', 'none', array(), array(), 'The standard no-results message.' ),

			// Typos.
			self::make( 'E1', 'Typos ("Did you mean")', 'Missing letter', 'Jstin', 'suggestions', array(), array( 'Justin Berg, Valley City: close_spelling' ), '' ),
			self::make( 'E2', 'Typos ("Did you mean")', 'Common surname misspelling', 'John Olsen', 'suggestions', array(), array( 'John Olson, Fargo: close_spelling', 'John Olson, Minot: close_spelling' ), '' ),
			self::make( 'E3', 'Typos ("Did you mean")', 'Misspelled last name alone', 'Thorsen', 'suggestions', array(), array( 'Justine Thorson, Grand Forks: close_spelling' ), '' ),
			self::make( 'E4', 'Typos ("Did you mean")', 'An exact match with a similar name nearby', 'Hagen', 'results', array( 'Bill Hagen, Jamestown: exact' ), array( 'Maren Haugen, Fargo: close_spelling' ), 'Hagen and Haugen are easy to confuse, so Haugen is offered too, clearly labeled.' ),
			self::make( 'E5', 'Typos ("Did you mean")', 'Misspelled town', 'Bismark', 'none', array(), array(), 'Offers a search near Bismarck.', array( 'alternatives' => array( 'Bismarck' ) ) ),
			self::make( 'E6', 'Typos ("Did you mean")', 'Nothing close', 'Zzyzx', 'none', array(), array(), 'The standard no-results message, with tips.' ),
			self::make( 'E7', 'Typos ("Did you mean")', 'The start of a town, while it is still being typed', 'Far', 'none', array(), array(), 'Offers a search near Fargo before the visitor finishes typing it.', array( 'alternatives' => array( 'Fargo' ) ) ),

			// Departed agents.
			self::make( 'F1', 'Departed agents', 'Full name of an agent with no current listing', 'Dale Kvamme', 'results', array( 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby', 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford' ), array(), 'Says there is no current listing for Dale Kvamme and lists agents near that agent\'s former office in Harvey. Nobody is within 25 miles, so it widens to 50 and says so. Karen Ostlie writes all of Dale Kvamme\'s lines (auto, home, farm and ranch), so Karen Ostlie comes first, though farthest away. The departed agent never appears in the list.', array( 'mode' => 'departed', 'departed' => 'Dale Kvamme', 'radius' => 50, 'message' => 'Here are agents near Harvey. No agents within 25 miles, so we searched within 50 miles.', 'absent' => array( 'Dale Kvamme' ) ) ),
			self::make( 'F2', 'Departed agents', 'Last name alone', 'Kvamme', 'results', array( 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby', 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford' ), array(), 'An exact last name is enough.', array( 'mode' => 'departed', 'departed' => 'Dale Kvamme', 'absent' => array( 'Dale Kvamme' ) ) ),
			self::make( 'F3', 'Departed agents', 'The start of the name only', 'Kvam', 'none', array(), array(), 'A partial name doesn\'t say there is no current listing; it takes an exact name or a nickname.', array( 'mode' => 'name' ) ),
			self::make( 'F4', 'Departed agents', 'The former office\'s ZIP code', '58341', 'results', array( 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford', 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby' ), array(), 'A plain place search: no active agent within 25 miles of Harvey, so it widens to 50 miles on its own and says so. Nearest first, with no same-lines ranking.', array( 'absent' => array( 'Dale Kvamme' ), 'radius' => 50, 'message' => 'No agents within 25 miles, so we searched within 50 miles.', 'place' => 'Harvey, ND 58341' ) ),
			self::make( 'F5', 'Departed agents', 'Same lines first, then nearest, within 100 miles', 'Dale Kvamme', 'results', array( 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby', 'Travis Nelson, Garrison: nearby, 69 mi to Garrison', 'Leah Schaff, Mandan: nearby, 79 mi to Mandan', 'Greg Bauer, Bismarck: nearby, 79 mi to Mandan', 'Bill Hagen, Jamestown: nearby, 83 mi to Jamestown', 'Jill Ness, Cooperstown: nearby, 87 mi to Cooperstown', 'Arlo Bitz, Linton: nearby, 88 mi to Napoleon', 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford', 'Kevin Hoff, Velva: nearby, 50 mi to Velva', 'Sarah Lund, Devils Lake: nearby, 55 mi to Devils Lake', 'Neil Brandvold, Cando: nearby, 60 mi to Cando', 'Molly Herr, Washburn: nearby, 61 mi to Washburn', 'John Olson, Minot: nearby, 70 mi to Minot', 'Ingrid Moen, Minot: nearby, 70 mi to Minot', 'Hannah Fjeld, Minot: nearby, 71 mi to Minot', 'Paige Wolden, Bismarck: nearby, 73 mi to Bismarck', 'Ava Kraft, Bismarck: nearby, 73 mi to Bismarck', 'Nathan Fisk, Bismarck: nearby, 73 mi to Bismarck', 'Derek Stenberg, Minot: nearby, 73 mi to Minot', 'Ruth Langer, Rolla: nearby, 77 mi to Rolla', 'Sarah Lund, Bismarck: nearby, 77 mi to Bismarck', 'Amanda Stroh, Jamestown: nearby, 82 mi to Jamestown', 'Kayla Bachmeier, Beulah: nearby, 85 mi to Hazen', 'Paul Hovde, Langdon: nearby, 99 mi to Langdon' ), array(), 'Every agent within 100 miles of Harvey is listed. The seven who write all of Dale Kvamme\'s lines come first, nearest first; then everyone else, nearest first.', array( 'mode' => 'departed', 'radius' => 100, 'noted' => array( 'Karen Ostlie', 'Travis Nelson', 'Leah Schaff', 'Greg Bauer', 'Bill Hagen', 'Jill Ness', 'Arlo Bitz' ) ), 100 ),
			self::make( 'F6', 'Departed agents', 'The same-lines note on the result card', 'Dale Kvamme', 'results', array( 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby', 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford' ), array(), 'Only Karen Ostlie\'s card says they write the same lines as Dale Kvamme. The answer carries Dale Kvamme\'s lines, so the page and the in-place search show the same thing.', array( 'noted' => array( 'Karen Ostlie' ), 'note' => 'Writes the same lines as Dale Kvamme', 'departed_lines' => array( 'auto', 'home', 'farm-ranch' ) ) ),

			// Places.
			self::make( 'G1', 'Towns and ZIP codes', 'ZIP code in a city', '58103', 'results', array( 'Kristin Dahl, Fargo: nearby, 0 mi to Fargo', 'John Olson, Fargo: nearby, 0 mi to Fargo', 'Tyler Brekke, Fargo: nearby, 1 mi to Fargo', 'Ben Tollefson, Fargo: nearby, 2 mi to Fargo', 'Erik Solberg, Fargo: nearby, 3 mi to Fargo', 'Brady Lindgren, West Fargo: nearby, 4 mi to West Fargo', 'Maren Haugen, Fargo: nearby, 5 mi to Fargo', 'Anna Ressler, Casselton: nearby, 19 mi to Casselton' ), array(), 'Everyone within 25 miles, nearest first.', array( 'place' => 'Fargo, ND 58103' ) ),
			self::make( 'G2', 'Towns and ZIP codes', 'Town name with state', 'Minot, ND', 'results', array( 'Hannah Fjeld, Minot: nearby, 2 mi to Minot', 'Ingrid Moen, Minot: nearby, 2 mi to Minot', 'John Olson, Minot: nearby, 2 mi to Minot', 'Derek Stenberg, Minot: nearby, 2 mi to Minot', 'Kevin Hoff, Velva: nearby, 22 mi to Velva' ), array(), '', array( 'place' => 'Minot, ND' ) ),
			self::make( 'G3', 'Towns and ZIP codes', 'Two-word town', 'Devils Lake', 'results', array( 'Sarah Lund, Devils Lake: nearby, 0 mi to Devils Lake' ), array(), '' ),
			self::make( 'G4', 'Towns and ZIP codes', 'Remote town with no agent of its own', 'Bowbells', 'results', array( 'Darla Olstad, Kenmare: nearby, 12 mi to Kenmare' ), array(), 'Towns without an agent still work, because the town list includes them.' ),
			self::make( 'G5', 'Towns and ZIP codes', 'Same town, wider radius', 'Bowbells', 'results', array( 'Darla Olstad, Kenmare: nearby, 12 mi to Kenmare', 'Heidi Aaland, Stanley: nearby, 34 mi to Stanley', 'Colby Ekre, Williston: nearby, 42 mi to Tioga', 'Gary Rognlien, Crosby: nearby, 48 mi to Crosby' ), array(), 'Colby Ekre is measured to the Tioga office, the nearer of two.', array(), 50 ),
			self::make( 'G6', 'Towns and ZIP codes', 'A multi-office agent\'s second office', 'Towner', 'results', array( 'Karen Ostlie, Rugby: nearby, 0 mi to Towner' ), array(), 'Distance is measured to the agent\'s nearest office, and that office\'s town is shown.' ),
			self::make( 'G7', 'Towns and ZIP codes', 'Far corner of the state', 'Crosby', 'results', array( 'Gary Rognlien, Crosby: nearby, 0 mi to Crosby' ), array(), '' ),
			self::make( 'G8', 'Towns and ZIP codes', 'Far corner, 50 miles', 'Crosby', 'results', array( 'Gary Rognlien, Crosby: nearby, 0 mi to Crosby', 'Colby Ekre, Williston: nearby, 39 mi to Tioga' ), array(), '', array(), 50 ),
			self::make( 'G9', 'Towns and ZIP codes', 'ZIP code outside the area', '12345', 'none', array(), array(), 'The standard no-results message says the ZIP isn\'t on file.' ),
			self::make( 'G10', 'Towns and ZIP codes', 'Name and town together', 'John Olson Minot', 'results', array( 'John Olson, Minot: exact, 2 mi to Minot', 'John Olson, Fargo: exact, 230 mi to Fargo' ), array(), 'This is what /john-olson-minot becomes. The Minot John Olson comes first; the other is still listed.', array( 'place' => 'Minot, ND' ) ),
			self::make( 'G11', 'Towns and ZIP codes', 'Town with no agent nearby, smallest distance chosen', 'Harvey', 'results', array( 'Roger Schlenker, McClusky: nearby, 31 mi to McClusky', 'Lisa Grenz, Carrington: nearby, 38 mi to New Rockford', 'Karen Ostlie, Rugby: nearby, 42 mi to Rugby' ), array(), 'Nobody within 10 or 25 miles, so it widens to 50 and the note names the last distance that found nobody.', array( 'radius' => 50, 'message' => 'No agents within 25 miles, so we searched within 50 miles.' ), 10 ),
			self::make( 'G12', 'Towns and ZIP codes', 'Town, state and ZIP code, as in a mailing address', 'Bismarck, ND 58501', 'results', array( 'Sarah Lund, Bismarck: nearby, 1 mi to Bismarck', 'Greg Bauer, Bismarck: nearby, 4 mi to Bismarck', 'Nathan Fisk, Bismarck: nearby, 4 mi to Bismarck', 'Ava Kraft, Bismarck: nearby, 4 mi to Bismarck', 'Paige Wolden, Bismarck: nearby, 5 mi to Bismarck', 'Leah Schaff, Mandan: nearby, 6 mi to Mandan' ), array(), 'The state and ZIP after the comma are read as part of the address, not as a first name.', array( 'place' => 'Bismarck, ND' ) ),
			self::make( 'G13', 'Towns and ZIP codes', 'Name, comma, town', 'John Olson, Minot', 'results', array( 'John Olson, Minot: exact, 2 mi to Minot', 'John Olson, Fargo: exact, 230 mi to Fargo' ), array(), 'A town after the comma is a town, so this reads like G10, not as "Last, First".', array( 'place' => 'Minot, ND' ) ),

			// Lines of business (the finder's Which agents setting, or ?line= in a link).
			self::make( 'H1', 'Lines of business', 'Farm and ranch agents near a city', 'Minot', 'results', array( 'John Olson, Minot: nearby, 2 mi to Minot' ), array(), 'Only agents who write farm and ranch. The other Minot agents don\'t.', array(), 0, array( 'farm-ranch' ) ),
			self::make( 'H2', 'Lines of business', 'A line with few agents widens on its own', 'Hettinger', 'results', array( 'Shane Dvorak, Dickinson: nearby, 61 mi to Dickinson', 'Kayla Bachmeier, Beulah: nearby, 96 mi to Beulah' ), array(), 'Nobody who writes business within 25 or 50 miles, so it searches 100 and says so.', array( 'radius' => 100, 'message' => 'No agents who write business insurance within 50 miles, so we searched within 100 miles.' ), 0, array( 'business' ) ),
			self::make( 'H3', 'Lines of business', 'Nobody within 100 miles lists the nearest three', 'Hettinger', 'results', array( 'Sarah Lund, Bismarck: nearby, 105 mi to Bismarck', 'Ava Kraft, Bismarck: nearby, 108 mi to Bismarck', 'Molly Herr, Washburn: nearby, 117 mi to Washburn' ), array(), 'Life agents are farthest apart. Rather than no results, the three nearest, however far, with a note.', array( 'message' => 'No agents who write life insurance within 100 miles, so these are the nearest.' ), 0, array( 'life' ) ),
			self::make( 'H4', 'Lines of business', 'A name search lists the line\'s agents first, then the others', 'John Olson', 'results', array( 'John Olson, Fargo: exact' ), array(), 'The Fargo John Olson writes business. The Minot one doesn\'t, so he follows under "Also matching": someone looking for their own agent still finds them.', array( 'others' => array( 'John Olson, Minot: exact' ) ), 0, array( 'business' ) ),
			self::make( 'H5', 'Lines of business', 'Two lines: agents who write either', 'Williston', 'results', array( 'Justus Moe, Williston: nearby, 0 mi to Williston' ), array(), 'Crop alone would widen to 100 miles; Justus Moe writes business in Williston, so crop or business stays at 25.', array( 'radius' => 25 ), 0, array( 'crop', 'business' ) ),
			self::make( 'H6', 'Lines of business', 'A finder set to list its agents, before a search', '', 'results', array( 'Kayla Bachmeier, Beulah: listed', 'Shane Dvorak, Dickinson: listed', 'Nathan Fisk, Bismarck: listed', 'Ava Kraft, Bismarck: listed', 'Jared Lunde, New Town: listed', 'Justus Moe, Williston: listed', 'Aaron Nygaard, Grand Forks: listed', 'John Olson, Fargo: listed', 'Erik Solberg, Fargo: listed', 'Derek Stenberg, Minot: listed', 'Cody Tveit, Watford City: listed' ), array(), 'The Business page: every agent who writes business, by last name, until someone searches.', array( 'list' => true, 'mode' => 'list' ), 0, array( 'business' ) ),
			self::make( 'H7', 'Lines of business', 'A name only an agent outside the line has', 'Ben', 'none', array(), array(), 'No business agent is named Ben, so it says so and lists Ben Tollefson under "Also matching".', array( 'others' => array( 'Ben Tollefson, Fargo: exact' ) ), 0, array( 'business' ) ),
			self::make( 'H8', 'Lines of business', 'A departed agent on a line page', 'Dale Kvamme', 'results', array( 'Ava Kraft, Bismarck: nearby, 73 mi to Bismarck', 'Nathan Fisk, Bismarck: nearby, 73 mi to Bismarck', 'Derek Stenberg, Minot: nearby, 73 mi to Minot', 'Kayla Bachmeier, Beulah: nearby, 85 mi to Hazen' ), array(), 'Says there is no current listing, then lists business agents near that agent\'s old office, widening to 100 miles. None of them writes farm and ranch, so nobody is marked and the order is by distance.', array( 'departed' => 'Dale Kvamme', 'radius' => 100, 'noted' => array() ), 0, array( 'business' ) ),

			// A search that names a line of business (its label or slug), as on the site search or /farm-and-ranch/ for a visitor who can't see that page.
			self::make( 'I1', 'Line names', 'A line\'s label', 'Farm and ranch', 'results', $farm_ranch, array(), 'Every agent who writes farm and ranch, by last name, as a finder set to list them would show, with a note that this is a line of business. What /farm-and-ranch/ becomes for a visitor while that page is pending.', array( 'mode' => 'line', 'message' => 'That’s a line of business, so here is every agent who writes it, by last name.' ) ),
			self::make( 'I2', 'Line names', 'A line\'s slug, as in a ?line= link', 'farm-ranch', 'results', $farm_ranch, array(), 'Read the same as the label.', array( 'mode' => 'line' ) ),
			self::make( 'I3', 'Line names', 'A one-word line', 'Business', 'results', array( 'Kayla Bachmeier, Beulah: listed', 'Shane Dvorak, Dickinson: listed', 'Nathan Fisk, Bismarck: listed', 'Ava Kraft, Bismarck: listed', 'Jared Lunde, New Town: listed', 'Justus Moe, Williston: listed', 'Aaron Nygaard, Grand Forks: listed', 'John Olson, Fargo: listed', 'Erik Solberg, Fargo: listed', 'Derek Stenberg, Minot: listed', 'Cody Tveit, Watford City: listed' ), array(), 'The same list the Business page shows before a search (H6).', array( 'mode' => 'line' ) ),
			self::make( 'I4', 'Line names', 'A line named on a page filtered to another line', 'Farm and ranch', 'results', $farm_ranch, array(), 'The line the visitor typed replaces the page\'s own filter (here, business).', array( 'mode' => 'line' ), 0, array( 'business' ) ),
			self::make( 'I5', 'Line names', 'One word of a line\'s label', 'Farm', 'none', array(), array(), 'Only a whole label or slug is a line. "Farm" is searched as a name, and no agent has it.', array( 'mode' => 'name' ) ),
			self::make( 'I6', 'Line names', 'A line with more words after it', 'Auto insurance', 'none', array(), array(), 'Not a line name, so it is searched as a name, as before.', array( 'mode' => 'name' ) ),
			self::make( 'I7', 'Line names', 'A first name that isn\'t a line', 'Bill', 'results', array( 'Bill Hagen, Jamestown: exact' ), array( 'Jill Ness, Cooperstown: close_spelling' ), 'Names are unaffected.', array( 'mode' => 'name' ) ),
			self::make( 'I8', 'Line names', 'A town that isn\'t a line', 'Center', 'results', array( 'Molly Herr, Washburn: nearby, 18 mi to Washburn', 'Kayla Bachmeier, Beulah: nearby, 20 mi to Hazen' ), array(), 'Towns are unaffected.', array( 'mode' => 'place' ) ),

			// Search rules (Agents > Search rules), run on rules() rather than the site's own.
			self::make( 'R1', 'Search rules', 'A "search for instead" rule', 'hail damage', 'results', $farm_ranch, array(), 'Answered as if the visitor had typed "farm and ranch", and every result says which rule found it.', array( 'mode' => 'line', 'rule' => 'Search rule: hail damage means farm and ranch' ) ),
			self::make( 'R2', 'Search rules', 'Capitals, spaces and punctuation don\'t matter', '  HAIL-Damage! ', 'results', $farm_ranch, array(), 'Read the way the finder reads every search, so it matches the same rule as R1.', array( 'mode' => 'line', 'rule' => 'Search rule: hail damage means farm and ranch' ) ),
			self::make( 'R3', 'Search rules', 'A "show an agent" rule', 'our rugby agent', 'results', array( 'Karen Ostlie, Rugby: rule' ), array(), 'Lists the one agent the rule chose, saying why.', array( 'mode' => 'rule', 'rule' => 'Search rule: chosen for “our rugby agent”' ) ),
			self::make( 'R4', 'Search rules', 'An agent rule read the same way', 'Our  Rugby-Agent', 'results', array( 'Karen Ostlie, Rugby: rule' ), array(), '', array( 'mode' => 'rule', 'rule' => 'Search rule: chosen for “our rugby agent”' ) ),
			self::make( 'R5', 'Search rules', 'A rule that points at another rule\'s search applies once', 'loop check one', 'none', array(), array(), '"loop check one" means "loop check two", which has a rule of its own (Minot). Rules apply once, so this is the finder\'s own answer for "loop check two": no agent, and no loop.', array( 'mode' => 'name', 'rule' => 'Search rule: loop check one means loop check two' ) ),
			self::make( 'R6', 'Search rules', 'More words than the rule\'s search', 'hail damage claim', 'none', array(), array(), 'A rule matches the whole search only, so this is searched as before, as a name.', array( 'mode' => 'name', 'rule' => false ) ),
		);
	}

	/**
	 * The rules the R scenarios run on, in place of the site's own.
	 *
	 * The agent is Karen Ostlie, by agent system ID (data/agents.json).
	 *
	 * @return array<int, array{phrase: string, type: string, target?: string, agent?: string}>
	 */
	public static function rules(): array {
		return array(
			array(
				'phrase' => 'hail damage',
				'type'   => 'search',
				'target' => 'farm and ranch',
			),
			array(
				'phrase' => 'our rugby agent',
				'type'   => 'agent',
				'agent'  => 'AGT-1029',
			),
			array(
				'phrase' => 'loop check one',
				'type'   => 'search',
				'target' => 'loop check two',
			),
			array(
				'phrase' => 'loop check two',
				'type'   => 'search',
				'target' => 'Minot',
			),
		);
	}

	private static function make( string $id, string $area, string $title, string $query, string $status, array $matches, array $did_you_mean, string $why, array $also = array(), int $radius = 0, array $lines = array() ): array {
		return compact( 'id', 'area', 'title', 'query', 'radius', 'lines', 'status', 'matches', 'did_you_mean', 'why', 'also' );
	}

	/**
	 * One result row in the scenario format.
	 */
	public static function describe( array $item ): string {
		$row = sprintf( '%s, %s: %s', $item['name'], $item['primary_town'], $item['match'] );
		if ( null !== $item['distance'] ) {
			$row .= sprintf( ', %d mi to %s', (int) round( $item['distance'] ), preg_replace( '/, [A-Z]{2}$/', '', $item['town'] ) );
		}
		return $row;
	}

	/**
	 * Runs every scenario and invariant.
	 *
	 * @return array{scenarios: array[], invariants: array[], total: int, failed: int}
	 */
	public static function run( Finder $finder ): array {
		$scenarios = array();
		$seen      = array();
		foreach ( self::all() as $scenario ) {
			$answer   = $finder->search( $scenario['query'], $scenario['radius'] ? $scenario['radius'] : Finder::DEFAULT_RADIUS, $scenario['lines'], ! empty( $scenario['also']['list'] ) );
			$seen[]   = $answer;
			$got      = array_map( array( self::class, 'describe' ), $answer['results'] );
			$got_dym  = array_map( array( self::class, 'describe' ), $answer['suggestions'] );
			$problems = array();

			if ( $scenario['status'] !== $answer['status'] ) {
				$problems[] = sprintf( 'status %s, expected %s', $answer['status'], $scenario['status'] );
			}
			if ( $got !== $scenario['matches'] ) {
				$problems[] = 'matches were [' . implode( ' | ', $got ) . ']';
			}
			if ( $got_dym !== $scenario['did_you_mean'] ) {
				$problems[] = '"did you mean" was [' . implode( ' | ', $got_dym ) . ']';
			}
			$also = $scenario['also'];
			foreach ( $also['absent'] ?? array() as $name ) {
				foreach ( array_merge( $answer['results'], $answer['suggestions'] ) as $item ) {
					if ( $item['name'] === $name ) {
						$problems[] = $name . ' appeared';
					}
				}
			}
			if ( isset( $also['radius'] ) && $also['radius'] !== $answer['radius'] ) {
				$problems[] = sprintf( 'searched %d miles, expected %d', $answer['radius'], $also['radius'] );
			}
			if ( isset( $also['mode'] ) && $also['mode'] !== $answer['mode'] ) {
				$problems[] = sprintf( 'mode %s, expected %s', $answer['mode'], $also['mode'] );
			}
			if ( isset( $also['departed'] ) && ( $answer['departed']['name'] ?? '' ) !== $also['departed'] ) {
				$problems[] = sprintf( 'departed agent "%s", expected "%s"', $answer['departed']['name'] ?? '', $also['departed'] );
			}
			if ( isset( $also['noted'] ) ) {
				$noted = array_column( array_filter( $answer['results'], static fn( $item ) => '' !== $item['note'] ), 'name' );
				if ( $noted !== $also['noted'] ) {
					$problems[] = 'same-lines notes on [' . implode( ', ', $noted ) . ']';
				}
			}
			if ( isset( $also['note'] ) ) {
				foreach ( $answer['results'] as $item ) {
					if ( '' !== $item['note'] && $also['note'] !== $item['note'] ) {
						$problems[] = sprintf( '%s note "%s"', $item['name'], $item['note'] );
					}
				}
			}
			if ( isset( $also['departed_lines'] ) && ( $answer['departed']['lines'] ?? null ) !== $also['departed_lines'] ) {
				$problems[] = 'departed agent\'s lines were [' . implode( ', ', (array) ( $answer['departed']['lines'] ?? array() ) ) . ']';
			}
			if ( isset( $also['message'] ) && $also['message'] !== $answer['message'] ) {
				$problems[] = sprintf( 'note "%s"', $answer['message'] );
			}
			if ( isset( $also['others'] ) ) {
				$others = array_map( array( self::class, 'describe' ), $answer['others'] );
				if ( $others !== $also['others'] ) {
					$problems[] = 'others were [' . implode( ' | ', $others ) . ']';
				}
			}
			if ( isset( $also['place'] ) && ( $answer['place']['label'] ?? '' ) !== $also['place'] ) {
				$problems[] = sprintf( 'place "%s", expected "%s"', $answer['place']['label'] ?? '', $also['place'] );
			}
			if ( isset( $also['alternatives'] ) ) {
				$alternatives = array_column( $answer['alternatives'], 'query' );
				if ( $alternatives !== $also['alternatives'] ) {
					$problems[] = 'alternatives were [' . implode( ', ', $alternatives ) . ']';
				}
			}
			if ( array_key_exists( 'rule', $also ) ) {
				$rule = $answer['rule']['why'] ?? false;
				if ( $rule !== $also['rule'] ) {
					$problems[] = false === $rule ? 'no rule applied' : sprintf( 'rule "%s"', $rule );
				}
				foreach ( false === $also['rule'] ? array() : $answer['results'] as $item ) {
					if ( $item['why'] !== $also['rule'] ) {
						$problems[] = sprintf( '%s says "%s"', $item['name'], $item['why'] );
					}
				}
			}
			foreach ( $also['other_towns'] ?? array() as $name => $towns ) {
				foreach ( $answer['results'] as $item ) {
					if ( $item['name'] === $name && $item['other_towns'] !== $towns ) {
						$problems[] = sprintf( '%s other towns were [%s]', $name, implode( ', ', $item['other_towns'] ) );
					}
				}
			}

			$scenarios[] = $scenario + array(
				'got'      => implode( ' | ', array_merge( $got, array_map( static fn( $row ) => 'DYM ' . $row, $got_dym ) ) ),
				'answer'   => $answer['summary'],
				'problems' => $problems,
				'pass'     => ! $problems,
			);
		}

		$invariants = self::invariants( $finder, $seen );
		$failed     = count( array_filter( $scenarios, static fn( $s ) => ! $s['pass'] ) ) + count( array_filter( $invariants, static fn( $i ) => ! $i['pass'] ) );

		return array(
			'scenarios'  => $scenarios,
			'invariants' => $invariants,
			'total'      => count( $scenarios ) + count( $invariants ),
			'failed'     => $failed,
		);
	}

	/**
	 * Rules that must hold for every search, not just the listed ones.
	 *
	 * @param array[] $seen Answers from the scenarios.
	 */
	private static function invariants( Finder $finder, array $seen ): array {
		$index = AgentIndex::all();
		$out   = array();

		// 1. A single letter returns every agent whose first, preferred or last name starts with it.
		$problems = array();
		foreach ( range( 'a', 'z' ) as $letter ) {
			$expected = array();
			foreach ( $index as $agent ) {
				foreach ( array( 'n_first', 'n_preferred', 'n_last' ) as $key ) {
					if ( '' !== $agent[ $key ] && str_starts_with( $agent[ $key ], $letter ) ) {
						$expected[] = $agent['id'];
						break;
					}
				}
			}
			$answer = $finder->search( $letter );
			$seen[] = $answer;
			$got    = array_column( $answer['results'], 'id' );
			sort( $expected );
			sort( $got );
			if ( $expected !== $got ) {
				$problems[] = sprintf( '"%s" returned %d of %d', strtoupper( $letter ), count( $got ), count( $expected ) );
			}
		}
		$out[] = self::invariant( 'Every one-letter search, A to Z, returns every agent whose first, preferred or last name starts with that letter', $problems );

		// 2. Only published, active agents can ever appear.
		$problems = array();
		$excluded = get_posts(
			array(
				'post_type'   => \AgentDirectory\PostType::NAME,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		$excluded = array_filter( $excluded, static fn( $id ) => 'publish' !== get_post_status( $id ) || 'departed' === get_post_meta( $id, 'agent_status', true ) );
		if ( ! $excluded ) {
			$problems[] = 'no departed or unpublished agent exists to test with';
		}
		foreach ( $seen as $answer ) {
			foreach ( array_merge( $answer['results'], $answer['suggestions'] ) as $item ) {
				if ( in_array( $item['id'], $excluded, true ) || ! isset( $index[ $item['id'] ] ) ) {
					$problems[] = sprintf( '%s appeared for "%s"', $item['name'], $answer['query'] );
				}
			}
		}
		$out[] = self::invariant( 'No departed or unpublished agent appears in any result or suggestion', array_unique( $problems ) );

		// 2a. Only a departed agent's name marks agents as writing the same lines; those agents write every one of them and come first.
		$problems = array();
		foreach ( $seen as $answer ) {
			$after_unmarked = false;
			foreach ( array_merge( $answer['results'], $answer['others'], $answer['suggestions'] ) as $item ) {
				if ( '' === $item['note'] ) {
					$after_unmarked = true;
					continue;
				}
				if ( 'departed' !== $answer['mode'] ) {
					$problems[] = sprintf( '%s is marked for "%s", not a departed agent\'s name', $item['name'], $answer['query'] );
				} elseif ( $after_unmarked ) {
					$problems[] = sprintf( '%s is marked but listed after an unmarked agent for "%s"', $item['name'], $answer['query'] );
				} elseif ( array_diff( $answer['departed']['lines'], $index[ $item['id'] ]['line_slugs'] ?? array() ) ) {
					$problems[] = sprintf( '%s is marked but doesn\'t write all of %s\'s lines', $item['name'], $answer['departed']['name'] );
				}
			}
		}
		$out[] = self::invariant( 'Only a search for a departed agent\'s name marks agents who write the same lines, and lists them first', array_unique( $problems ) );

		// 3. Place searches: within the radius searched, nearest first, each agent once,
		// widened only when the smaller radius found nobody.
		$problems = array();
		foreach ( array( '58103', 'Minot', 'Bowbells', 'Crosby', 'Jamestown', '58801', 'Rugby', 'Harvey', 'Grenora', 'Hettinger', 'Pembina' ) as $place ) {
			foreach ( Finder::RADIUS_OPTIONS as $radius ) {
				$answer   = $finder->search( $place, $radius );
				$searched = $answer['radius'];
				$last     = -1.0;
				$ids      = array();
				if ( $searched < $radius || $answer['widened'] !== ( $searched !== $radius ) ) {
					$problems[] = sprintf( '%s within %d: searched %d', $place, $radius, $searched );
				}
				foreach ( $answer['results'] as $item ) {
					if ( $item['distance'] > $searched || $item['distance'] < $last ) {
						$problems[] = sprintf( '%s within %d: %s out of place', $place, $radius, $item['name'] );
					}
					$last  = $item['distance'];
					$ids[] = $item['id'];
				}
				if ( count( $ids ) !== count( array_unique( $ids ) ) ) {
					$problems[] = sprintf( '%s within %d: an agent is listed twice', $place, $radius );
				}
				if ( $answer['widened'] ) {
					$smaller = max( array_filter( Finder::RADIUS_OPTIONS, static fn( $option ) => $option < $searched ) );
					if ( $finder->search( $place, $smaller )['radius'] !== $searched ) {
						$problems[] = sprintf( '%s within %d: widened although %d miles had agents', $place, $radius, $smaller );
					}
					if ( '' === $answer['message'] ) {
						$problems[] = sprintf( '%s within %d: widened without a note', $place, $radius );
					}
				}
				if ( ! $answer['results'] && 100 !== $searched ) {
					$problems[] = sprintf( '%s within %d: no results before trying 100 miles', $place, $radius );
				}
			}
		}
		$out[] = self::invariant( 'Town and ZIP searches list each agent once, nearest first, within the distance searched, and widen (with a note) only when a smaller distance found nobody', $problems );

		// 3a. Filtered place searches list only agents who write one of the lines, and never come back empty while someone writes them.
		$problems = array();
		foreach ( array( 'Minot', 'Hettinger', 'Crosby', 'Pembina', 'Grenora', '58103' ) as $place ) {
			foreach ( array_keys( \AgentDirectory\AgentMeta::LINES ) as $line ) {
				$answer = $finder->search( $place, Finder::DEFAULT_RADIUS, array( $line ) );
				if ( 'results' !== $answer['status'] ) {
					$problems[] = sprintf( '%s, %s: %s', $place, $line, $answer['status'] );
				}
				foreach ( $answer['results'] as $item ) {
					if ( ! in_array( $line, $index[ $item['id'] ]['line_slugs'], true ) ) {
						$problems[] = sprintf( '%s, %s: %s doesn\'t write it', $place, $line, $item['name'] );
					}
				}
				if ( $answer['beyond'] && ( count( $answer['results'] ) > Finder::NEAREST_BEYOND || '' === $answer['message'] ) ) {
					$problems[] = sprintf( '%s, %s: nearest list without its note, or too long', $place, $line );
				}
			}
		}
		$out[] = self::invariant( 'A line of business filter lists only agents who write it, and lists the nearest ones when nobody is within 100 miles', $problems );

		// 3b. Only 100 miles with nobody is a no-results answer. The demo state has an agent within 100 miles of every town, so this runs on an empty agent list.
		$problems = array();
		$nobody   = ( new Finder( array(), Places::from_file( \AgentDirectory\DIR . '/data/zip-centroids.json' ) ) )->search( 'Minot' );
		if ( 'none' !== $nobody['status'] || 100 !== $nobody['radius'] || 'No agents within 100 miles of Minot, ND.' !== $nobody['summary'] ) {
			$problems[] = sprintf( 'got %s, %d miles, "%s"', $nobody['status'], $nobody['radius'], $nobody['summary'] );
		}
		$out[] = self::invariant( 'A town or ZIP search is a no-results answer only when nobody is within 100 miles', $problems );

		// 4. Every result links to the agent's canonical profile URL and says why it matched.
		$problems = array();
		$codes    = array_merge( array_values( NameMatcher::CODES ), array( 'nearby', 'listed', 'rule' ) );
		foreach ( $seen as $answer ) {
			foreach ( array_merge( $answer['results'], $answer['others'], $answer['suggestions'] ) as $item ) {
				if ( (string) get_permalink( $item['id'] ) !== $item['url'] || ! str_contains( $item['url'], '/agents/' ) ) {
					$problems[] = sprintf( '%s links to %s', $item['name'], $item['url'] );
				}
				if ( ! in_array( $item['match'], $codes, true ) || ( '' === $item['why'] && 'listed' !== $item['match'] ) ) {
					$problems[] = sprintf( '%s has no reason', $item['name'] );
				}
			}
		}
		$out[] = self::invariant( 'Every result links to the agent\'s own /agents/ page and says why it matched (a list before a search has no reason to give)', array_unique( $problems ) );

		// 5. The REST endpoint gives the same answer as the finder.
		$problems = array();
		foreach ( array( array( 'john olson', 25, '' ), array( 'j', 25, '' ), array( '58341', 25, '' ), array( 'Bowbells', 50, '' ), array( 'jstin', 25, '' ), array( 'dale kvamme', 10, '' ), array( 'Hettinger', 25, 'life' ), array( 'Fargo', 25, 'home,auto' ) ) as [ $query, $radius, $line ] ) {
			$request = new \WP_REST_Request( 'GET', '/' . Hooks::REST_NAMESPACE . '/search' );
			$request->set_query_params(
				array(
					'q'      => $query,
					'radius' => $radius,
					'line'   => $line,
				)
			);
			$response = rest_do_request( $request );
			$data     = json_decode( (string) wp_json_encode( $response->get_data() ), true );
			$direct   = json_decode( (string) wp_json_encode( $finder->search( $query, $radius, Finder::lines( $line ) ) ), true );
			if ( 200 !== $response->get_status() || $data !== $direct ) {
				$problems[] = sprintf( '"%s" differs (HTTP %d)', $query, $response->get_status() );
			}
		}
		$out[] = self::invariant( 'The REST endpoint returns the same answer as the finder', $problems );

		// 6. Empty and odd input.
		$problems = array();
		foreach ( array( '', '   ', '<b></b>' ) as $query ) {
			$answer = $finder->search( $query );
			if ( 'empty' !== $answer['status'] || $answer['results'] ) {
				$problems[] = sprintf( '"%s" was %s', $query, $answer['status'] );
			}
		}
		if ( 25 !== $finder->search( 'Minot', 37 )['radius_requested'] ) {
			$problems[] = 'a radius that isn\'t offered was not reset to 25';
		}
		$listed = $finder->search( '', Finder::DEFAULT_RADIUS, array(), true );
		if ( 'list' !== $listed['mode'] || count( $listed['results'] ) !== count( $index ) ) {
			$problems[] = sprintf( 'a finder that lists its agents listed %d of %d', count( $listed['results'] ), count( $index ) );
		}
		$out[] = self::invariant( 'An empty search shows no results unless the finder lists its agents (then all of them), and an unoffered radius falls back to the default', $problems );

		// 7. The rendered block: a ?line= link filters, "Show all agents" clears
		// it, and searches stay at the page's own address (?page_id= on a
		// draft, the review link on a review copy). Otherwise a search on a
		// pending page goes to /?q=..., the home page.
		$problems = array();
		$finder_page = get_page_by_path( 'find-an-agent' );
		$business    = get_page_by_path( 'business' );
		if ( $finder_page ) {
			$html = self::render( array(), array( 'q' => 'Minot', 'line' => 'farm-ranch' ), $finder_page );
			if ( ! str_contains( $html, 'farm and ranch insurance within' ) ) {
				$problems[] = '?line=farm-ranch on Find an agent did not filter the results';
			}
			if ( 'farm-ranch' !== self::form_line( $html ) ) {
				$problems[] = 'the ?line= filter is not carried into the next search';
			}
			if ( ! str_contains( $html, 'name="line" data-wp-on--change' ) ) {
				$problems[] = 'the finder does not show the Coverage menu by default';
			}
			if ( ! preg_match( '/agent-finder__filter">.*?href="([^"]+)"/s', $html, $link ) || str_contains( html_entity_decode( $link[1] ), 'line=' ) ) {
				$problems[] = 'Show all agents on a ?line= link does not drop the filter';
			}
			// A search that is a line of business becomes the filter, so the
			// next town or name typed stays within that line.
			$html = self::render( array(), array( 'q' => 'farm and ranch' ), $finder_page );
			if ( 'farm-ranch' !== self::form_line( $html ) || ! str_contains( $html, 'data-line="farm-ranch"' ) ) {
				$problems[] = 'a search for a line of business ("farm and ranch") is not carried into the next search as the filter';
			}
			// With the Coverage menu turned off, the filter still rides along, hidden.
			$html = self::render( array( 'showCoverage' => false ), array( 'q' => 'farm and ranch' ), $finder_page );
			if ( ! preg_match( '/<input type="hidden" name="line" value="farm-ranch"/', $html ) || str_contains( $html, 'agent-finder__field--coverage' ) ) {
				$problems[] = 'with the Coverage menu off, the line filter is not kept in a hidden field';
			}
			$html = self::render( array(), array( 'q' => 'dale kvamme' ), $finder_page );
			if ( ! str_contains( $html, 'We couldn’t find a current listing for Dale Kvamme.' ) || ! preg_match( '/class="agent-card__note">Writes the same lines as Dale Kvamme</', $html ) ) {
				$problems[] = 'a departed agent\'s name does not show the headline and the same-lines note on the page';
			}
		}
		if ( $business ) {
			$html = self::render( array( 'lines' => array( 'business' ) ), array( 'q' => 'Minot' ), $business );
			if ( ! preg_match( '/agent-finder__filter">.*?href="([^"]+)"/s', $html, $link ) || ! str_contains( html_entity_decode( $link[1] ), 'line=all' ) ) {
				$problems[] = 'Show all agents on a filtered page does not link to ?line=all';
			}
			$html = self::render( array( 'lines' => array( 'business' ) ), array( 'q' => 'Minot', 'line' => 'all' ), $business );
			if ( str_contains( $html, 'business insurance within' ) ) {
				$problems[] = '?line=all did not clear a page\'s own filter';
			}
		}
		$draft = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'pending',
				'post_title'   => 'search-check draft',
				'post_content' => '<!-- wp:agent-directory/finder /-->',
			)
		);
		if ( $draft && ! is_wp_error( $draft ) ) {
			$page = get_post( $draft );
			$html = self::render( array(), array(), $page );
			if ( ! str_contains( $html, 'page_id=' . $draft ) || ! preg_match( '/name="page_id" value="' . $draft . '"/', $html ) ) {
				$problems[] = 'a search on a draft page would leave the page (no ?page_id= in the form)';
			}
			$key  = str_repeat( 'a', 40 );
			$html = self::render( array(), array(), $page, $key );
			if ( ! str_contains( $html, 'review_key=' . $key ) || ! preg_match( '/name="review_key" value="' . $key . '"/', $html ) ) {
				$problems[] = 'a search on a review copy would leave the review link';
			}
			wp_delete_post( $draft, true );
		}
		$out[] = self::invariant( 'The finder keeps its line filter (from a link, or a search that names a line) and the page\'s own address (a draft\'s ?page_id=, a review link) in every search, and shows a departed agent\'s same-lines note', $problems );

		// 8. A line's label or slug, or several joined by "and", lists exactly the agents who write any of them; no other search is read as a line.
		$problems = array();
		$named    = array( 'home and auto' => array( 'auto', 'home' ) );
		foreach ( \AgentDirectory\AgentMeta::LINES as $slug => $label ) {
			$named[ $label ]              = array( $slug );
			$named[ strtoupper( $slug ) ] = array( $slug );
		}
		foreach ( $named as $query => $lines ) {
			$answer   = $finder->search( $query );
			$expected = array_keys( array_filter( $index, static fn( $agent ) => (bool) array_intersect( $lines, $agent['line_slugs'] ) ) );
			$got      = array_column( $answer['results'], 'id' );
			sort( $expected );
			sort( $got );
			if ( 'line' !== $answer['mode'] || $got !== $expected ) {
				$problems[] = sprintf( '"%s" was %s with %d of %d agents', $query, $answer['mode'], count( $got ), count( $expected ) );
			}
		}
		foreach ( $seen as $answer ) {
			if ( 'line' === $answer['mode'] && ! Finder::line_names( $answer['query'] ) ) {
				$problems[] = sprintf( '"%s" was read as a line', $answer['query'] );
			}
		}
		if ( $finder_page ) {
			$html = self::render( array(), array( 'q' => 'farm and ranch' ), $finder_page );
			if ( ! str_contains( $html, '30 agents who write farm and ranch insurance' ) || ! str_contains( $html, 'That’s a line of business' ) || str_contains( $html, 'agent-finder__filter' ) ) {
				$problems[] = 'the finder page does not show a line name\'s agents with its note (or shows the filter note too)';
			}
		}
		$out[] = self::invariant( 'A search for a line\'s label or slug lists exactly the agents who write it, and nothing else is read as a line', array_unique( $problems ) );

		// 9. Site search (/?s=): the Agent matches block shows the finder's answer, at most its limit, with a link to the finder, and nothing when no agent matches; the main results leave agents out.
		$problems = array();
		$html     = self::render_matches( 'minot' );
		if ( 5 !== substr_count( $html, 'class="agent-card ' ) || ! str_contains( $html, '5 agents within 25 miles of Minot, ND' ) || ! str_contains( $html, 'href="' . esc_url( \AgentDirectory\Plugin::finder_url( 'minot' ) ) . '"' ) ) {
			$problems[] = '"minot" does not show its 5 agents and the finder link';
		}
		$html = self::render_matches( 'farm and ranch' );
		if ( 6 !== substr_count( $html, 'class="agent-card ' ) || ! str_contains( $html, 'Showing the first 6.' ) ) {
			$problems[] = '"farm and ranch" does not stop at 6 agents and say so';
		}
		if ( 2 !== substr_count( self::render_matches( 'farm and ranch', array( 'maxAgents' => 2 ) ), 'class="agent-card ' ) ) {
			$problems[] = 'the Show up to setting is not followed';
		}
		$html = self::render_matches( 'kvamme' );
		if ( ! str_contains( $html, 'We couldn’t find a current listing for Dale Kvamme.' ) || str_contains( $html, '>Dale Kvamme<' ) ) {
			$problems[] = '"kvamme" does not give the no-current-listing answer, or lists that agent';
		}
		if ( ! str_contains( self::render_matches( 'jstin' ), 'agent-finder__list--suggestions' ) ) {
			$problems[] = '"jstin" does not offer Justin Berg';
		}
		foreach ( array( 'zzzz', 'quote' ) as $query ) {
			if ( '' !== trim( self::render_matches( $query ) ) ) {
				$problems[] = sprintf( '"%s" shows the block with no agent', $query );
			}
		}
		if ( '' !== trim( self::render_matches( 'minot', array(), false ) ) ) {
			$problems[] = 'the block shows something outside the search results page';
		}
		global $wp_the_query;
		$saved_main   = $wp_the_query;
		$main         = new \WP_Query();
		$wp_the_query = $main; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$main->query( array( 's' => 'quote' ) );
		$wp_the_query = $saved_main; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$types        = array_unique( wp_list_pluck( $main->posts, 'post_type' ) );
		if ( in_array( \AgentDirectory\PostType::NAME, $types, true ) || ! in_array( 'page', $types, true ) ) {
			$problems[] = sprintf( 'the main search for "quote" returned [%s]', implode( ', ', $types ) );
		}
		$out[] = self::invariant( 'Site search shows the finder\'s agents (up to the block\'s limit, linked to the finder) only when it finds one, and the main results leave agents out', $problems );

		// 10. Search rules: a search no rule matches gets the same answer as with no rules at all, and a rule gives the same answer in the REST route, the finder block and site search.
		$problems = array();
		$plain    = $finder->without_rules();
		foreach ( self::all() as $scenario ) {
			if ( 'Search rules' === $scenario['area'] ) {
				continue;
			}
			$args = array( $scenario['query'], $scenario['radius'] ? $scenario['radius'] : Finder::DEFAULT_RADIUS, $scenario['lines'], ! empty( $scenario['also']['list'] ) );
			if ( wp_json_encode( $finder->search( ...$args ) ) !== wp_json_encode( $plain->search( ...$args ) ) ) {
				$problems[] = sprintf( '"%s" changed with rules in place', $scenario['query'] );
			}
		}
		foreach ( array( 'hail damage', 'our rugby agent' ) as $query ) {
			$request = new \WP_REST_Request( 'GET', '/' . Hooks::REST_NAMESPACE . '/search' );
			$request->set_query_params( array( 'q' => $query ) );
			$data = json_decode( (string) wp_json_encode( rest_do_request( $request )->get_data() ), true );
			if ( ! isset( $data['rule'] ) || json_decode( (string) wp_json_encode( $finder->search( $query ) ), true ) !== $data ) {
				$problems[] = sprintf( 'the REST route did not give the rule\'s answer for "%s"', $query );
			}
		}
		if ( $finder_page && ! str_contains( self::render( array(), array( 'q' => 'our rugby agent' ), $finder_page ), 'Search rule: chosen for “our rugby agent”' ) ) {
			$problems[] = 'the finder block does not show why a rule\'s agent is listed';
		}
		if ( ! str_contains( self::render_matches( 'hail damage' ), 'Search rule: hail damage means farm and ranch' ) ) {
			$problems[] = 'site search does not show the rule\'s answer';
		}
		$out[] = self::invariant( 'A search no rule matches is answered exactly as without rules, and a rule gives the same answer in the REST route, the finder block and site search', $problems );

		return $out;
	}

	/**
	 * Renders the Agent matches block as if on the search results page for that search.
	 *
	 * @param string $search    The search words.
	 * @param array  $attrs     Block attributes.
	 * @param bool   $is_search False to render it as if on another page.
	 */
	private static function render_matches( string $search, array $attrs = array(), bool $is_search = true ): string {
		global $wp_query;
		$saved = $wp_query;

		$wp_query            = new \WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$wp_query->is_search = $is_search;
		$wp_query->set( 's', $search );

		$html = render_block(
			array(
				'blockName'    => 'agent-directory/agent-matches',
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);

		$wp_query = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		return $html;
	}

	/**
	 * Renders the finder block as if on that page, with that query string.
	 *
	 * @param array    $attrs  Block attributes.
	 * @param array    $get    Query string.
	 * @param \WP_Post $page   The page the block is on.
	 * @param string   $review A review link's key, as if the page were opened with it.
	 */
	/**
	 * The line of business a rendered finder's form sends with the next
	 * search: the Coverage menu's selected option, or the hidden field when
	 * the menu is off.
	 */
	private static function form_line( string $html ): ?string {
		if ( preg_match( '/<select[^>]*name="line".*?<\/select>/s', $html, $menu ) ) {
			return preg_match( '/<option value="([^"]*)"\s+selected/', $menu[0], $chosen ) ? html_entity_decode( $chosen[1] ) : null;
		}
		return preg_match( '/<input type="hidden" name="line" value="([^"]*)"/', $html, $hidden ) ? html_entity_decode( $hidden[1] ) : null;
	}

	private static function render( array $attrs, array $get, \WP_Post $page, string $review = '' ): string {
		global $wp_query, $post;
		$saved = array( $wp_query, $post, $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Saved and restored, not read.

		$_GET                        = $get; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$wp_query                    = new \WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
		$wp_query->is_singular       = true;
		$wp_query->is_page           = true;
		$wp_query->queried_object    = $page;
		$wp_query->queried_object_id = $page->ID;
		if ( '' !== $review ) {
			$wp_query->set( \AgentDirectory\Review\ShareView::QUERY_VAR, $review );
		}
		$post = $page; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.

		$html = render_block(
			array(
				'blockName'    => 'agent-directory/finder',
				'attrs'        => $attrs,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);

		[ $wp_query, $post, $_GET ] = $saved; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		return $html;
	}

	private static function invariant( string $name, array $problems ): array {
		return array(
			'name'     => $name,
			'pass'     => ! $problems,
			'problems' => array_values( $problems ),
		);
	}

	/**
	 * The scenario tables, as Markdown for a test plan.
	 */
	public static function markdown( array $report ): string {
		$lines = array();
		$area  = '';
		foreach ( $report['scenarios'] as $s ) {
			if ( $s['area'] !== $area ) {
				$area    = $s['area'];
				$lines[] = '';
				$lines[] = '### ' . $area;
				$lines[] = '';
				$lines[] = '| ID | Scenario | Visitor searches | Expected possible matches, in order | Expected "Did you mean" | Notes | Result |';
				$lines[] = '|---|---|---|---|---|---|---|';
			}
			$search = ( '' === $s['query'] ? '(nothing yet, listing on)' : '`' . $s['query'] . '`' ) . ( $s['radius'] ? ' within ' . $s['radius'] . ' miles' : '' ) . ( $s['lines'] ? ', only `' . implode( ',', $s['lines'] ) . '`' : '' );
			$lines[] = sprintf(
				'| %s | %s | %s | %s | %s | %s | %s |',
				$s['id'],
				$s['title'],
				$search,
				$s['matches'] ? implode( '<br>', array_map( static fn( $m, $i ) => ( $i + 1 ) . '. ' . $m, $s['matches'], array_keys( $s['matches'] ) ) ) : '(none: no-results message)',
				implode( '<br>', array_merge( $s['did_you_mean'], array_map( static fn( $row ) => 'Also matching: ' . $row, $s['also']['others'] ?? array() ) ) ),
				str_replace( '|', '/', $s['why'] ),
				$s['pass'] ? 'Pass' : 'FAIL'
			);
		}
		$lines[] = '';
		$lines[] = '### Rules checked on every search';
		$lines[] = '';
		$lines[] = '| Rule | Result |';
		$lines[] = '|---|---|';
		foreach ( $report['invariants'] as $i ) {
			$lines[] = sprintf( '| %s | %s |', $i['name'], $i['pass'] ? 'Pass' : 'FAIL' );
		}
		return trim( implode( "\n", $lines ) );
	}
}
