<?php
// This file is generated. Do not modify it manually.
return array(
	'picker' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'section-sets/picker',
		'version' => '0.1.0',
		'title' => 'Add a section',
		'category' => 'design',
		'icon' => 'insert',
		'description' => 'Shows the sections in one set, such as Profile sections, so you can add one with a click. It shows only in the editor, never on the live page.',
		'keywords' => array(
			'section',
			'pattern',
			'add',
			'set'
		),
		'textdomain' => 'section-sets',
		'attributes' => array(
			'category' => array(
				'type' => 'string',
				'default' => ''
			)
		),
		'supports' => array(
			'html' => false,
			'multiple' => false,
			'reusable' => false
		),
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css'
	)
);
