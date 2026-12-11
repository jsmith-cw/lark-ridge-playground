<?php
/**
 * Job openings block: server render.
 *
 * Lists the jobs open today from the HR system's job feed (Careers::source()),
 * newest first, each linking to its page on the HR system to apply. The
 * block's settings choose a department and how many to show. Without a
 * department setting, visitors can pick one: a plain GET form that adds
 * ?department=claims to the address, so it works without JavaScript and
 * the filtered list has its own link.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (none).
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\Careers\Careers;

defined( 'ABSPATH' ) || exit;

$job_openings_all         = Careers::open_jobs();
$job_openings_departments = Careers::departments( $job_openings_all ?? array() );
$job_openings_fixed       = sanitize_title( (string) ( $attributes['department'] ?? '' ) );
$job_openings_max         = max( 1, min( 24, (int) ( $attributes['maxJobs'] ?? 10 ) ) );
$job_openings_filter      = '' === $job_openings_fixed && ! empty( $attributes['showFilter'] ) && count( $job_openings_departments ) > 1;
$job_openings_uid         = wp_unique_id( 'job-openings-' );
$job_openings_heading     = trim( (string) ( $attributes['heading'] ?? '' ) );

// The visitor's choice, ignored in the editor preview (a REST request) and when the block sets a department.
$job_openings_chosen = $job_openings_fixed;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A public, read-only filter.
if ( $job_openings_filter && ! wp_is_serving_rest_request() && isset( $_GET['department'] ) && is_string( $_GET['department'] ) ) {
	$job_openings_given  = sanitize_title( wp_unslash( $_GET['department'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$job_openings_chosen = isset( $job_openings_departments[ $job_openings_given ] ) ? $job_openings_given : '';
}

$job_openings_jobs = array_values(
	array_filter(
		$job_openings_all ?? array(),
		static fn( $job ) => '' === $job_openings_chosen || $job->department_slug() === $job_openings_chosen
	)
);
$job_openings_total = count( $job_openings_jobs );
$job_openings_shown = array_slice( $job_openings_jobs, 0, $job_openings_max );
$job_openings_name  = $job_openings_departments[ $job_openings_chosen ] ?? '';

// What the count line says.
if ( null === $job_openings_all ) {
	$job_openings_count = __( 'Open jobs can’t be shown right now. Please try again later.', 'agent-directory' );
} elseif ( 0 === $job_openings_total ) {
	$job_openings_count = '' !== $job_openings_chosen
		? __( 'There are no open jobs in this department right now. Check back soon.', 'agent-directory' )
		: __( 'There are no open jobs right now. Check back soon.', 'agent-directory' );
} elseif ( count( $job_openings_shown ) < $job_openings_total ) {
	$job_openings_count = '' !== $job_openings_name
		/* translators: 1: jobs shown, 2: all open jobs, 3: department. */
		? sprintf( __( 'The newest %1$d of %2$d open jobs in %3$s.', 'agent-directory' ), count( $job_openings_shown ), $job_openings_total, $job_openings_name )
		/* translators: 1: jobs shown, 2: all open jobs. */
		: sprintf( __( 'The newest %1$d of %2$d open jobs.', 'agent-directory' ), count( $job_openings_shown ), $job_openings_total );
} else {
	$job_openings_count = '' !== $job_openings_name
		/* translators: 1: number of jobs, 2: department. */
		? sprintf( _n( '%1$d open job in %2$s.', '%1$d open jobs in %2$s.', $job_openings_total, 'agent-directory' ), $job_openings_total, $job_openings_name )
		/* translators: %d: number of jobs. */
		: sprintf( _n( '%d open job.', '%d open jobs.', $job_openings_total, 'agent-directory' ), $job_openings_total );
}

// More jobs than shown: link to the Careers page, unless this is it.
$job_openings_more = '';
if ( count( $job_openings_shown ) < $job_openings_total ) {
	$job_openings_page = Careers::page_url();
	if ( '' !== $job_openings_page && ! ( is_page( Careers::SLUG ) && ! wp_is_serving_rest_request() ) ) {
		$job_openings_more = '' !== $job_openings_chosen ? add_query_arg( 'department', $job_openings_chosen, $job_openings_page ) : $job_openings_page;
	}
}

// The filter form stays on this page, keeping its other arguments (?page_id= on a draft, a review link's key).
$job_openings_action = remove_query_arg( 'department' );
$job_openings_keep   = array();
wp_parse_str( (string) wp_parse_url( $job_openings_action, PHP_URL_QUERY ), $job_openings_keep );
$job_openings_keep = array_filter( $job_openings_keep, 'is_string' );

$job_openings_labels = array(
	'workplace' => array(
		'on_site' => __( 'On site', 'agent-directory' ),
		'hybrid'  => __( 'Hybrid', 'agent-directory' ),
		'remote'  => __( 'Remote', 'agent-directory' ),
	),
	'type'      => array(
		'full_time' => __( 'Full time', 'agent-directory' ),
		'part_time' => __( 'Part time', 'agent-directory' ),
		'seasonal'  => __( 'Seasonal', 'agent-directory' ),
		'temporary' => __( 'Temporary', 'agent-directory' ),
	),
);

/**
 * A pay range in words: "$58,000 to $68,000 a year", "$26 to $32 an hour".
 */
