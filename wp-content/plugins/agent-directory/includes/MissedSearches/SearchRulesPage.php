<?php
/**
 * Agents > Search rules: add, edit and delete what a whole search phrase means.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\PostType;
use AgentDirectory\Search\AgentIndex;
use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

/**
 * A plain admin screen: the rules in a table, and a form to add or edit one.
 * Both choices are on the form at once (a search to use instead, or an
 * agent), with a radio button saying which, so it works without scripts.
 *
 * The form posts to admin-post.php, checks CAPABILITY and a nonce, and
 * comes back here with a notice. When something can't be saved, what was
 * typed comes back in the address so nothing is lost.
 */
final class SearchRulesPage {

	public const SLUG = 'agent-directory-search-rules';

	public const SAVE = 'agent_directory_save_search_rule';

	public const DELETE = 'agent_directory_delete_search_rule';

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'handle_save' ) );
		add_action( 'admin_post_' . self::DELETE, array( self::class, 'handle_delete' ) );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . PostType::NAME,
			__( 'Search rules', 'agent-directory' ),
			__( 'Search rules', 'agent-directory' ),
			MissedSearches::CAPABILITY,
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	public static function url( array $args = array() ): string {
		return add_query_arg(
			array_map(
				'rawurlencode',
				array(
					'post_type' => PostType::NAME,
					'page'      => self::SLUG,
				) + $args
			),
			admin_url( 'edit.php' )
		);
	}

	public static function handle_save(): void {
		if ( ! current_user_can( MissedSearches::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change search rules.', 'agent-directory' ), 403 );
		}
		check_admin_referer( self::SAVE );

		$id     = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';
		$phrase = isset( $_POST['phrase'] ) ? Finder::rule_key( sanitize_text_field( wp_unslash( $_POST['phrase'] ) ) ) : '';
		$type   = isset( $_POST['type'] ) && 'agent' === $_POST['type'] ? 'agent' : 'search';
		$target = isset( $_POST['target'] ) ? Finder::clean_query( sanitize_text_field( wp_unslash( $_POST['target'] ) ) ) : '';
		$agent  = isset( $_POST['agent'] ) ? sanitize_text_field( wp_unslash( $_POST['agent'] ) ) : '';
		$typed  = array_filter(
			array(
				'edit'   => $id,
				'phrase' => $phrase,
				'type'   => $type,
				'target' => $target,
				'agent'  => $agent,
			)
		);

		$error    = '';
		$existing = Rules::for_phrase( $phrase );
		if ( '' === $phrase ) {
			$error = 'phrase';
		} elseif ( null !== $existing && $existing['id'] !== $id ) {
			$error = 'duplicate';
		} elseif ( 'search' === $type && ( '' === $target || Finder::rule_key( $target ) === $phrase ) ) {
			$error = 'target';
		} elseif ( 'agent' === $type && null === self::agent( $agent ) ) {
			$error = 'agent';
		}
		$saved = '' === $error ? Rules::save(
			array(
				'id'     => $id,
				'phrase' => $phrase,
				'type'   => $type,
				'target' => $target,
				'agent'  => $agent,
				'added'  => null !== $existing ? $existing['added'] : '',
			)
		) : null;
		if ( null === $saved ) {
			wp_safe_redirect( self::url( array( 'error' => '' !== $error ? $error : 'phrase' ) + $typed ) );
			exit;
		}

		$args = array( 'saved' => '1' );
		// Say so when the rule takes over a search that already found agents.
		if ( 'results' === Finder::instance()->without_rules()->search( $phrase )['status'] ) {
			$args['replaced'] = '1';
		}
		// A rule's target is searched without rules, so a target that has a rule of its own isn't followed.
		if ( 'search' === $type && null !== Rules::for_phrase( $target ) ) {
			$args['chained'] = '1';
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	public static function handle_delete(): void {
		if ( ! current_user_can( MissedSearches::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change search rules.', 'agent-directory' ), 403 );
		}
		check_admin_referer( self::DELETE );
		$id = isset( $_POST['rule_id'] ) ? sanitize_key( wp_unslash( $_POST['rule_id'] ) ) : '';
		wp_safe_redirect( self::url( Rules::delete( $id ) ? array( 'deleted' => '1' ) : array( 'error' => 'missing' ) ) );
		exit;
	}

	/**
	 * A listed agent by agent system ID, or null.
	 */
	private static function agent( string $source_id ): ?array {
		if ( '' === $source_id ) {
			return null;
		}
		foreach ( AgentIndex::all() as $agent ) {
			if ( $agent['source_id'] === $source_id ) {
				return $agent;
			}
		}
		return null;
	}

	/**
	 * What a rule does, in words.
	 */
	private static function describe( array $rule ): string {
		if ( 'search' === $rule['type'] ) {
			/* translators: %s: the search a rule uses instead. */
			return sprintf( __( 'Searches for “%s” instead', 'agent-directory' ), $rule['target'] );
		}
		$agent = self::agent( $rule['agent'] );
		return null !== $agent
			/* translators: 1: agent name, 2: town. */
			? sprintf( __( 'Shows %1$s (%2$s)', 'agent-directory' ), $agent['name'], $agent['offices'][0]['city'] ?? '' )
			: __( 'Shows an agent who isn’t listed now, so the rule does nothing until you choose another agent.', 'agent-directory' );
	}

	public static function render(): void {
		if ( ! current_user_can( MissedSearches::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to change search rules.', 'agent-directory' ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Fills in the form and picks a notice; changes nothing.
		$editing = isset( $_GET['edit'] ) ? Rules::get( sanitize_key( wp_unslash( $_GET['edit'] ) ) ) : null;
		$form    = $editing ?? array(
			'id'     => '',
			'phrase' => '',
			'type'   => 'search',
			'target' => '',
			'agent'  => '',
		);
		foreach ( array( 'phrase', 'target', 'agent' ) as $field ) {
			if ( isset( $_GET[ $field ] ) ) {
				$form[ $field ] = sanitize_text_field( wp_unslash( $_GET[ $field ] ) );
			}
		}
		if ( isset( $_GET['type'] ) ) {
			$form['type'] = 'agent' === $_GET['type'] ? 'agent' : 'search';
		}
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		$flags = array_filter( array( 'saved', 'replaced', 'chained', 'deleted' ), static fn( $flag ) => isset( $_GET[ $flag ] ) );
		// phpcs:enable

		$errors = array(
			'phrase'    => __( 'Type the search the rule is for.', 'agent-directory' ),
			'duplicate' => __( 'There’s already a rule for that search. Edit it below instead.', 'agent-directory' ),
			'target'    => __( 'Type the search to use instead. It has to be different from the search the rule is for.', 'agent-directory' ),
			'agent'     => __( 'Choose the agent to show.', 'agent-directory' ),
			'missing'   => __( 'That rule was already deleted.', 'agent-directory' ),
		);
		$rules  = Rules::stored();
		$agents = AgentIndex::all();
		usort( $agents, static fn( $a, $b ) => array( $a['last'], $a['name'] ) <=> array( $b['last'], $b['name'] ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Search rules', 'agent-directory' ); ?></h1>
			<div style="max-width: 46rem;">
				<p><?php esc_html_e( 'A search rule says what a search means, on the agent finder and in site search. Use it for words visitors use that the finder doesn’t know.', 'agent-directory' ); ?></p>
				<ul style="list-style: disc; padding-left: 1.25rem;">
					<li><?php esc_html_e( 'Search for this instead: answers as if the visitor had typed something else, such as a line of business for an everyday term, or the right spelling of a town.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'Show this agent: answers with one agent you choose.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'A rule matches the whole search only. Capitals and punctuation don’t matter, but extra words do: a rule for “crop hail” doesn’t change a search for “crop hail damage”.', 'agent-directory' ); ?></li>
					<li><?php esc_html_e( 'Each result a rule finds says which rule found it.', 'agent-directory' ); ?></li>
				</ul>
				<p><a href="<?php echo esc_url( MissedSearchesPage::url() ); ?>"><?php esc_html_e( 'See missed searches', 'agent-directory' ); ?></a></p>
			</div>

			<?php if ( '' !== $error ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( $errors[ $error ] ?? $errors['phrase'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( in_array( 'saved', $flags, true ) ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Rule saved. It works on the site right away.', 'agent-directory' ); ?></p>
					<?php if ( in_array( 'replaced', $flags, true ) ) : ?>
						<p><?php esc_html_e( 'That search found agents before. The rule now answers it instead.', 'agent-directory' ); ?></p>
					<?php endif; ?>
					<?php if ( in_array( 'chained', $flags, true ) ) : ?>
						<p><?php esc_html_e( 'The search it uses instead has a rule of its own. Rules apply once, so that search gets the finder’s own answer, not its rule.', 'agent-directory' ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php if ( in_array( 'deleted', $flags, true ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule deleted. That search works as it did before the rule.', 'agent-directory' ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html( null !== $editing ? __( 'Edit rule', 'agent-directory' ) : __( 'Add a rule', 'agent-directory' ) ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE ); ?>">
				<input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) ( $editing['id'] ?? '' ) ); ?>">
				<?php wp_nonce_field( self::SAVE ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="agent-directory-rule-phrase"><?php esc_html_e( 'When someone searches for', 'agent-directory' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="agent-directory-rule-phrase" name="phrase" value="<?php echo esc_attr( $form['phrase'] ); ?>" maxlength="<?php echo (int) Finder::MAX_LENGTH; ?>" required>
								<p class="description"><?php esc_html_e( 'The whole search, such as crop hail.', 'agent-directory' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Then', 'agent-directory' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'What the rule does', 'agent-directory' ); ?></legend>
									<p>
										<label><input type="radio" name="type" value="search" <?php checked( 'agent' !== $form['type'] ); ?>> <?php esc_html_e( 'Search for this instead:', 'agent-directory' ); ?></label><br>
										<label for="agent-directory-rule-target" class="screen-reader-text"><?php esc_html_e( 'Search to use instead', 'agent-directory' ); ?></label>
										<input type="text" class="regular-text" id="agent-directory-rule-target" name="target" value="<?php echo esc_attr( $form['target'] ); ?>" maxlength="<?php echo (int) Finder::MAX_LENGTH; ?>">
									</p>
									<p class="description"><?php esc_html_e( 'Anything the finder understands: a line of business (farm and ranch), a town, a ZIP code or a name.', 'agent-directory' ); ?></p>
									<p style="margin-top: 1rem;">
										<label><input type="radio" name="type" value="agent" <?php checked( 'agent', $form['type'] ); ?>> <?php esc_html_e( 'Show this agent:', 'agent-directory' ); ?></label><br>
										<label for="agent-directory-rule-agent" class="screen-reader-text"><?php esc_html_e( 'Agent to show', 'agent-directory' ); ?></label>
										<select id="agent-directory-rule-agent" name="agent">
											<option value=""><?php esc_html_e( 'Choose an agent', 'agent-directory' ); ?></option>
											<?php foreach ( $agents as $agent ) : ?>
												<option value="<?php echo esc_attr( $agent['source_id'] ); ?>" <?php selected( $agent['source_id'], $form['agent'] ); ?>>
													<?php echo esc_html( sprintf( '%s, %s', $agent['name'], $agent['offices'][0]['city'] ?? '' ) ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</p>
									<p class="description"><?php esc_html_e( 'Shown whatever lines of business they write, even on a finder that shows only some lines.', 'agent-directory' ); ?></p>
								</fieldset>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( null !== $editing ? __( 'Save rule', 'agent-directory' ) : __( 'Add rule', 'agent-directory' ), 'primary', 'submit', false ); ?>
				<?php if ( null !== $editing ) : ?>
					<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Cancel', 'agent-directory' ); ?></a>
				<?php endif; ?>
			</form>

			<h2 style="margin-top: 2rem;"><?php esc_html_e( 'Rules', 'agent-directory' ); ?></h2>
			<?php if ( ! $rules ) : ?>
				<p><em><?php esc_html_e( 'No rules yet. Add one above, or from a search on the Missed searches screen.', 'agent-directory' ); ?></em></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width: 72rem;">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Search', 'agent-directory' ); ?></th>
							<th scope="col"><?php esc_html_e( 'What it does', 'agent-directory' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Added', 'agent-directory' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'agent-directory' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rules as $rule ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $rule['phrase'] ); ?></strong></td>
								<td><?php echo esc_html( self::describe( $rule ) ); ?></td>
								<td><?php echo esc_html( '' !== $rule['added'] ? wp_date( (string) get_option( 'date_format' ), (int) strtotime( $rule['added'] . ' 12:00 UTC' ) ) : '' ); ?></td>
								<td>
									<a href="<?php echo esc_url( self::url( array( 'edit' => $rule['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'agent-directory' ); ?><span class="screen-reader-text"> <?php echo esc_html( $rule['phrase'] ); ?></span></a>
									|
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display: inline;"
										onsubmit="return window.confirm( <?php echo esc_attr( (string) wp_json_encode( sprintf( /* translators: %s: search phrase. */ __( 'Delete the rule for “%s”? That search will work as it did before the rule.', 'agent-directory' ), $rule['phrase'] ) ) ); ?> );">
										<input type="hidden" name="action" value="<?php echo esc_attr( self::DELETE ); ?>">
										<input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule['id'] ); ?>">
										<?php wp_nonce_field( self::DELETE ); ?>
										<button type="submit" class="button-link button-link-delete"><?php esc_html_e( 'Delete', 'agent-directory' ); ?><span class="screen-reader-text"> <?php echo esc_html( $rule['phrase'] ); ?></span></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
