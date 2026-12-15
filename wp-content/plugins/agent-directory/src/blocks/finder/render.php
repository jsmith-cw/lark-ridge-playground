<?php
/**
 * Agent finder block: server render.
 *
 * Everything visitors see is drawn here, from Search\Finder, for the search
 * in the page URL (?q=, ?radius= when it isn't the default, and ?line= for a
 * line of business filter other than the block's own). So a shared
 * or redirected link such as /find-an-agent/?q=justin shows its results with
 * no JavaScript. view.js then fetches this same markup for each new search
 * and swaps in the results region, keeping the URL in step.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (none).
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\AgentMeta;
use AgentDirectory\MissedSearches\MissedSearches;
use AgentDirectory\Plugin;
use AgentDirectory\Review\ReviewState;
use AgentDirectory\Review\ShareView;
use AgentDirectory\Search\AgentCard;
use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A public, read-only search form.
$agent_finder_default_radius = Finder::radius( $attributes['defaultRadius'] ?? Finder::DEFAULT_RADIUS );
$agent_finder_query          = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? Finder::clean_query( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_query strips tags and trims.
$agent_finder_radius         = isset( $_GET['radius'] ) && is_string( $_GET['radius'] ) ? Finder::radius( wp_unslash( $_GET['radius'] ), $agent_finder_default_radius ) : $agent_finder_default_radius; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Snapped to an offered value.

/*
 * Line of business filter. The block's setting is the page's own filter
 * (a Business page shows business agents). ?line=farm-ranch (or
 * "home,auto") replaces it for a link, and ?line=all clears it. A ?line=
 * the finder doesn't know is ignored. $agent_finder_line_arg is what the
 * URL said, kept in a hidden field so the next search keeps it.
 */
$agent_finder_page_lines = Finder::lines( $attributes['lines'] ?? array() );
$agent_finder_lines      = $agent_finder_page_lines;
$agent_finder_line_arg   = '';
if ( isset( $_GET['line'] ) && is_string( $_GET['line'] ) ) {
	$agent_finder_given = sanitize_text_field( wp_unslash( $_GET['line'] ) );
	if ( 'all' === $agent_finder_given ) {
		$agent_finder_lines    = array();
		$agent_finder_line_arg = 'all';
	} elseif ( Finder::lines( $agent_finder_given ) ) {
		$agent_finder_lines    = Finder::lines( $agent_finder_given );
		$agent_finder_line_arg = implode( ',', $agent_finder_lines );
	}
}
// phpcs:enable

// "List agents before a search": with nothing typed, list every agent this finder shows.
$agent_finder         = Finder::instance()->search( $agent_finder_query, $agent_finder_radius, $agent_finder_lines, ! empty( $attributes['listBeforeSearch'] ) );
// Agents > Missed searches: logged only if it found no agent or had to look farther, and this is a visitor's search.
MissedSearches::record( $agent_finder, 'finder' );
/*
 * The line of business the form carries into the next search, as ?line=:
 * the lines in effect, or "all" (nothing, when the page has no filter of its
 * own) for every agent. A search that is itself a line of business ("farm
 * and ranch") becomes the filter, so a town or name typed next narrows within
 * that line instead of starting over with every agent. The text stays in the
 * box as typed. Links in the results keep $agent_finder_line_arg (the
 * closure above captured it).
 */
$agent_finder_effective = 'line' === $agent_finder['mode'] ? $agent_finder['lines'] : $agent_finder_lines;
$agent_finder_all_line  = $agent_finder_page_lines ? 'all' : '';
$agent_finder_form_line = $agent_finder_effective ? implode( ',', $agent_finder_effective ) : $agent_finder_all_line;

/*
 * The Coverage menu (the block's "Let visitors choose coverage" setting): the
 * same filter, shown and changeable beside Distance. All coverage, the page's
 * own pair of lines when it has more than one (Home and auto), each line,
 * and any other combination in effect (a search for "home and auto").
 */
