<?php
/**
 * Uninstall cleanup: removes every option this plugin created, but only if
 * the admin has opted in via "Delete all plugin data on uninstall". Off by
 * default, so simply deleting the plugin (e.g. to test a conflict) does not
 * silently wipe its configuration; reinstalling brings it all back.
 *
 * @package Pragma_Mercury_Pardot_Auto_Height
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! get_option( 'pragma_mercury_delete_data_on_uninstall', false ) ) {
	return;
}

delete_option( 'pragma_mercury_enabled' );
delete_option( 'pragma_mercury_pardot_origin' );
delete_option( 'pragma_mercury_height_buffer' );
delete_option( 'pragma_mercury_code_confirmed' );
delete_option( 'pragma_mercury_debug_enabled' );
delete_option( 'pragma_mercury_delete_data_on_uninstall' );
