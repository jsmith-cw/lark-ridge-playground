<?php
/**
 * Office map, front end.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\Enrichment\Offices;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

$agent_directory_post_id = (int) ( $block->context['postId'] ?? 0 );
if ( ! $agent_directory_post_id || PostType::NAME !== get_post_type( $agent_directory_post_id ) ) {
	return;
}
$agent_directory_offices = Offices::for_agent( $agent_directory_post_id, 'primary' === ( $attributes['offices'] ?? 'all' ) );
if ( ! $agent_directory_offices ) {
	return;
}

$agent_directory_name    = AgentData::values( $agent_directory_post_id )['agent_display_name'];
$agent_directory_many    = count( $agent_directory_offices ) > 1;
$agent_directory_heading = trim( (string) ( $attributes['heading'] ?? '' ) );
if ( '' === $agent_directory_heading ) {
	$agent_directory_heading = $agent_directory_many ? __( 'Visit our offices', 'agent-directory' ) : __( 'Visit the office', 'agent-directory' );
}
$agent_directory_towns = wp_sprintf_l( '%l', array_map( static fn( $office ) => $office['city'], $agent_directory_offices ) );
$agent_directory_uid   = wp_unique_id( 'agent-directory-office-map-' );
$agent_directory_pins  = array_values( array_filter( $agent_directory_offices, static fn( $office ) => $office['has_coordinates'] ) );
$agent_directory_osm   = ! empty( $attributes['streetMap'] ) ? Offices::street_map_url( $agent_directory_offices ) : '';
$agent_directory_wrap  = array( 'aria-labelledby' => $agent_directory_uid . '-heading' );
if ( '' !== $agent_directory_osm ) {
	$agent_directory_wrap['data-wp-interactive'] = 'agent-directory/office-map';
}
?>
<section <?php echo get_block_wrapper_attributes( $agent_directory_wrap ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>
	<?php
	if ( '' !== $agent_directory_osm ) {
		echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the context attribute.
			array(
				'url'    => $agent_directory_osm,
				'src'    => null,
				'loaded' => false,
			)
		);
	}
	?>
>
	<h2 class="wp-block-agent-directory-office-map__heading" id="<?php echo esc_attr( $agent_directory_uid . '-heading' ); ?>"><?php echo esc_html( $agent_directory_heading ); ?></h2>

	<div class="wp-block-agent-directory-office-map__layout">
		<?php if ( $agent_directory_pins ) : ?>
			<figure class="wp-block-agent-directory-office-map__locator">
				<svg viewBox="0 0 <?php echo (int) Offices::WIDTH; ?> <?php echo (int) Offices::height(); ?>" role="img" aria-labelledby="<?php echo esc_attr( $agent_directory_uid . '-title' ); ?>" focusable="false">
					<title id="<?php echo esc_attr( $agent_directory_uid . '-title' ); ?>">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: agent name, 2: list of towns. */
								_n( 'Map of North Dakota showing %1$s\'s office in %2$s', 'Map of North Dakota showing %1$s\'s offices in %2$s', count( $agent_directory_offices ), 'agent-directory' ),
								$agent_directory_name,
								$agent_directory_towns
							)
						);
						?>
					</title>
					<path class="wp-block-agent-directory-office-map__state" d="<?php echo esc_attr( Offices::outline_path() ); ?>" />
					<?php foreach ( Offices::landmarks( $agent_directory_offices ) as $agent_directory_town ) : ?>
						<g class="wp-block-agent-directory-office-map__city" aria-hidden="true">
							<circle cx="<?php echo esc_attr( $agent_directory_town['x'] ); ?>" cy="<?php echo esc_attr( $agent_directory_town['y'] ); ?>" r="5" />
							<text x="<?php echo esc_attr( $agent_directory_town['x'] + ( 'end' === $agent_directory_town['anchor'] ? -10 : 10 ) ); ?>" y="<?php echo esc_attr( $agent_directory_town['y'] ); ?>" text-anchor="<?php echo esc_attr( $agent_directory_town['anchor'] ); ?>" dominant-baseline="central"><?php echo esc_html( $agent_directory_town['name'] ); ?></text>
						</g>
					<?php endforeach; ?>
					<?php foreach ( $agent_directory_pins as $agent_directory_index => $agent_directory_pin ) : ?>
						<g class="wp-block-agent-directory-office-map__pin" transform="<?php echo esc_attr( sprintf( 'translate(%s %s)', $agent_directory_pin['x'], $agent_directory_pin['y'] ) ); ?>">
							<circle r="<?php echo $agent_directory_many ? 16 : 12; ?>" />
							<?php if ( $agent_directory_many ) : ?>
								<text text-anchor="middle" dominant-baseline="central"><?php echo (int) ( array_search( $agent_directory_pin, $agent_directory_offices, true ) + 1 ); ?></text>
							<?php endif; ?>
						</g>
					<?php endforeach; ?>
				</svg>
			</figure>
		<?php endif; ?>

		<ol class="wp-block-agent-directory-office-map__offices<?php echo $agent_directory_many ? ' is-numbered' : ''; ?>">
			<?php foreach ( $agent_directory_offices as $agent_directory_office ) : ?>
				<li class="wp-block-agent-directory-office-map__office">
					<h3 class="wp-block-agent-directory-office-map__office-name"><?php echo esc_html( '' !== $agent_directory_office['label'] ? $agent_directory_office['label'] : $agent_directory_office['city_state'] ); ?></h3>
					<p class="wp-block-agent-directory-office-map__address"><?php echo esc_html( $agent_directory_office['address'] ); ?></p>
					<?php if ( '' !== $agent_directory_office['phone_display'] ) : ?>
						<p><a href="<?php echo esc_url( $agent_directory_office['phone_link'], array( 'tel' ) ); ?>"><?php echo esc_html( $agent_directory_office['phone_display'] ); ?></a></p>
					<?php endif; ?>
					<?php if ( ! empty( $attributes['showHours'] ) && '' !== (string) $agent_directory_office['hours'] ) : ?>
						<p class="wp-block-agent-directory-office-map__hours"><?php echo esc_html( $agent_directory_office['hours'] ); ?></p>
					<?php endif; ?>
					<p>
						<a class="wp-block-agent-directory-office-map__directions" href="<?php echo esc_url( $agent_directory_office['directions_url'] ); ?>">
							<?php esc_html_e( 'Get directions', 'agent-directory' ); ?><span class="agent-directory-visually-hidden">
							<?php
							/* translators: %s: office name. */
							echo esc_html( sprintf( __( ' to the %s', 'agent-directory' ), '' !== $agent_directory_office['label'] ? $agent_directory_office['label'] : $agent_directory_office['city'] ) );
							?>
							</span>
						</a>
					</p>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>

	<?php if ( '' !== $agent_directory_osm ) : ?>
		<div class="wp-block-agent-directory-office-map__street">
			<button type="button" class="wp-element-button wp-block-agent-directory-office-map__load" data-wp-on--click="actions.load" data-wp-bind--hidden="context.loaded" aria-describedby="<?php echo esc_attr( $agent_directory_uid . '-note' ); ?>">
				<?php esc_html_e( 'Show street map', 'agent-directory' ); ?>
			</button>
			<p class="wp-block-agent-directory-office-map__note" id="<?php echo esc_attr( $agent_directory_uid . '-note' ); ?>" data-wp-bind--hidden="context.loaded">
				<?php esc_html_e( 'Loads a map from OpenStreetMap, which will see your IP address.', 'agent-directory' ); ?>
			</p>
			<iframe
				class="wp-block-agent-directory-office-map__frame"
				title="<?php echo esc_attr( sprintf( /* translators: %s: list of towns. */ __( 'Street map of %s', 'agent-directory' ), $agent_directory_towns ) ); ?>"
				hidden
				data-wp-bind--hidden="!context.loaded"
				data-wp-bind--src="context.src"
				data-wp-watch="callbacks.focusMap"
				referrerpolicy="no-referrer"
				loading="lazy"
			></iframe>
		</div>
	<?php endif; ?>
</section>
