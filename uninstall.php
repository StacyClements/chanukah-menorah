<?php
/**
 * Remove the plugin's single option on uninstall.
 *
 * @package ChanukahMenorah
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cmnr_settings' );
