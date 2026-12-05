/**
 * The Review panel in the editor's document sidebar (pages and agent profiles).
 *
 * Marking ready sets core's Pending status (shown as "Ready for review") and
 * saves; the server records who did it and makes the review link. Everything
 * else here reads and changes the review link through
 * /agent-directory/v1/review/{id}.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	ExternalLink,
	Notice,
	TextControl,
	__experimentalVStack as VStack,
	__experimentalHStack as HStack,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useDispatch, useSelect } from '@wordpress/data';
import { PluginDocumentSettingPanel, store as editorStore } from '@wordpress/editor';
import { useCallback, useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { store as noticesStore } from '@wordpress/notices';
import { registerPlugin } from '@wordpress/plugins';

import './review.css';

const OPEN_STATUSES = [ 'draft', 'pending', 'future', 'auto-draft' ];

function useReviewState( postId ) {
	const [ state, setState ] = useState( null );
	const [ error, setError ] = useState( '' );

	const load = useCallback(
		( request = { path: `/agent-directory/v1/review/${ postId }` } ) =>
			apiFetch( request )
				.then( ( data ) => {
					setState( data );
					setError( '' );
				} )
				.catch( ( e ) => setError( e?.message || __( 'Could not load the review details.', 'agent-directory' ) ) ),
		[ postId ]
	);

	// Reload whenever the saved status changes (from this panel, core's status
	// menu or Submit for Review): the "marked ready" record and the link may
	// have changed with it.
	const savedStatus = useSelect( ( select ) => select( editorStore ).getCurrentPostAttribute( 'status' ) );
	const firstStatus = useRef( savedStatus );
	useEffect( () => {
		if ( savedStatus !== firstStatus.current ) {
			firstStatus.current = savedStatus;
			load();
		}
	}, [ savedStatus, load ] );

	useEffect( () => {
		if ( postId ) {
			load();
		}
	}, [ postId, load ] );

	return { state, error, load };
}

function ReviewLink( { link, postId, onChange } ) {
	const { createSuccessNotice } = useDispatch( noticesStore );
	const [ busy, setBusy ] = useState( false );
	const copyRef = useCopyToClipboard( link?.url ?? '', () =>
		createSuccessNotice( __( 'Review link copied.', 'agent-directory' ), { type: 'snackbar' } )
	);

	const change = ( method ) => {
		setBusy( true );
		onChange( { path: `/agent-directory/v1/review/${ postId }/link`, method } ).finally( () => setBusy( false ) );
	};

	if ( ! link || ! link.works ) {
		const problems = {
			expired: __( 'The review link has expired, so it no longer opens this draft.', 'agent-directory' ),
			off: __( 'There is no review link right now.', 'agent-directory' ),
		};
		return (
			<VStack spacing={ 2 }>
				<p className="agent-directory-review__text">{ problems[ link?.problem ] ?? problems.off }</p>
				<div>
					<Button variant="secondary" onClick={ () => change( 'POST' ) } isBusy={ busy } disabled={ busy } __next40pxDefaultSize>
						{ __( 'Make a review link', 'agent-directory' ) }
					</Button>
				</div>
			</VStack>
		);
	}

	return (
		<VStack spacing={ 3 }>
			<TextControl
				label={ __( 'Review link', 'agent-directory' ) }
				value={ link.url }
				readOnly
				onChange={ () => {} }
				onFocus={ ( event ) => event.target.select() }
				help={ sprintf(
					/* translators: %s: date. */
					__( 'Anyone with this link can see this draft without logging in. Send it to reviewers by email or chat. It stops working on %s, when the page is published, or when you turn it off.', 'agent-directory' ),
					link.expires_at
				) }
				__next40pxDefaultSize
				__nextHasNoMarginBottom
			/>
			<HStack justify="flex-start" wrap>
				<Button variant="primary" ref={ copyRef } __next40pxDefaultSize>
					{ __( 'Copy link', 'agent-directory' ) }
				</Button>
				<ExternalLink href={ link.url }>{ __( 'Open review copy', 'agent-directory' ) }</ExternalLink>
			</HStack>
			<p className="agent-directory-review__meta">
				{ sprintf(
					/* translators: 1: person's name, 2: date and time. */
					__( 'Link made by %1$s on %2$s.', 'agent-directory' ),
					link.created_by,
					link.created_at
				) }
			</p>
			<HStack justify="flex-start" wrap>
				<Button
					variant="secondary"
					onClick={ () => change( 'POST' ) }
					disabled={ busy }
					size="compact"
					label={ __( 'Make a new review link. The current link stops working.', 'agent-directory' ) }
					showTooltip
				>
					{ __( 'Make a new link', 'agent-directory' ) }
				</Button>
				<Button
					variant="tertiary"
					isDestructive
					onClick={ () => change( 'DELETE' ) }
					disabled={ busy }
					size="compact"
					label={ __( 'Turn off the review link. Anyone who opens it sees that it no longer works.', 'agent-directory' ) }
					showTooltip
				>
					{ __( 'Turn off link', 'agent-directory' ) }
				</Button>
			</HStack>
		</VStack>
	);
}

