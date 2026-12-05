/**
 * A small note inside a block's editor preview. Editor only: visitors never see it.
 *
 * @param {Object}  props          Component props.
 * @param {Element} props.children The note.
 * @param {string}  props.tone     info or warning.
 */
export function EditorNote( { children, tone = 'info' } ) {
	return (
		<p className={ `agent-directory-editor-note is-${ tone }` }>
			{ children }
		</p>
	);
}