$agent_finder_show_cov = ! empty( $attributes['showCoverage'] );
$agent_finder_cov      = array( $agent_finder_all_line => __( 'All coverage', 'agent-directory' ) );
if ( count( $agent_finder_page_lines ) > 1 ) {
	$agent_finder_cov[ implode( ',', $agent_finder_page_lines ) ] = ucfirst( Finder::lines_label( $agent_finder_page_lines ) );
}
if ( count( $agent_finder_effective ) > 1 ) {
	$agent_finder_cov[ $agent_finder_form_line ] = ucfirst( Finder::lines_label( $agent_finder_effective ) );
}
$agent_finder_cov      += AgentMeta::LINES;
$agent_finder_cov_label = $agent_finder_cov[ $agent_finder_form_line ] ?? '';
/*
 * Searches stay on the page the finder is on, at the address that page
 * needs: ?page_id= for a draft or pending page, the review link for a review
 * copy. Without it, a search on a pending page would go to /?q=..., the
 * home page, and the router would swap in that page's stylesheets.
 */
$agent_finder_review = is_singular() ? (string) get_query_var( ShareView::QUERY_VAR ) : '';
if ( '' !== $agent_finder_review ) {
	$agent_finder_action = ReviewState::url( $agent_finder_review );
} else {
	$agent_finder_action = is_singular() ? (string) get_permalink() : Plugin::finder_url();
}
// The address's own arguments (page_id, review_key), sent as hidden fields
// because a GET form replaces its action's query string.
$agent_finder_keep = array();
wp_parse_str( (string) wp_parse_url( $agent_finder_action, PHP_URL_QUERY ), $agent_finder_keep );
$agent_finder_keep = array_filter(
	array_diff_key( $agent_finder_keep, array_flip( array( 'q', 'radius', 'line' ) ) ),
	'is_string'
);
$agent_finder_id      = wp_unique_id( 'agent-finder-' );
$agent_finder_show_rd = ! empty( $attributes['showRadius'] );

/**
 * A finder URL for another search, keeping the default radius out of the URL.
 */
$agent_finder_url = static function ( string $query, ?int $radius = null, ?string $line = null ) use ( $agent_finder_action, $agent_finder_default_radius, $agent_finder_line_arg ): string {
	$args = '' === $query ? array() : array( 'q' => $query );
	if ( '' !== $query && null !== $radius && $radius !== $agent_finder_default_radius ) {
		$args['radius'] = $radius;
	}
	$line ??= $agent_finder_line_arg;
	if ( '' !== $line ) {
		$args['line'] = $line;
	}
	return add_query_arg( array_map( 'rawurlencode', $args ), $agent_finder_action );
};

/*
 * The filter note: which agents the finder shows, and a link to show
 * everyone (the same search, with ?line=all when the block has a filter of
 * its own, or without ?line= when only the link set one). Not shown before
 * a search unless the finder lists its agents, so it never sits over nothing.
 * Not shown for a search that names a line either ("farm and ranch"): the
 * heading already says which agents these are, and the link would only
 * repeat the same search.
 */
$agent_finder_filter = '';
if ( $agent_finder['lines'] && 'empty' !== $agent_finder['status'] && 'line' !== $agent_finder['mode'] ) {
	/* translators: %s: lines of business, such as "farm and ranch". */
	$agent_finder_filter = sprintf( __( 'Showing agents who write %s insurance.', 'agent-directory' ), $agent_finder['lines_label'] );
}
$agent_finder_clear_url = $agent_finder_url( $agent_finder_query, $agent_finder_radius, $agent_finder_page_lines ? 'all' : '' );

/**
 * Agents a filtered name search matched who don't write the line, after the matches.
 */
