<?php
/**
 * Title: Affiliation disclosure
 * Slug: lark-ridge/affiliation-disclosure
 * Inserter: no
 * Description: Wording required on every page. It's a synced pattern: edit it once in Appearance > Editor > Patterns, under Disclosures, and every page changes.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;

/*
 * The footer's slot for the Affiliation disclosure synced pattern, whose ID
 * differs on every site (see affiliation_disclosure_id() in functions.php).
 * Hidden from the inserter: to place the disclosure on a page, editors insert
 * the synced pattern itself, from Disclosures. Core copies this title and
 * description onto the placed reference, so they're written for editors.
 * Prints nothing until `wp agents setup-pages` has created the pattern.
 */
$lark_ridge_disclosure = \LarkRidge\affiliation_disclosure_id();
if ( $lark_ridge_disclosure ) {
	echo '<!-- wp:block {"ref":' . (int) $lark_ridge_disclosure . '} /-->';
}