$job_openings_pay = static function ( $job ): string {
	if ( $job->pay_min <= 0 || '' === $job->pay_interval ) {
		return '';
	}
	$min = '$' . number_format_i18n( $job->pay_min );
	$max = '$' . number_format_i18n( $job->pay_max );
	if ( $job->pay_max <= $job->pay_min ) {
		/* translators: %s: pay, such as $26. */
		return sprintf( 'hour' === $job->pay_interval ? __( '%s an hour', 'agent-directory' ) : __( '%s a year', 'agent-directory' ), $min );
	}
	return 'hour' === $job->pay_interval
		/* translators: 1: lowest pay, 2: highest pay. */
		? sprintf( __( '%1$s to %2$s an hour', 'agent-directory' ), $min, $max )
		/* translators: 1: lowest pay, 2: highest pay. */
		: sprintf( __( '%1$s to %2$s a year', 'agent-directory' ), $min, $max );
};

$job_openings_wrapper = get_block_wrapper_attributes(
	'' !== $job_openings_heading
		? array( 'aria-labelledby' => $job_openings_uid . '-heading' )
		: array( 'aria-label' => __( 'Open jobs', 'agent-directory' ) )
);
?>
<section <?php echo $job_openings_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-escaped wrapper attributes. ?>>
	<?php if ( '' !== $job_openings_heading ) : ?>
		<h2 class="wp-block-agent-directory-job-openings__heading" id="<?php echo esc_attr( $job_openings_uid ); ?>-heading"><?php echo esc_html( $job_openings_heading ); ?></h2>
	<?php endif; ?>

	<?php if ( $job_openings_filter ) : ?>
		<form class="wp-block-agent-directory-job-openings__filter" method="get" action="<?php echo esc_url( $job_openings_action ); ?>">
			<?php foreach ( $job_openings_keep as $job_openings_key => $job_openings_value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $job_openings_key ); ?>" value="<?php echo esc_attr( $job_openings_value ); ?>" />
			<?php endforeach; ?>
			<label class="wp-block-agent-directory-job-openings__label" for="<?php echo esc_attr( $job_openings_uid ); ?>-department"><?php esc_html_e( 'Department', 'agent-directory' ); ?></label>
			<select class="wp-block-agent-directory-job-openings__select" id="<?php echo esc_attr( $job_openings_uid ); ?>-department" name="department">
				<option value=""><?php esc_html_e( 'All departments', 'agent-directory' ); ?></option>
				<?php foreach ( $job_openings_departments as $job_openings_slug => $job_openings_dept ) : ?>
					<option value="<?php echo esc_attr( $job_openings_slug ); ?>" <?php selected( $job_openings_slug, $job_openings_chosen ); ?>><?php echo esc_html( $job_openings_dept ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="wp-element-button" type="submit"><?php esc_html_e( 'Show jobs', 'agent-directory' ); ?></button>
		</form>
	<?php endif; ?>

	<p class="wp-block-agent-directory-job-openings__count"><?php echo esc_html( $job_openings_count ); ?></p>

	<?php if ( $job_openings_shown ) : ?>
		<ul class="wp-block-agent-directory-job-openings__list" role="list">
			<?php foreach ( $job_openings_shown as $job_openings_job ) : ?>
				<?php
				$job_openings_facts = array_filter(
					array(
						$job_openings_job->town,
						$job_openings_labels['workplace'][ $job_openings_job->workplace ] ?? '',
						$job_openings_labels['type'][ $job_openings_job->employment_type ] ?? '',
					)
				);
				$job_openings_range = $job_openings_pay( $job_openings_job );
				?>
				<li class="wp-block-agent-directory-job-openings__job">
					<?php if ( '' !== $job_openings_job->department ) : ?>
						<p class="wp-block-agent-directory-job-openings__department"><?php echo esc_html( $job_openings_job->department ); ?></p>
					<?php endif; ?>
					<h3 class="wp-block-agent-directory-job-openings__title"><?php echo esc_html( $job_openings_job->title ); ?></h3>
					<p class="wp-block-agent-directory-job-openings__facts"><?php echo esc_html( implode( ' · ', $job_openings_facts ) ); ?></p>
					<?php if ( '' !== $job_openings_range ) : ?>
						<p class="wp-block-agent-directory-job-openings__pay"><span class="agent-directory-visually-hidden"><?php esc_html_e( 'Pay:', 'agent-directory' ); ?> </span><?php echo esc_html( $job_openings_range ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $job_openings_job->summary ) : ?>
						<p class="wp-block-agent-directory-job-openings__summary"><?php echo esc_html( $job_openings_job->summary ); ?></p>
					<?php endif; ?>
					<p class="wp-block-agent-directory-job-openings__actions">
						<a class="wp-element-button" href="<?php echo esc_url( $job_openings_job->apply_url ); ?>">
							<?php esc_html_e( 'View and apply', 'agent-directory' ); ?><span class="agent-directory-visually-hidden">: <?php echo esc_html( $job_openings_job->title ); ?></span>
						</a>
						<?php if ( '' !== $job_openings_job->posted ) : ?>
							<span class="wp-block-agent-directory-job-openings__posted">
								<?php
								/* translators: %s: date, such as December 8, 2026. */
								echo esc_html( sprintf( __( 'Posted %s', 'agent-directory' ), wp_date( (string) get_option( 'date_format' ), strtotime( $job_openings_job->posted . ' 12:00:00' ) ) ) );
								?>
							</span>
						<?php endif; ?>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( '' !== $job_openings_more ) : ?>
		<p class="wp-block-agent-directory-job-openings__more">
			<a href="<?php echo esc_url( $job_openings_more ); ?>">
				<?php
				/* translators: %d: number of open jobs. */
				echo esc_html( sprintf( _n( 'See the %d open job', 'See all %d open jobs', $job_openings_total, 'agent-directory' ), $job_openings_total ) );
				?>
			</a>
		</p>
	<?php endif; ?>
</section>
