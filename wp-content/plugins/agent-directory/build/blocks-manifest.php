<?php
// This file is generated. Do not modify it manually.
return array(
	'agent-matches' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/agent-matches',
		'version' => '0.1.0',
		'title' => 'Agent matches',
		'category' => 'agent-directory',
		'icon' => 'groups',
		'description' => 'For the search results page. Shows the agents who match the search words, found the same way as the agent finder, with a link to see them all there. Shows nothing when no agent matches, and nothing on other pages.',
		'keywords' => array(
			'agent',
			'search',
			'results',
			'finder'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'heading' => array(
				'type' => 'string',
				'default' => 'Agents'
			),
			'maxAgents' => array(
				'type' => 'number',
				'default' => 6
			)
		),
		'supports' => array(
			'html' => false,
			'multiple' => false,
			'align' => array(
				'wide'
			),
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => array(
			'agent-directory-finder-style',
			'file:./style-index.css'
		),
		'render' => 'file:./render.php'
	),
	'finder' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/finder',
		'version' => '0.1.0',
		'title' => 'Agent finder',
		'category' => 'widgets',
		'icon' => 'search',
		'description' => 'A search box that finds Lark Ridge agents by name, town or ZIP code. It lists every possible match and says why each one matched, so visitors pick the right agent. It can show only agents who write certain lines of business. Every search has its own link you can share.',
		'keywords' => array(
			'agent',
			'find',
			'search',
			'locator',
			'zip',
			'directory'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'prompt' => array(
				'type' => 'string',
				'default' => 'Search by an agent’s name, a town or a ZIP code.'
			),
			'label' => array(
				'type' => 'string',
				'default' => 'Agent name, town or ZIP code'
			),
			'buttonText' => array(
				'type' => 'string',
				'default' => 'Search'
			),
			'defaultRadius' => array(
				'type' => 'number',
				'enum' => array(
					10,
					25,
					50,
					100
				),
				'default' => 25
			),
			'showRadius' => array(
				'type' => 'boolean',
				'default' => true
			),
			'showCoverage' => array(
				'type' => 'boolean',
				'default' => true
			),
			'searchAsYouType' => array(
				'type' => 'boolean',
				'default' => true
			),
			'lines' => array(
				'type' => 'array',
				'items' => array(
					'type' => 'string',
					'enum' => array(
						'auto',
						'home',
						'farm-ranch',
						'crop',
						'business',
						'life'
					)
				),
				'default' => array(
					
				)
			),
			'listBeforeSearch' => array(
				'type' => 'boolean',
				'default' => false
			),
			'noResultsHelp' => array(
				'type' => 'string',
				'default' => 'Try just the last name, the first few letters of a name, or a nearby town or ZIP code.'
			)
		),
		'supports' => array(
			'html' => false,
			'multiple' => false,
			'align' => array(
				'wide',
				'full'
			),
			'interactivity' => true,
			'spacing' => array(
				'margin' => true
			)
		),
		'example' => array(
			'attributes' => array(
				
			)
		),
		'editorScript' => 'file:./index.js',
		'style' => 'file:./style-index.css',
		'viewScriptModule' => 'file:./view.js',
		'render' => 'file:./render.php'
	),
	'google-rating' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/google-rating',
		'version' => '0.1.0',
		'title' => 'Google rating',
		'category' => 'agent-directory',
		'icon' => 'star-filled',
		'description' => 'Shows this agent\'s star rating and number of Google reviews. Agents without a Google Business Profile rating show nothing, so it\'s safe to add to any profile. Sample data in this demo.',
		'keywords' => array(
			'reviews',
			'stars',
			'google',
			'rating'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'showCount' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'usesContext' => array(
			'postId',
			'postType'
		),
		'example' => array(
			
		),
		'supports' => array(
			'html' => false,
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'styles' => array(
			array(
				'name' => 'badge',
				'label' => 'Badge',
				'isDefault' => true
			),
			array(
				'name' => 'plain',
				'label' => 'Plain'
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	),
	'job-openings' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/job-openings',
		'version' => '0.1.0',
		'title' => 'Job openings',
		'category' => 'agent-directory',
		'icon' => 'businessperson',
		'description' => 'Lists the jobs open today, straight from the HR system\'s job feed, each linking to its page there to apply. Choose a department and how many to show; jobs are added and closed in the HR system.',
		'keywords' => array(
			'careers',
			'jobs',
			'hiring',
			'openings',
			'employment'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'heading' => array(
				'type' => 'string',
				'default' => 'Open jobs'
			),
			'department' => array(
				'type' => 'string',
				'default' => ''
			),
			'maxJobs' => array(
				'type' => 'number',
				'default' => 10
			),
			'showFilter' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'supports' => array(
			'html' => false,
			'anchor' => true,
			'align' => array(
				'wide'
			),
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	),
	'office-map' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/office-map',
		'version' => '0.1.0',
		'title' => 'Office map',
		'category' => 'agent-directory',
		'icon' => 'location-alt',
		'description' => 'Shows where this agent\'s offices are, with addresses, phone, hours and directions, from the agent system. The map is drawn on the page, so it loads nothing from other sites.',
		'keywords' => array(
			'map',
			'location',
			'address',
			'directions',
			'office'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'heading' => array(
				'type' => 'string',
				'default' => ''
			),
			'offices' => array(
				'type' => 'string',
				'enum' => array(
					'all',
					'primary'
				),
				'default' => 'all'
			),
			'showHours' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'usesContext' => array(
			'postId',
			'postType'
		),
		'supports' => array(
			'html' => false,
			'anchor' => true,
			'align' => array(
				'wide'
			),
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	),
	'promotion' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/promotion',
		'version' => '0.1.0',
		'title' => 'Promotion callout',
		'category' => 'agent-directory',
		'icon' => 'megaphone',
		'description' => 'Spotlight a promotion, an event or a job opening. Pick a starting design, write it in your own words, and set an end date so it hides itself when it\'s over.',
		'keywords' => array(
			'promotion',
			'event',
			'hiring',
			'careers',
			'offer',
			'callout'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'kind' => array(
				'type' => 'string',
				'enum' => array(
					'promotion',
					'hiring',
					'event'
				),
				'default' => 'promotion'
			),
			'label' => array(
				'type' => 'string',
				'default' => ''
			),
			'endDate' => array(
				'type' => 'string',
				'default' => ''
			),
			'showEndDate' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'supports' => array(
			'html' => false,
			'anchor' => true,
			'align' => array(
				'wide'
			),
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'styles' => array(
			array(
				'name' => 'highlight',
				'label' => 'Highlight',
				'isDefault' => true
			),
			array(
				'name' => 'bold',
				'label' => 'Bold'
			),
			array(
				'name' => 'quiet',
				'label' => 'Quiet'
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	),
	'quote-button' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/quote-button',
		'version' => '0.1.0',
		'title' => 'Get a quote button',
		'category' => 'agent-directory',
		'icon' => 'button',
		'description' => 'A button to the Get a quote page. On an agent\'s profile it carries that agent\'s ID, and any campaign tags in the page address, so the request is credited to the agent and the campaign.',
		'keywords' => array(
			'quote',
			'lead',
			'call to action',
			'cta',
			'button'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'text' => array(
				'type' => 'string',
				'default' => 'Get a quote'
			),
			'line' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'usesContext' => array(
			'postId',
			'postType'
		),
		'example' => array(
			'attributes' => array(
				'text' => 'Get a quote'
			)
		),
		'supports' => array(
			'html' => false,
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'styles' => array(
			array(
				'name' => 'fill',
				'label' => 'Fill',
				'isDefault' => true
			),
			array(
				'name' => 'outline',
				'label' => 'Outline'
			)
		),
		'editorScript' => 'file:./index.js',
		'style' => array(
			'wp-block-button',
			'file:./style-index.css'
		),
		'viewScriptModule' => 'file:./view.js',
		'render' => 'file:./render.php'
	),
	'quote-form' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/quote-form',
		'version' => '0.1.0',
		'title' => 'Quote request form',
		'category' => 'agent-directory',
		'icon' => 'feedback',
		'description' => 'A short, three-step quote request: coverage and ZIP code, contact details, then review and consent. Requests go to the lead service and to the right agent. Nothing is saved in WordPress.',
		'keywords' => array(
			'quote',
			'form',
			'lead',
			'contact'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'lines' => array(
				'type' => 'array',
				'items' => array(
					'type' => 'string'
				),
				'default' => array(
					
				)
			),
			'showPayload' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'example' => array(
			
		),
		'supports' => array(
			'html' => false,
			'anchor' => true,
			'multiple' => false,
			'interactivity' => true,
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'viewScriptModule' => 'file:./view.js',
		'render' => 'file:./render.php'
	),
	'team' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/team',
		'version' => '0.1.0',
		'title' => 'Our team',
		'category' => 'agent-directory',
		'icon' => 'groups',
		'description' => 'Introduce the people in this agency: a card for each person with their name, role, phone and portrait. Up to 10 people.',
		'keywords' => array(
			'staff',
			'people',
			'team',
			'employees'
		),
		'textdomain' => 'agent-directory',
		'attributes' => array(
			'heading' => array(
				'type' => 'string',
				'default' => 'Our team'
			),
			'intro' => array(
				'type' => 'string',
				'default' => ''
			),
			'showPhones' => array(
				'type' => 'boolean',
				'default' => true
			)
		),
		'providesContext' => array(
			'agent-directory/showPhones' => 'showPhones'
		),
		'allowedBlocks' => array(
			'agent-directory/team-member'
		),
		'example' => array(
			'attributes' => array(
				'heading' => 'Our team'
			),
			'innerBlocks' => array(
				array(
					'name' => 'agent-directory/team-member',
					'attributes' => array(
						'name' => 'Kari Lund',
						'role' => 'Office manager',
						'phone' => '701-555-0177'
					)
				),
				array(
					'name' => 'agent-directory/team-member',
					'attributes' => array(
						'name' => 'Tom Ostby',
						'role' => 'Customer service',
						'phone' => '701-555-0178'
					)
				)
			)
		),
		'supports' => array(
			'html' => false,
			'anchor' => true,
			'align' => array(
				'wide'
			),
			'spacing' => array(
				'margin' => array(
					'top',
					'bottom'
				)
			)
		),
		'styles' => array(
			array(
				'name' => 'round',
				'label' => 'Round portraits',
				'isDefault' => true
			),
			array(
				'name' => 'square',
				'label' => 'Square portraits'
			)
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	),
	'team-member' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'agent-directory/team-member',
		'version' => '0.1.0',
		'title' => 'Team member',
		'category' => 'agent-directory',
		'icon' => 'id',
		'description' => 'One person on the team: name, role, phone and an optional portrait. Without a portrait, their initials are shown.',
		'textdomain' => 'agent-directory',
		'parent' => array(
			'agent-directory/team'
		),
		'attributes' => array(
			'name' => array(
				'type' => 'string',
				'default' => ''
			),
			'role' => array(
				'type' => 'string',
				'default' => ''
			),
			'phone' => array(
				'type' => 'string',
				'default' => ''
			),
			'mediaId' => array(
				'type' => 'number',
				'default' => 0
			),
			'mediaUrl' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'usesContext' => array(
			'agent-directory/showPhones'
		),
		'supports' => array(
			'html' => false,
			'reusable' => false
		),
		'editorScript' => 'file:./index.js',
		'style' => 'file:./style-index.css',
		'render' => 'file:./render.php'
	)
);
