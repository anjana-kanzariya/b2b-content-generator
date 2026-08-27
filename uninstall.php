<?php
/**
 * Fired when the plugin is uninstalled. Removes all plugin data.
 *
 * @package B2B_Content_Generator
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'b2bcg_settings' );
