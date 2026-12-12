<?php

/*
Plugin Name: WP.Kit
Plugin URI:  https://wordpress.org
Description: WP Tools and Security Kit
Author: Richard Zack
Version: 1.0.4
Author URI: https://wordpress.org
*/

defined('ABSPATH') || exit;

require_once __DIR__ . '/security.inc.php';
require_once __DIR__ . '/seo.inc.php';
require_once __DIR__ . '/tools.inc.php';
require_once __DIR__ . '/ux.inc.php';

/**
 * Dependents can: add_action('wptk/ready', fn() => { ... });
 */
add_action('plugins_loaded', function () {
    do_action('wptk/ready');
});


/**
 * Check whether this is a brand-new WordPress install.
 *
 * WordPress sets the fresh_site option at install and clears it once content is
 * published or the site is customized. As a second check, make sure there are no
 * posts or pages beyond the three that WordPress creates itself.
 *
 * @since 1.0.4
 * @package WP.Kit
 *
 * @return bool True only on a new, unused install.
 */
function wptk_is_fresh_install()
{
	global $wpdb;

	if (!get_option('fresh_site'))
		return false;

	$others = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE ID > 3 AND post_type IN ('post','page') AND post_status <> 'auto-draft'");

	// null means the query failed, so don't assume the site is new
	return $others !== null && (int) $others === 0;
}


// Activation logic. Setup steps only run once, and only on a new WordPress install.
function wptk_on_activate() 
{
	if (get_option('wptk_installed'))
		return;

	// Check before saving anything, then record it so later activations never run setup
	$fresh = wptk_is_fresh_install();
	update_option('wptk_installed', time());
	error_log('WP.Kit activated on ' . date('Y-m-d H:i:s') . ($fresh ? ' (new install, running setup)' : ' (existing site, setup skipped)'));

	if ($fresh)
		wptk_activation_steps();
}
register_activation_hook(__FILE__, 'wptk_on_activate');


// First-install setup. Deletes default content, so only call this on a new install.
function wptk_activation_steps()
{
	// Delete the Hello Dolly plugin
	if (file_exists(WP_PLUGIN_DIR . '/hello.php'))
	{
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		delete_plugins(array('hello.php'));
	}

	// Delete the "Hello World" post (and its comment), the "Sample Page" and "Privacy Page", unless they were edited
	foreach (array(1, 2, 3) as $id)
	{
		$post = get_post($id);
		if ($post && $post->post_modified_gmt === $post->post_date_gmt)
			wp_delete_post($id, true);
	}

	// Set some basic security and configuration settings
	update_option('default_ping_status','closed');
	update_option('default_pingback_flag',0);
	update_option('comment_max_links',1);
	update_option('blog_public',0);
}
