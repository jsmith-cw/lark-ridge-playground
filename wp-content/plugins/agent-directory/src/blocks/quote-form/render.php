<?php
/**
 * Quote request form, front end.
 *
 * Three steps driven by the Interactivity API (view.js). The agent in
 * ?agent_id= is looked up here so the form can say who the request goes to;
 * UTM tags, the referring page and the landing page are filled in by the
 * browser (view.js), so the page itself can be cached.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\AgentMeta;
use AgentDirectory\Leads\Agents;
use AgentDirectory\Leads\Leads;
use AgentDirectory\Leads\QuoteEndpoint;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only link parameters that only preselect the form.
$agent_directory_requested = isset( $_GET['agent_id'] ) ? Agents::clean_id( sanitize_text_field( wp_unslash( $_GET['agent_id'] ) ) ) : '';
$agent_directory_preselect = isset( $_GET['line'] ) ? sanitize_key( wp_unslash( $_GET['line'] ) ) : '';
// phpcs:enable

$agent_directory_lines = array_values( array_intersect( (array) ( $attributes['lines'] ?? array() ), array_keys( AgentMeta::LINES ) ) );
if ( ! $agent_directory_lines ) {
	$agent_directory_lines = array_keys( AgentMeta::LINES );
}
if ( 1 === count( $agent_directory_lines ) ) {
	$agent_directory_preselect = $agent_directory_lines[0];
}

$agent_directory_post  = '' !== $agent_directory_requested ? Agents::find( $agent_directory_requested ) : null;
$agent_directory_agent = $agent_directory_post ? Agents::summary( $agent_directory_post ) : null;
$agent_directory_uid   = wp_unique_id( 'agent-directory-quote-' );
$agent_directory_id    = static fn( string $suffix ): string => $agent_directory_uid . '-' . $suffix;

$agent_directory_context = array(
	'step'        => 'coverage',
	'show'        => array(
		'coverage' => true,
		'contact'  => false,
		'review'   => false,
		'done'     => false,
	),
	'current'     => array(
		'coverage' => 'step',
		'contact'  => null,
		'review'   => null,
	),
	'moved'       => false,
	'busy'        => false,
	'error'       => '',
	'endpoint'    => QuoteEndpoint::url(),
	'showPayload' => ! empty( $attributes['showPayload'] ),
	'agentId'     => $agent_directory_agent['source_id'] ?? '',
	'hasAgent'    => (bool) $agent_directory_agent,
	'agentName'   => $agent_directory_agent['name'] ?? '',
	'lineLabels'  => AgentMeta::LINES,
	'attribution' => array_fill_keys( array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'referring_page', 'landing_page', 'quote_page' ), '' ),
	'review'      => array_fill_keys( array( 'coverage', 'zip', 'name', 'contact', 'agent', 'campaign' ), '' ),
	'result'      => array(
		'heading'      => '',
		'agentName'    => '',
		'agentTown'    => '',
		'agentPhone'   => '',
		'agentPhoneTo' => '',
		'agentProfile' => '',
		'hasAgent'     => false,
		'summary'      => '',
		'steps'        => array(),
		'pool'         => array(),
		'hasPool'      => false,
		'credit'       => array(),
		'reference'    => '',
		'destination'  => '',
		'note'         => '',
	),
	'payloadJson' => '',
	'messages'    => array(
		'chooseLine'  => __( 'Choose at least one kind of coverage.', 'agent-directory' ),
		'failed'      => __( 'We could not send your request. Please try again, or call us.', 'agent-directory' ),
		'matched'     => __( 'We will match you with a nearby agent.', 'agent-directory' ),
		'none'        => __( 'None', 'agent-directory' ),
		/* translators: %s: visitor's first name. */
		'thanks'      => __( 'Thanks, %s. Your request is on its way.', 'agent-directory' ),
		'creditAgent' => __( 'Agent ID from the link', 'agent-directory' ),
		'creditUtm'   => __( 'Campaign (UTM tags)', 'agent-directory' ),
		'creditRef'   => __( 'Referring page', 'agent-directory' ),
		'creditLand'  => __( 'Landing page', 'agent-directory' ),
		'creditQuote' => __( 'Quote page', 'agent-directory' ),
		'byEmail'     => __( 'Email', 'agent-directory' ),
		'byPhone'     => __( 'Phone call', 'agent-directory' ),
		'byText'      => __( 'Text message', 'agent-directory' ),
	),
);

