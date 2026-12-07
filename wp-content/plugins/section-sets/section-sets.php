<?php
/**
 * Plugin Name:       Section Sets
 * Description:       An editor-only "Add a section" box that offers the patterns in one pattern category, one click each, plus Previous and Next buttons that swap a placed section for its neighbor in the set. A set is a core pattern category: code adds patterns by their Categories header, and a content manager adds one by picking the category in Site Editor > Patterns.
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Clockwork
 * License:           GPL-2.0-or-later
 * Text Domain:       section-sets
 *
 * @package SectionSets
 */

namespace SectionSets;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;
const DIR     = __DIR__;

require_once DIR . '/includes/Sets.php';

Sets::register();
