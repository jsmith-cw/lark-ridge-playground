/**
 * Default @wordpress/scripts config, plus the editor script.
 *
 * Blocks are found automatically from src/blocks/<name>/block.json and built to
 * build/blocks/<name>/, with build/blocks-manifest.php for
 * wp_register_block_types_from_metadata_collection(). The editor script isn't a
 * block, and neither are the Sync page's preview, the editor's Review panel or
 * the front end's analytics events script, so they're added as entries here.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const configs = Array.isArray( defaultConfig ) ? defaultConfig : [ defaultConfig ];

module.exports = configs.map( ( config ) => {
	if ( config.name !== 'scripts' ) {
		return config;
	}
	return {
		...config,
		entry: () => ( {
			...( typeof config.entry === 'function' ? config.entry() : config.entry ),
			'editor/index': path.resolve( __dirname, 'src/editor/index.js' ),
			'sync-preview/index': path.resolve( __dirname, 'src/sync-preview/index.js' ),
			'review/index': path.resolve( __dirname, 'src/review/index.js' ),
			'analytics/index': path.resolve( __dirname, 'src/analytics/index.js' ),
		} ),
	};
} );