$agent_directory_steps = array(
	'coverage' => __( 'Coverage', 'agent-directory' ),
	'contact'  => __( 'Your details', 'agent-directory' ),
	'review'   => __( 'Review and send', 'agent-directory' ),
);
?>
<div
	<?php echo get_block_wrapper_attributes( array( 'data-wp-interactive' => 'agent-directory/quote-form' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>
	<?php echo wp_interactivity_data_wp_context( $agent_directory_context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the context attribute. ?>
	data-wp-init="callbacks.init"
	data-wp-watch="callbacks.focusStep"
>
	<form class="wp-block-agent-directory-quote-form__form" novalidate data-wp-on--submit="actions.submit" data-wp-bind--hidden="context.show.done" aria-labelledby="<?php echo esc_attr( $agent_directory_id( 'title' ) ); ?>">
		<p class="agent-directory-visually-hidden" id="<?php echo esc_attr( $agent_directory_id( 'title' ) ); ?>"><?php esc_html_e( 'Quote request', 'agent-directory' ); ?></p>

		<ol class="wp-block-agent-directory-quote-form__progress">
			<?php $agent_directory_n = 0; ?>
			<?php foreach ( $agent_directory_steps as $agent_directory_key => $agent_directory_label ) : ?>
				<li data-wp-bind--aria-current="context.current.<?php echo esc_attr( $agent_directory_key ); ?>" data-wp-class--is-current="context.show.<?php echo esc_attr( $agent_directory_key ); ?>">
					<span class="agent-directory-visually-hidden">
						<?php
						/* translators: 1: step number, 2: number of steps. */
						echo esc_html( sprintf( __( 'Step %1$d of %2$d:', 'agent-directory' ), ++$agent_directory_n, count( $agent_directory_steps ) ) );
						?>
					</span>
					<?php echo esc_html( $agent_directory_label ); ?>
				</li>
			<?php endforeach; ?>
		</ol>

		<?php // Step 1: coverage and ZIP. ?>
		<fieldset class="wp-block-agent-directory-quote-form__step" data-step="coverage" data-wp-bind--hidden="!context.show.coverage">
			<legend><h2 class="wp-block-agent-directory-quote-form__step-heading" tabindex="-1"><?php esc_html_e( 'What would you like to cover?', 'agent-directory' ); ?></h2></legend>

			<?php if ( $agent_directory_agent ) : ?>
				<div class="wp-block-agent-directory-quote-form__agent" aria-live="polite">
					<p data-wp-bind--hidden="!context.hasAgent">
						<?php
						echo wp_kses(
							sprintf(
								$agent_directory_agent['town_count'] > 1
									/* translators: 1: agent name, 2: their office towns, such as "Rugby, Towner and Bottineau". */
									? __( 'Your request goes to <strong>%1$s</strong>, with offices in %2$s.', 'agent-directory' )
									/* translators: 1: agent name, 2: town. */
									: __( 'Your request goes to <strong>%1$s</strong> in %2$s.', 'agent-directory' ),
								esc_html( $agent_directory_agent['name'] ),
								esc_html( $agent_directory_agent['towns'] )
							),
							array( 'strong' => array() )
						);
						?>
					</p>
					<button type="button" class="wp-block-agent-directory-quote-form__link" data-wp-bind--hidden="!context.hasAgent" data-wp-on--click="actions.clearAgent"><?php esc_html_e( 'Match me with an agent instead', 'agent-directory' ); ?></button>
					<p hidden data-wp-bind--hidden="context.hasAgent"><?php esc_html_e( 'We will match you with a nearby agent who writes the coverage you choose.', 'agent-directory' ); ?></p>
				</div>
			<?php elseif ( '' !== $agent_directory_requested ) : ?>
				<p class="wp-block-agent-directory-quote-form__hint"><?php esc_html_e( 'The agent in your link isn\'t taking requests online right now, so we\'ll match you with a nearby agent.', 'agent-directory' ); ?></p>
			<?php endif; ?>

			<fieldset class="wp-block-agent-directory-quote-form__choices" data-wp-on--change="actions.clearLinesError">
				<legend><?php esc_html_e( 'Coverage (choose one or more)', 'agent-directory' ); ?></legend>
				<?php foreach ( $agent_directory_lines as $agent_directory_line ) : ?>
					<label class="wp-block-agent-directory-quote-form__choice">
						<input type="checkbox" name="lines" value="<?php echo esc_attr( $agent_directory_line ); ?>" <?php checked( $agent_directory_preselect, $agent_directory_line ); ?> />
						<span><?php echo esc_html( AgentMeta::LINES[ $agent_directory_line ] ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<div class="wp-block-agent-directory-quote-form__field">
				<label for="<?php echo esc_attr( $agent_directory_id( 'zip' ) ); ?>"><?php esc_html_e( 'ZIP code', 'agent-directory' ); ?></label>
				<p class="wp-block-agent-directory-quote-form__hint" id="<?php echo esc_attr( $agent_directory_id( 'zip-hint' ) ); ?>"><?php esc_html_e( 'Where the people or property you want to cover are. We use it to find an agent near you.', 'agent-directory' ); ?></p>
				<input id="<?php echo esc_attr( $agent_directory_id( 'zip' ) ); ?>" name="zip" type="text" inputmode="numeric" autocomplete="postal-code" pattern="[0-9]{5}" maxlength="5" required aria-describedby="<?php echo esc_attr( $agent_directory_id( 'zip-hint' ) ); ?>" class="is-short" />
			</div>

			<div class="wp-block-agent-directory-quote-form__nav">
				<button type="button" class="wp-element-button" data-wp-on--click="actions.next"><?php esc_html_e( 'Continue', 'agent-directory' ); ?></button>
			</div>
		</fieldset>

		<?php // Step 2: contact details. ?>
		<fieldset class="wp-block-agent-directory-quote-form__step" data-step="contact" hidden data-wp-bind--hidden="!context.show.contact">
			<legend><h2 class="wp-block-agent-directory-quote-form__step-heading" tabindex="-1"><?php esc_html_e( 'How can we reach you?', 'agent-directory' ); ?></h2></legend>

			<div class="wp-block-agent-directory-quote-form__row">
				<div class="wp-block-agent-directory-quote-form__field">
					<label for="<?php echo esc_attr( $agent_directory_id( 'first' ) ); ?>"><?php esc_html_e( 'First name', 'agent-directory' ); ?></label>
					<input id="<?php echo esc_attr( $agent_directory_id( 'first' ) ); ?>" name="first_name" type="text" autocomplete="given-name" maxlength="60" required />
				</div>
				<div class="wp-block-agent-directory-quote-form__field">
					<label for="<?php echo esc_attr( $agent_directory_id( 'last' ) ); ?>"><?php esc_html_e( 'Last name', 'agent-directory' ); ?></label>
					<input id="<?php echo esc_attr( $agent_directory_id( 'last' ) ); ?>" name="last_name" type="text" autocomplete="family-name" maxlength="60" required />
				</div>
			</div>
			<div class="wp-block-agent-directory-quote-form__field">
				<label for="<?php echo esc_attr( $agent_directory_id( 'email' ) ); ?>"><?php esc_html_e( 'Email', 'agent-directory' ); ?></label>
				<input id="<?php echo esc_attr( $agent_directory_id( 'email' ) ); ?>" name="email" type="email" autocomplete="email" maxlength="200" required />
			</div>
			<div class="wp-block-agent-directory-quote-form__field">
				<label for="<?php echo esc_attr( $agent_directory_id( 'phone' ) ); ?>"><?php esc_html_e( 'Phone (optional)', 'agent-directory' ); ?></label>
				<input id="<?php echo esc_attr( $agent_directory_id( 'phone' ) ); ?>" name="phone" type="tel" autocomplete="tel" maxlength="30" class="is-short" />
			</div>
			<fieldset class="wp-block-agent-directory-quote-form__choices is-inline">
				<legend><?php esc_html_e( 'Best way to reach you', 'agent-directory' ); ?></legend>
				<?php
				foreach ( array(
					'email' => __( 'Email', 'agent-directory' ),
					'phone' => __( 'Phone call', 'agent-directory' ),
					'text'  => __( 'Text message', 'agent-directory' ),
				) as $agent_directory_value => $agent_directory_label ) :
					?>
					<label class="wp-block-agent-directory-quote-form__choice">
						<input type="radio" name="preferred_contact" value="<?php echo esc_attr( $agent_directory_value ); ?>" <?php checked( 'email', $agent_directory_value ); ?> />
						<span><?php echo esc_html( $agent_directory_label ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>
			<div class="wp-block-agent-directory-quote-form__field">
				<label for="<?php echo esc_attr( $agent_directory_id( 'message' ) ); ?>"><?php esc_html_e( 'Anything we should know? (optional)', 'agent-directory' ); ?></label>
				<textarea id="<?php echo esc_attr( $agent_directory_id( 'message' ) ); ?>" name="message" rows="3" maxlength="1000"></textarea>
			</div>

			<div class="wp-block-agent-directory-quote-form__nav">
				<button type="button" class="wp-element-button is-secondary" data-wp-on--click="actions.back"><?php esc_html_e( 'Back', 'agent-directory' ); ?></button>
				<button type="button" class="wp-element-button" data-wp-on--click="actions.next"><?php esc_html_e( 'Continue', 'agent-directory' ); ?></button>
			</div>
		</fieldset>

		<?php // Step 3: review, consent and send. ?>
		<fieldset class="wp-block-agent-directory-quote-form__step" data-step="review" hidden data-wp-bind--hidden="!context.show.review">
			<legend><h2 class="wp-block-agent-directory-quote-form__step-heading" tabindex="-1"><?php esc_html_e( 'Check and send', 'agent-directory' ); ?></h2></legend>

			<dl class="wp-block-agent-directory-quote-form__summary">
				<div><dt><?php esc_html_e( 'Coverage', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.coverage"></dd></div>
				<div><dt><?php esc_html_e( 'ZIP code', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.zip"></dd></div>
				<div><dt><?php esc_html_e( 'Name', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.name"></dd></div>
				<div><dt><?php esc_html_e( 'Contact', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.contact"></dd></div>
				<div><dt><?php esc_html_e( 'Your agent', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.agent"></dd></div>
				<div data-wp-bind--hidden="!context.review.campaign"><dt><?php esc_html_e( 'Campaign', 'agent-directory' ); ?></dt><dd data-wp-text="context.review.campaign"></dd></div>
			</dl>
			<p class="wp-block-agent-directory-quote-form__hint">
				<?php esc_html_e( 'Along with your request we send the page you came from and any campaign tags in your link, so the right agent and campaign get credit. Your request is not saved on this website.', 'agent-directory' ); ?>
			</p>

			<label class="wp-block-agent-directory-quote-form__choice is-consent">
				<input type="checkbox" name="consent" value="yes" required />
				<span><?php echo esc_html( Leads::consent_text() ); ?></span>
			</label>

			<?php // Hidden fields: who and what gets credit. Filled in by view.js; the agent comes from the link. ?>
			<input type="hidden" name="agent" value="<?php echo esc_attr( $agent_directory_agent['source_id'] ?? '' ); ?>" data-wp-bind--value="context.agentId" />
			<?php foreach ( array_keys( $agent_directory_context['attribution'] ) as $agent_directory_field ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $agent_directory_field ); ?>" data-wp-bind--value="context.attribution.<?php echo esc_attr( $agent_directory_field ); ?>" />
			<?php endforeach; ?>
			<div class="wp-block-agent-directory-quote-form__trap" aria-hidden="true">
				<label><?php esc_html_e( 'Leave this empty', 'agent-directory' ); ?> <input type="text" name="company_website" tabindex="-1" autocomplete="off" /></label>
			</div>

			<p class="wp-block-agent-directory-quote-form__error" role="alert" data-wp-text="context.error"></p>

			<div class="wp-block-agent-directory-quote-form__nav">
				<button type="button" class="wp-element-button is-secondary" data-wp-on--click="actions.back"><?php esc_html_e( 'Back', 'agent-directory' ); ?></button>
				<button type="submit" class="wp-element-button" data-wp-bind--aria-disabled="context.busy"><?php esc_html_e( 'Send my request', 'agent-directory' ); ?></button>
			</div>
		</fieldset>
	</form>

	<?php // Confirmation. ?>
	<section class="wp-block-agent-directory-quote-form__done" hidden data-wp-bind--hidden="!context.show.done" aria-labelledby="<?php echo esc_attr( $agent_directory_id( 'done' ) ); ?>">
		<h2 class="wp-block-agent-directory-quote-form__step-heading" id="<?php echo esc_attr( $agent_directory_id( 'done' ) ); ?>" tabindex="-1" data-wp-text="context.result.heading"></h2>

		<div class="wp-block-agent-directory-quote-form__agent" data-wp-bind--hidden="!context.result.hasAgent">
			<p><?php esc_html_e( 'Your agent will be in touch, usually within one business day:', 'agent-directory' ); ?></p>
			<p class="wp-block-agent-directory-quote-form__agent-name">
				<a data-wp-bind--href="context.result.agentProfile" data-wp-text="context.result.agentName"></a>
				<span data-wp-text="context.result.agentTown"></span>
			</p>
			<p><a data-wp-bind--href="context.result.agentPhoneTo" data-wp-text="context.result.agentPhone"></a></p>
		</div>

		<div class="wp-block-agent-directory-quote-form__demo" data-wp-bind--hidden="!context.showPayload">
			<h3><?php esc_html_e( 'Behind the scenes', 'agent-directory' ); ?></h3>
			<p class="wp-block-agent-directory-quote-form__hint"><?php esc_html_e( 'Shown for this demo only. Visitors on a live site would not see this part.', 'agent-directory' ); ?></p>

			<h4><?php esc_html_e( 'How the agent was chosen', 'agent-directory' ); ?></h4>
			<p><strong data-wp-text="context.result.summary"></strong></p>
			<ol>
				<template data-wp-each--line="context.result.steps"><li data-wp-text="context.line"></li></template>
			</ol>
			<div class="wp-block-agent-directory-quote-form__table" data-wp-bind--hidden="!context.result.hasPool">
				<table>
					<caption><?php esc_html_e( 'Agents sharing this rotation', 'agent-directory' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Agent', 'agent-directory' ); ?></th><th scope="col"><?php esc_html_e( 'Office', 'agent-directory' ); ?></th><th scope="col"><?php esc_html_e( 'Distance', 'agent-directory' ); ?></th><th scope="col"><?php esc_html_e( 'Turn', 'agent-directory' ); ?></th></tr></thead>
					<tbody>
						<template data-wp-each--row="context.result.pool" data-wp-each-key="context.row.source_id">
							<tr data-wp-class--is-pick="context.row.is_pick"><td data-wp-text="context.row.name"></td><td data-wp-text="context.row.town"></td><td data-wp-text="context.row.distance"></td><td data-wp-text="context.row.queue"></td></tr>
						</template>
					</tbody>
				</table>
			</div>

			<h4><?php esc_html_e( 'Who gets credit', 'agent-directory' ); ?></h4>
			<dl class="wp-block-agent-directory-quote-form__summary">
				<template data-wp-each--item="context.result.credit"><div><dt data-wp-text="context.item.label"></dt><dd data-wp-text="context.item.value"></dd></div></template>
			</dl>

			<h4><?php esc_html_e( 'Where it went', 'agent-directory' ); ?></h4>
			<p>
				<span data-wp-text="context.result.note"></span>
				<?php esc_html_e( 'Saved in WordPress: nothing.', 'agent-directory' ); ?>
			</p>
			<details open>
				<summary><?php esc_html_e( 'The lead, exactly as sent', 'agent-directory' ); ?></summary>
				<pre tabindex="0"><code data-wp-text="context.payloadJson"></code></pre>
			</details>
		</div>
	</section>
</div>
