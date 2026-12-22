<?php
/**
 * Provides PHP version information for the Gyftup Shop settings page.
 *
 * The list of patched releases comes from Gyftup, so a new PHP security release reaches every copy of the plugin
 * without an update. The plugin carries a copy of the list for when Gyftup cannot be reached.
 *
 * @package GyftupShop
 */

declare(strict_types=1);

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Php_Check {

	public const OPTION = 'gyftup_shop_php';

	/** The list as it was when this version of the plugin was made. */
	private const BUNDLED = array(
		'min_branch' => '8.3',
		'patched'    => array(
			'8.3' => '8.3.37',
			'8.4' => '8.4.28',
			'8.5' => '8.5.13',
		),
	);

	/** @param array<string,mixed> $list */
	public static function remember( array $list ): void {
		$clean = array( 'min_branch' => '', 'patched' => array(), 'saved' => time() );
		if ( preg_match( '/^\d+\.\d+$/', (string) ( $list['min_branch'] ?? '' ) ) ) {
			$clean['min_branch'] = (string) $list['min_branch'];
		}
		foreach ( (array) ( $list['patched'] ?? array() ) as $branch => $release ) {
			if ( preg_match( '/^\d+\.\d+$/', (string) $branch ) && preg_match( '/^\d+\.\d+\.\d+$/', (string) $release ) ) {
				$clean['patched'][ (string) $branch ] = (string) $release;
			}
		}
		if ( '' !== $clean['min_branch'] && array() !== $clean['patched'] ) {
			update_option( self::OPTION, $clean, false );
		}
	}

	/** @return array{min_branch:string,patched:array<string,string>} */
	public static function patched_list(): array {
		$saved = get_option( self::OPTION, array() );
		$connected = '' !== Plugin::key();
		if ( $connected && ( ! is_array( $saved ) || empty( $saved['patched'] ) || ( time() - (int) ( $saved['saved'] ?? 0 ) ) > 2 * DAY_IN_SECONDS ) ) {
			if ( ! get_transient( 'gyftup_shop_php_asked' ) ) {
				set_transient( 'gyftup_shop_php_asked', 1, 12 * HOUR_IN_SECONDS );
				$res  = wp_remote_get( Plugin::origin() . '/api/wordpress/php', array( 'timeout' => 5, 'redirection' => 0 ) );
				$data = is_wp_error( $res ) ? null : json_decode( (string) wp_remote_retrieve_body( $res ), true );
				if ( is_array( $data ) && isset( $data['php'] ) && is_array( $data['php'] ) ) {
					self::remember( $data['php'] );
					$saved = get_option( self::OPTION, array() );
				}
			}
		}
		return is_array( $saved ) && ! empty( $saved['patched'] ) ? $saved + self::BUNDLED : self::BUNDLED;
	}

	/**
	 * What this site's PHP needs, if anything.
	 *
	 * @return array{state:string,version:string,fixed:string}
	 */
	public static function verdict( string $version = PHP_VERSION ): array {
		$list   = self::patched_list();
		$branch = implode( '.', array_slice( explode( '.', $version ), 0, 2 ) );
		$clean  = (string) preg_replace( '/[^0-9.].*$/', '', $version );
		if ( version_compare( $branch, $list['min_branch'], '<' ) ) {
			return array( 'state' => 'unsupported', 'version' => $version, 'fixed' => $list['min_branch'] );
		}
		$fixed = (string) ( $list['patched'][ $branch ] ?? '' );
		if ( '' !== $fixed && version_compare( $clean, $fixed, '<' ) ) {
			return array( 'state' => 'unpatched', 'version' => $version, 'fixed' => $fixed );
		}
		return array( 'state' => 'ok', 'version' => $version, 'fixed' => '' );
	}

	/** Version information for the plugin's own settings page. */
	public static function description(): string {
		$v = self::verdict();
		if ( 'ok' === $v['state'] ) {
			/* translators: %s: PHP version installed on the site. */
			return sprintf( __( 'This site runs PHP %s.', 'gyftup-shop' ), $v['version'] );
		}
		/* translators: 1: installed PHP version, 2: recommended PHP version. */
		return sprintf( __( 'This site runs PHP %1$s. Ask your hosting provider about updating to PHP %2$s or later.', 'gyftup-shop' ), $v['version'], $v['fixed'] );
	}
}
