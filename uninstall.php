<?php
/**
 * Fired when ReAtrium is uninstalled (deleted) from WordPress Admin.
 *
 * Removes plugin options, transients, and the self-contained embeddings table.
 * Internal CPT posts (announcements, handbook SOPs, requests) are intentionally
 * preserved in wp_posts unless an administrator explicitly deletes them.
 *
 * @package ReAtrium
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Drop the self-contained MySQL embeddings table.
$table = $wpdb->prefix . 'reatrium_embeddings';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );

// Remove ReAtrium options.
$options = [
	'reatrium_version',
	'reatrium_db_version',
	'reatrium_company_name',
	'reatrium_departments',
	'reatrium_modules',
	'reatrium_allowed_roles',
	'reatrium_setup_completed',
	'reatrium_accent_color',
	'reatrium_logo_url',
	'reatrium_default_theme',
	'reatrium_allow_user_theme',
	'reatrium_override_preset_accent',
	'reatrium_custom_portal_css',
];

foreach ( $options as $option ) {
	delete_option( $option );
}

delete_transient( 'reatrium_aigis_agents_synced' );
flush_rewrite_rules();
