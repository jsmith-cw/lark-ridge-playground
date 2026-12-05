import {
	BlockControls,
	InspectorControls,
	MediaReplaceFlow,
	MediaUpload,
	MediaUploadCheck,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { Button, PanelBody, ToolbarButton } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * "Kari Lund" to "KL", same rule as render.php.
 *
 * @param {string} name Full name.
 */
export function initials( name ) {
	const words = ( name || '' )
		.replace( /<[^>]*>/g, '' )
		.trim()
		.split( /\s+/ )
		.filter( Boolean );
	if ( ! words.length ) {
		return '';
	}
	const first = words[ 0 ][ 0 ];
	const last = words.length > 1 ? words[ words.length - 1 ][ 0 ] : '';
	return ( first + last ).toUpperCase();
}

export default function Edit( { attributes, setAttributes, context } ) {
	const { name, role, phone, mediaId, mediaUrl } = attributes;
	const showPhones = context[ 'agent-directory/showPhones' ] ?? true;
	const blockProps = useBlockProps();

	const onSelect = ( media ) =>
		setAttributes( {
			mediaId: media?.id ?? 0,
			mediaUrl: media?.sizes?.medium?.url ?? media?.url ?? '',
		} );
	const onRemove = () => setAttributes( { mediaId: 0, mediaUrl: '' } );

	return (
		<>
			<BlockControls group="other">
				{ mediaUrl ? (
					<MediaReplaceFlow
						mediaId={ mediaId }
						mediaURL={ mediaUrl }
						allowedTypes={ [ 'image' ] }
						accept="image/*"
						onSelect={ onSelect }
						name={ __( 'Replace portrait', 'agent-directory' ) }
					/>
				) : (
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							onSelect={ onSelect }
							render={ ( { open } ) => (
								<ToolbarButton onClick={ open }>
									{ __( 'Add portrait', 'agent-directory' ) }
								</ToolbarButton>
							) }
						/>
					</MediaUploadCheck>
				) }
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Portrait', 'agent-directory' ) }>
					<p>
						{ __(
							'A square photo works best. Without one, their initials are shown in a circle.',
							'agent-directory'
						) }
					</p>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ mediaId }
							onSelect={ onSelect }
							render={ ( { open } ) => (
								<Button variant="secondary" onClick={ open }>
									{ mediaUrl
										? __(
												'Replace portrait',
												'agent-directory'
											)
										: __(
												'Add portrait',
												'agent-directory'
											) }
								</Button>
							) }
						/>
					</MediaUploadCheck>
					{ mediaUrl && (
						<Button
							variant="link"
							isDestructive
							onClick={ onRemove }
						>
							{ __( 'Remove portrait', 'agent-directory' ) }
						</Button>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="wp-block-agent-directory-team-member__portrait">
					{ mediaUrl ? (
						<img src={ mediaUrl } alt="" />
					) : (
						<span aria-hidden="true">{ initials( name ) }</span>
					) }
				</div>
				<RichText
					tagName="h3"
					className="wp-block-agent-directory-team-member__name"
					aria-label={ __( 'Name', 'agent-directory' ) }
					placeholder={ __( 'Name', 'agent-directory' ) }
					value={ name }
					onChange={ ( value ) => setAttributes( { name: value } ) }
					allowedFormats={ [] }
					withoutInteractiveFormatting
				/>
				<RichText
					tagName="p"
					className="wp-block-agent-directory-team-member__role"
					aria-label={ __( 'Role', 'agent-directory' ) }
					placeholder={ __(
						'Role, such as Customer service',
						'agent-directory'
					) }
					value={ role }
					onChange={ ( value ) => setAttributes( { role: value } ) }
					allowedFormats={ [] }
					withoutInteractiveFormatting
				/>
				{ showPhones && (
					<RichText
						tagName="p"
						className="wp-block-agent-directory-team-member__phone"
						aria-label={ __( 'Phone', 'agent-directory' ) }
						placeholder={ __(
							'Phone (optional)',
							'agent-directory'
						) }
						value={ phone }
						onChange={ ( value ) =>
							setAttributes( { phone: value } )
						}
						allowedFormats={ [] }
						withoutInteractiveFormatting
					/>
				) }
			</div>
		</>
	);
}
