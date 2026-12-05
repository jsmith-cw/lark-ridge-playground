<?php
/**
 * REST routes for the editor's Review panel.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * GET    /agent-directory/v1/review/{id}       where the post stands in review
 * POST   /agent-directory/v1/review/{id}/link  make a new review link (the old one stops working)
 * DELETE /agent-directory/v1/review/{id}/link  turn the review link off
 *
 * Marking a post Ready for review is not here: the panel sets core's Pending
 * status and saves, and Review::on_status_change() records it, so core's own
 * status control and Submit for Review button do the same thing.
 */
final class ReviewEndpoint {

	private const NAMESPACE = 'agent-directory/v1';

	public static function register_routes(): void {
		$id = array(
			'id' => array(
				'type'     => 'integer',
				'required' => true,
				'minimum'  => 1,
			),
		);

		register_rest_route(
			self::NAMESPACE,
			'/review/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( self::class, 'get' ),
				'permission_callback' => array( self::class, 'can_edit' ),
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/review/(?P<id>\d+)/link',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( self::class, 'create_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id,
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( self::class, 'revoke_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
					'args'                => $id,
				),
			)
		);
	}

	/**
	 * Only people who can edit the post see or change its review link.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public static function can_edit( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! $post || ! ReviewState::supports( $post ) ) {
			return new WP_Error( 'rest_post_invalid_id', __( 'No page or agent profile with that ID.', 'agent-directory' ), array( 'status' => 404 ) );
		}
		return current_user_can( 'edit_post', $post->ID );
	}

	public static function get( WP_REST_Request $request ) {
		return rest_ensure_response( ReviewState::for_editor( get_post( (int) $request['id'] ) ) );
	}

	public static function create_link( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		if ( ! in_array( $post->post_status, ReviewState::OPEN_STATUSES, true ) ) {
			return new WP_Error(
				'agent_directory_review_published',
				__( 'Review links are for drafts. This one is already published.', 'agent-directory' ),
				array( 'status' => 409 )
			);
		}
		ReviewState::create_link( $post->ID, get_current_user_id() );
		return rest_ensure_response( ReviewState::for_editor( $post ) );
	}

	public static function revoke_link( WP_REST_Request $request ) {
		$post = get_post( (int) $request['id'] );
		ReviewState::revoke_link( $post->ID );
		return rest_ensure_response( ReviewState::for_editor( $post ) );
	}
}
