<?php
/**
 * Plugin Name:       Gyftup Shop
 * Plugin URI:        https://gyftup.com/store
 * Description:       Show your Gyftup shop on any page of your website. Customers browse and fill their basket on your page, pay securely, then come back to your page.
 * Version:           1.0.6
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * Author:            Gyftup
 * Author URI:        https://gyftup.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gyftup-shop
 * Domain Path:       /languages
 *
 * @package GyftupShop
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'GYFTUP_SHOP_VERSION', '1.0.6' );
define( 'GYFTUP_SHOP_FILE', __FILE__ );
define( 'GYFTUP_SHOP_DIR', plugin_dir_path( __FILE__ ) );
define( 'GYFTUP_SHOP_URL', plugin_dir_url( __FILE__ ) );
define( 'GYFTUP_SHOP_MIN_PHP', '8.3' );

if ( version_compare( PHP_VERSION, GYFTUP_SHOP_MIN_PHP, '<' ) ) {
	// WordPress checks Requires PHP at activation. If a host later downgrades PHP,
	// keep the explanation in this plugin's own row without posting a dashboard alert.
	$gyftup_shop_requirement = static function ( $links ) {
		/* translators: %s: minimum PHP version required by the plugin. */
		$links[] = esc_html( sprintf( __( 'Shop paused. Requires PHP %s or later.', 'gyftup-shop' ), GYFTUP_SHOP_MIN_PHP ) );
		return $links;
	};
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), $gyftup_shop_requirement );
	add_filter( 'network_admin_plugin_action_links_' . plugin_basename( __FILE__ ), $gyftup_shop_requirement );
	return;
}

require_once GYFTUP_SHOP_DIR . 'includes/class-plugin.php';
require_once GYFTUP_SHOP_DIR . 'includes/class-connection.php';
require_once GYFTUP_SHOP_DIR . 'includes/class-look.php';
require_once GYFTUP_SHOP_DIR . 'includes/class-render.php';
require_once GYFTUP_SHOP_DIR . 'includes/class-php-check.php';
require_once GYFTUP_SHOP_DIR . 'includes/class-settings.php';

register_activation_hook( __FILE__, array( \GyftupShop\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \GyftupShop\Plugin::class, 'deactivate' ) );

\GyftupShop\Plugin::boot();
