/**
 * Agents > Sync preview: what the agent system is sending and what the next
 * sync will do, as a DataViews table people can search, filter and sort.
 *
 * Rows come from the server's dry run (SyncPage::enqueue). Everything happens
 * in the browser with filterSortAndPaginate, since 60 or so agents fit easily.
 * DataViews isn't a public core script in WordPress 7.1, so @wordpress/scripts
 * bundles it here. The /wp build brings its own copy of the component library
 * rather than borrowing core's, so a core update can't break it (it costs about
 * 1.6 MB, on this admin page only).
 */
import { createRoot, useMemo, useState } from '@wordpress/element';
import { DataViews, filterSortAndPaginate } from '@wordpress/dataviews/wp';
import { __ } from '@wordpress/i18n';

import './preview.css';

const settings = window.agentDirectorySyncPreview;

const toElements = ( labels ) =>
	Object.entries( labels ).map( ( [ value, label ] ) => ( { value, label } ) );

function getFields( { towns, lines, statuses, actions } ) {
	return [
		{
			id: 'name',
			type: 'text',
			label: __( 'Name', 'agent-directory' ),
			enableHiding: false,
			enableGlobalSearch: true,
			filterBy: false,
			render: ( { item } ) =>
				item.editLink ? (
					<a href={ item.editLink }>{ item.name }</a>
				) : (
					item.name
				),
		},
		{
			id: 'note',
			type: 'text',
			label: __( 'Note', 'agent-directory' ),
			enableSorting: false,
			filterBy: false,
			enableGlobalSearch: true,
		},
		{
			id: 'id',
			type: 'text',
			label: __( 'Agent system ID', 'agent-directory' ),
			enableGlobalSearch: true,
			filterBy: false,
			render: ( { item } ) => <code>{ item.id }</code>,
		},
		{
			id: 'towns',
			type: 'array',
			label: __( 'Offices', 'agent-directory' ),
			elements: towns.map( ( town ) => ( { value: town, label: town } ) ),
			filterBy: { operators: [ 'isAny' ] },
			enableSorting: false,
			enableGlobalSearch: true,
			render: ( { item } ) => item.offices,
		},
		{
			id: 'lines',
			type: 'array',
			label: __( 'Lines of business', 'agent-directory' ),
			elements: toElements( lines ),
			filterBy: { operators: [ 'isAny', 'isAll' ] },
			enableSorting: false,
			render: ( { item } ) =>
				item.lines.map( ( line ) => lines[ line ] ?? line ).join( ', ' ),
		},
		{
			id: 'status',
			type: 'text',
			label: __( 'Status', 'agent-directory' ),
			elements: toElements( statuses ),
			filterBy: { operators: [ 'isAny' ] },
		},
		{
			id: 'url',
			type: 'text',
			label: __( 'Profile URL', 'agent-directory' ),
			enableGlobalSearch: true,
			filterBy: false,
			render: ( { item } ) => <code>{ item.url }</code>,
		},
		{
			id: 'action',
			type: 'text',
			label: __( 'On sync', 'agent-directory' ),
			elements: toElements( actions ),
			filterBy: { operators: [ 'isAny' ] },
		},
	];
}

const DEFAULT_VIEW = {
	type: 'table',
	search: '',
	filters: [],
	page: 1,
	perPage: 20,
	sort: { field: 'id', direction: 'asc' },
	titleField: 'name',
	descriptionField: 'note',
	// ID, lines of business and status stay searchable and filterable, and
	// can be shown from the view options; the defaults fit a laptop screen.
	fields: [ 'towns', 'url', 'action' ],
	layout: {},
};

const DEFAULT_LAYOUTS = {
	table: {},
	list: {},
};

function SyncPreview() {
	const [ view, setView ] = useState( DEFAULT_VIEW );
	const fields = useMemo( () => getFields( settings ), [] );
	const { data, paginationInfo } = useMemo(
		() => filterSortAndPaginate( settings.rows, view, fields ),
		[ view, fields ]
	);

	return (
		<DataViews
			data={ data }
			fields={ fields }
			view={ view }
			onChangeView={ setView }
			paginationInfo={ paginationInfo }
			defaultLayouts={ DEFAULT_LAYOUTS }
			searchLabel={ __(
				'Search by name, town, ID or URL',
				'agent-directory'
			) }
			config={ { perPageSizes: [ 10, 20, 50, 100 ] } }
			onReset={ () => setView( DEFAULT_VIEW ) }
		/>
	);
}

const root = document.getElementById( 'agent-directory-sync-preview' );
if ( root && settings ) {
	createRoot( root ).render( <SyncPreview /> );
}
