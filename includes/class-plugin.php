<?php
/**
 * Starts the plugin and holds the few values every part shares.
 *
 * @package GyftupShop
 */

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public const OPTION_SETTINGS   = 'gyftup_shop_settings';
	public const OPTION_CONNECTION = 'gyftup_shop_connection';
	public const CRON_SYNC         = 'gyftup_shop_sync';

	public static function boot(): void {
		add_action( 'init', array( self::class, 'init' ) );
		add_action( self::CRON_SYNC, array( Connection::class, 'sync' ) );
		Settings::hooks();
		Render::hooks();
		Connection::hooks();
	}

	public static function init(): void {
		Render::register();
	}

	/**
	 * Where the shop lives. A developer can point a test site at a test copy of Gyftup with
	 * define( 'GYFTUP_SHOP_ORIGIN', 'https://...' ) in wp-config.php.
	 */
	public static function origin(): string {
		$origin = defined( 'GYFTUP_SHOP_ORIGIN' ) ? (string) constant( 'GYFTUP_SHOP_ORIGIN' ) : 'https://gyftup.com';
		return untrailingslashit( esc_url_raw( $origin ) );
	}

	/** @return array<string,mixed> */
	public static function settings(): array {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), Look::defaults() + array( 'basket' => 'both', 'corner' => 'right', 'lift' => '0' ) );
	}

	/** @return array<string,mixed> */
	public static function connection(): array {
		$saved = get_option( self::OPTION_CONNECTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/** Where the basket shows: both (in the shop and floating), float (floating only) or shop (in the shop only). */
	public static function basket_mode(): string {
		$v = (string) self::settings()['basket'];
		$v = '1' === $v ? 'both' : ( '0' === $v ? 'shop' : $v );
		return in_array( $v, array( 'both', 'float', 'shop' ), true ) ? $v : 'both';
	}

	public static function key(): string {
		$key = (string) ( self::connection()['key'] ?? '' );
		return preg_match( '/^pk_shop_[a-f0-9]{24}$/', $key ) ? $key : '';
	}

	public static function activate(): void {
		if ( ! wp_next_scheduled( self::CRON_SYNC ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', self::CRON_SYNC );
		}
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_SYNC );
	}
}