function ReviewPanel() {
	const { postId, status, isSaving, kind } = useSelect( ( select ) => {
		const editor = select( editorStore );
		return {
			postId: editor.getCurrentPostId(),
			status: editor.getEditedPostAttribute( 'status' ),
			isSaving: editor.isSavingPost(),
			kind: editor.getCurrentPostType() === 'page' ? __( 'page', 'agent-directory' ) : __( 'agent profile', 'agent-directory' ),
		};
	} );
	const { editPost, savePost } = useDispatch( editorStore );
	const { state, error, load } = useReviewState( postId );

	const markReady = async () => {
		editPost( { status: 'pending' } );
		await savePost();
		load();
	};

	const isOpen = OPEN_STATUSES.includes( status );
	const isReady = status === 'pending';

	return (
		<PluginDocumentSettingPanel
			name="agent-directory-review"
			title={ __( 'Review', 'agent-directory' ) }
			className="agent-directory-review"
		>
			<VStack spacing={ 4 }>
				{ error && (
					<Notice status="error" isDismissible={ false }>
						{ error }
					</Notice>
				) }

				{ ! isOpen && (
					<p className="agent-directory-review__text">
						{ sprintf(
							/* translators: %s: "page" or "agent profile". */
							__( 'This %s is published. Review links are for drafts. To ask about a change, select a block and add a note.', 'agent-directory' ),
							kind
						) }
					</p>
				) }

				{ isOpen && ! isReady && (
					<VStack spacing={ 2 }>
						<p className="agent-directory-review__text">
							{ __( 'When your draft is ready for others to check, mark it ready for review. Nothing goes live: you get a review link that people without a login can open.', 'agent-directory' ) }
						</p>
						<div>
							<Button variant="primary" onClick={ markReady } isBusy={ isSaving } disabled={ isSaving } __next40pxDefaultSize>
								{ __( 'Mark ready for review', 'agent-directory' ) }
							</Button>
						</div>
					</VStack>
				) }

				{ isReady && (
					<p className="agent-directory-review__status">
						<strong>{ __( 'Ready for review.', 'agent-directory' ) }</strong>{ ' ' }
						{ state?.ready &&
							sprintf(
								/* translators: 1: person's name, 2: date and time. */
								__( 'Marked by %1$s on %2$s.', 'agent-directory' ),
								state.ready.by,
								state.ready.at
							) }
					</p>
				) }

				{ ! isReady && isOpen && state?.ready && (
					<p className="agent-directory-review__meta">
						{ sprintf(
							/* translators: 1: person's name, 2: date and time. */
							__( 'Last marked ready by %1$s on %2$s, then moved back to draft.', 'agent-directory' ),
							state.ready.by,
							state.ready.at
						) }
					</p>
				) }

				{ isOpen && state && ( isReady || state.link?.works ) && (
					<ReviewLink link={ state.link } postId={ postId } onChange={ load } />
				) }

				{ isOpen && (
					<p className="agent-directory-review__meta">
						{ __( 'Reviewers with a login can leave a note on any block: select the block, then choose Add note from its toolbar menu (the three dots). Once a draft has been saved more than once, Revisions in this sidebar shows who changed what and when.', 'agent-directory' ) }
					</p>
				) }
			</VStack>
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'agent-directory-review', { render: ReviewPanel } );