$agent_finder_others = static function () use ( $agent_finder, $agent_finder_id ): string {
	if ( ! $agent_finder['others'] ) {
		return '';
	}
	ob_start();
	?>
	<section class="agent-finder__also" aria-labelledby="<?php echo esc_attr( $agent_finder_id ); ?>-others">
		<h3 class="agent-finder__subhead" id="<?php echo esc_attr( $agent_finder_id ); ?>-others">
			<?php
			/* translators: %s: search. */
			echo esc_html( sprintf( __( 'Also matching “%s”', 'agent-directory' ), $agent_finder['query'] ) );
			?>
		</h3>
		<p class="agent-finder__note">
			<?php
			/* translators: %s: lines of business, such as "farm and ranch". */
			echo esc_html( sprintf( __( 'These agents don’t write %s insurance.', 'agent-directory' ), $agent_finder['lines_label'] ) );
			?>
		</p>
		<ul class="agent-finder__list" role="list">
			<?php
			foreach ( $agent_finder['others'] as $agent_finder_item ) {
				echo AgentCard::render( $agent_finder_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template.
			}
			?>
		</ul>
	</section>
	<?php
	return (string) ob_get_clean();
};

// What screen readers hear after an in-place search: the heading, plus any suggestions that follow.
$agent_finder_announce = $agent_finder['summary'];
if ( '' !== $agent_finder_announce && ! preg_match( '/[.!?]$/u', $agent_finder_announce ) ) {
	$agent_finder_announce .= '.';
}
if ( 'results' === $agent_finder['status'] && $agent_finder['message'] ) {
	$agent_finder_announce .= ' ' . $agent_finder['message'];
}
if ( $agent_finder['suggestions'] ) {
	$agent_finder_announce .= ' ' . sprintf(
		/* translators: %d: number of suggested agents. */
		_n( '%d suggestion follows.', '%d suggestions follow.', count( $agent_finder['suggestions'] ), 'agent-directory' ),
		count( $agent_finder['suggestions'] )
	);
}
if ( $agent_finder['others'] ) {
	$agent_finder_announce .= ' ' . sprintf(
		/* translators: 1: number of agents, 2: lines of business. */
		_n( '%1$d more who doesn’t write %2$s insurance follows.', '%1$d more who don’t write %2$s insurance follow.', count( $agent_finder['others'] ), 'agent-directory' ),
		count( $agent_finder['others'] ),
		$agent_finder['lines_label']
	);
}
if ( $agent_finder['alternatives'] ) {
	$agent_finder_announce .= ' ' . implode( '. ', array_column( $agent_finder['alternatives'], 'label' ) ) . '.';
}

$agent_finder_wrapper = get_block_wrapper_attributes( array( 'class' => 'agent-finder' ) );
?>
<div <?php echo $agent_finder_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-escaped wrapper attributes. ?>>
	<div
		class="agent-finder__search"
		data-wp-interactive="agent-directory/finder"
		<?php
		echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
			array(
				'live'          => ! empty( $attributes['searchAsYouType'] ),
				'defaultRadius' => $agent_finder_default_radius,
			)
		);
		?>
		data-wp-on-window--popstate="callbacks.syncFromUrl"
	>
		<?php if ( '' !== trim( (string) ( $attributes['prompt'] ?? '' ) ) ) : ?>
			<p class="agent-finder__prompt" id="<?php echo esc_attr( $agent_finder_id ); ?>-prompt"><?php echo wp_kses( $attributes['prompt'], array() ); ?></p>
		<?php endif; ?>
		<form
			class="agent-finder__form"
			role="search"
			method="get"
			action="<?php echo esc_url( $agent_finder_action ); ?>"
			aria-label="<?php esc_attr_e( 'Find an agent', 'agent-directory' ); ?>"
			data-wp-on--submit="actions.submit"
		>
			<?php foreach ( $agent_finder_keep as $agent_finder_name => $agent_finder_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $agent_finder_name ); ?>" value="<?php echo esc_attr( $agent_finder_value ); ?>" />
			<?php endforeach; ?>
			<div class="agent-finder__field agent-finder__field--query">
				<label class="agent-finder__label" for="<?php echo esc_attr( $agent_finder_id ); ?>-q"><?php echo esc_html( $attributes['label'] ?? '' ); ?></label>
				<input
					class="agent-finder__input"
					id="<?php echo esc_attr( $agent_finder_id ); ?>-q"
					type="search"
					name="q"
					value="<?php echo esc_attr( $agent_finder_query ); ?>"
					maxlength="<?php echo (int) Finder::MAX_LENGTH; ?>"
					autocomplete="off"
					autocapitalize="words"
					spellcheck="false"
					enterkeyhint="search"
					<?php if ( '' !== trim( (string) ( $attributes['prompt'] ?? '' ) ) ) : ?>
						aria-describedby="<?php echo esc_attr( $agent_finder_id ); ?>-prompt"
					<?php endif; ?>
					data-wp-on--input="actions.type"
				/>
				<?php if ( ! $agent_finder_show_cov ) : ?>
					<input type="hidden" name="line" value="<?php echo esc_attr( $agent_finder_form_line ); ?>" />
				<?php endif; ?>
			</div>
			<?php if ( $agent_finder_show_rd ) : ?>
				<div class="agent-finder__field agent-finder__field--radius">
					<label class="agent-finder__label" for="<?php echo esc_attr( $agent_finder_id ); ?>-radius"><?php esc_html_e( 'Distance', 'agent-directory' ); ?></label>
					<select class="agent-finder__input" id="<?php echo esc_attr( $agent_finder_id ); ?>-radius" name="radius" data-wp-on--change="actions.changeRadius">
						<?php foreach ( Finder::RADIUS_OPTIONS as $agent_finder_option ) : ?>
							<option value="<?php echo (int) $agent_finder_option; ?>" <?php selected( $agent_finder_option, $agent_finder_radius ); ?>>
								<?php
								/* translators: %d: miles. */
								echo esc_html( sprintf( __( 'Within %d miles', 'agent-directory' ), $agent_finder_option ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<?php if ( $agent_finder_show_cov ) : ?>
				<div class="agent-finder__field agent-finder__field--coverage">
					<label class="agent-finder__label" for="<?php echo esc_attr( $agent_finder_id ); ?>-line"><?php esc_html_e( 'Coverage', 'agent-directory' ); ?></label>
					<select class="agent-finder__input" id="<?php echo esc_attr( $agent_finder_id ); ?>-line" name="line" data-wp-on--change="actions.changeLine">
						<?php foreach ( $agent_finder_cov as $agent_finder_cov_value => $agent_finder_cov_text ) : ?>
							<option value="<?php echo esc_attr( (string) $agent_finder_cov_value ); ?>" <?php selected( (string) $agent_finder_cov_value, $agent_finder_form_line ); ?>><?php echo esc_html( $agent_finder_cov_text ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<button class="agent-finder__button wp-element-button" type="submit"><?php echo esc_html( $attributes['buttonText'] ?? __( 'Search', 'agent-directory' ) ); ?></button>
		</form>
		<p class="agent-finder__sr-only" role="status" aria-live="polite" aria-atomic="true" data-wp-text="state.announcement"></p>
	</div>

	<div
		class="agent-finder__results"
		data-wp-interactive="agent-directory/finder"
		data-wp-router-region="agent-directory/finder"
		data-wp-bind--aria-busy="state.busy"
		data-status="<?php echo esc_attr( $agent_finder['status'] ); ?>"
		data-mode="<?php echo esc_attr( $agent_finder['mode'] ); ?>"
		data-line="<?php echo esc_attr( $agent_finder_form_line ); ?>"
		data-line-label="<?php echo esc_attr( $agent_finder_cov_label ); ?>"
		data-announce="<?php echo esc_attr( $agent_finder_announce ); ?>"
	>
		<?php if ( '' !== $agent_finder_filter ) : ?>
			<p class="agent-finder__filter">
				<?php echo esc_html( $agent_finder_filter ); ?>
				<a href="<?php echo esc_url( $agent_finder_clear_url ); ?>" data-wp-on--click="actions.follow"><?php esc_html_e( 'Show all agents', 'agent-directory' ); ?></a>
			</p>
		<?php endif; ?>
		<?php if ( 'results' === $agent_finder['status'] ) : ?>
			<h2 class="agent-finder__summary" tabindex="-1" data-finder-summary><?php echo esc_html( $agent_finder['summary'] ); ?></h2>
			<?php if ( 'departed' === $agent_finder['mode'] || $agent_finder['widened'] || $agent_finder['beyond'] ) : ?>
				<p class="agent-finder__notice"><?php echo esc_html( $agent_finder['message'] ); ?></p>
			<?php endif; ?>
			<?php if ( 'line' === $agent_finder['mode'] ) : ?>
				<p class="agent-finder__note"><?php echo esc_html( $agent_finder['message'] ); ?></p>
			<?php elseif ( 'rule' === $agent_finder['mode'] ) : ?>
				<?php // One agent a search rule chose: the card says why, so no note. ?>
			<?php elseif ( 'list' === $agent_finder['mode'] ) : ?>
				<p class="agent-finder__note"><?php esc_html_e( 'By last name. Search a name, or a town or ZIP code to see who’s nearest.', 'agent-directory' ); ?></p>
			<?php elseif ( 'name' === $agent_finder['mode'] ) : ?>
				<p class="agent-finder__note">
					<?php
					echo esc_html(
						$agent_finder['place']
							/* translators: %s: town. */
							? sprintf( __( 'Every agent whose name could match, closest to %s first. Pick the one you mean.', 'agent-directory' ), $agent_finder['place']['label'] )
							: __( 'Every agent whose name could match, best match first. Pick the one you mean.', 'agent-directory' )
					);
					?>
				</p>
			<?php elseif ( 'departed' === $agent_finder['mode'] && '' !== $agent_finder['results'][0]['note'] ) : ?>
				<p class="agent-finder__note">
					<?php
					/* translators: %s: agent name. */
					echo esc_html( sprintf( __( 'Agents who write the same lines as %s come first. Each group is nearest first, measured in a straight line to each agent’s closest office.', 'agent-directory' ), $agent_finder['departed']['name'] ) );
					?>
				</p>
			<?php else : ?>
				<p class="agent-finder__note"><?php esc_html_e( 'Nearest first, measured in a straight line to each agent’s closest office.', 'agent-directory' ); ?></p>
			<?php endif; ?>
			<ol class="agent-finder__list" role="list">
				<?php
				foreach ( $agent_finder['results'] as $agent_finder_item ) {
					echo AgentCard::render( $agent_finder_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template.
				}
				?>
			</ol>
			<?php echo $agent_finder_others(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template. ?>
			<?php if ( $agent_finder['suggestions'] ) : ?>
				<section class="agent-finder__also" aria-labelledby="<?php echo esc_attr( $agent_finder_id ); ?>-also">
					<h3 class="agent-finder__subhead" id="<?php echo esc_attr( $agent_finder_id ); ?>-also"><?php esc_html_e( 'Did you mean', 'agent-directory' ); ?></h3>
					<p class="agent-finder__note"><?php esc_html_e( 'Close to what you typed, but not a match. Check the spelling or middle name before you choose.', 'agent-directory' ); ?></p>
					<ul class="agent-finder__list agent-finder__list--suggestions" role="list">
						<?php
						foreach ( $agent_finder['suggestions'] as $agent_finder_item ) {
							echo AgentCard::render( $agent_finder_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template.
						}
						?>
					</ul>
				</section>
			<?php endif; ?>
		<?php elseif ( 'empty' !== $agent_finder['status'] ) : ?>
			<div class="agent-finder__none">
				<h2 class="agent-finder__summary" tabindex="-1" data-finder-summary><?php echo esc_html( $agent_finder['summary'] ); ?></h2>
				<?php if ( $agent_finder['message'] ) : ?>
					<p class="agent-finder__note"><?php echo esc_html( $agent_finder['message'] ); ?></p>
				<?php endif; ?>
				<?php if ( $agent_finder['alternatives'] ) : ?>
					<ul class="agent-finder__actions" role="list">
						<?php foreach ( $agent_finder['alternatives'] as $agent_finder_alternative ) : ?>
							<li>
								<a class="wp-element-button" href="<?php echo esc_url( $agent_finder_url( $agent_finder_alternative['query'], $agent_finder_radius ) ); ?>" data-wp-on--click="actions.follow"><?php echo esc_html( $agent_finder_alternative['label'] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php echo $agent_finder_others(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the template. ?>
				<?php if ( $agent_finder['suggestions'] ) : ?>
					<ul class="agent-finder__list agent-finder__list--suggestions" role="list">
						<?php
						foreach ( $agent_finder['suggestions'] as $agent_finder_item ) {
							echo AgentCard::render( $agent_finder_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template.
						}
						?>
					</ul>
				<?php endif; ?>
				<?php if ( '' !== trim( (string) ( $attributes['noResultsHelp'] ?? '' ) ) ) : ?>
					<p class="agent-finder__help"><?php echo esc_html( $attributes['noResultsHelp'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
