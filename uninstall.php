<?php
/**
 * Removes everything Gyftup Shop saved, when the plugin is deleted.
 *
 * @package GyftupShop
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$gyftup_shop_options = array( 'gyftup_shop_settings', 'gyftup_shop_connection', 'gyftup_shop_status', 'gyftup_shop_php' );

$gyftup_shop_clean = static function () use ( $gyftup_shop_options ): void {
	foreach ( $gyftup_shop_options as $name ) {
		delete_option( $name );
	}
	delete_transient( 'gyftup_shop_php_asked' );
	wp_clear_scheduled_hook( 'gyftup_shop_sync' );
};

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $gyftup_shop_site ) {
		switch_to_blog( (int) $gyftup_shop_site );
		$gyftup_shop_clean();
		restore_current_blog();
	}
} else {
	$gyftup_shop_clean();
}
