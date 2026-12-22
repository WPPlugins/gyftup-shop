<?php
/**
 * The link between this website and the owner's Gyftup shop.
 *
 * Connecting: the owner presses Connect, approves this website while signed in on Gyftup, and comes back here with a
 * one-time code. This website swaps the code, server to server, for the shop's public key and its own site secret.
 * The secret only lets this website keep its list of shop pages up to date and read the shop's status.
 *
 * @package GyftupShop
 */

declare(strict_types=1);

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Connection {

	public const OPTION_STATUS = 'gyftup_shop_status';

	public static function hooks(): void {
		add_action( 'admin_post_gyftup_shop_connect', array( self::class, 'start' ) );
		add_action( 'admin_post_gyftup_shop_disconnect', array( self::class, 'disconnect' ) );
		add_action( 'admin_post_gyftup_shop_refresh', array( self::class, 'refresh' ) );
		add_action( 'wp_ajax_gyftup_shop_begin', array( self::class, 'begin' ) );
		add_action( 'wp_ajax_gyftup_shop_wait', array( self::class, 'wait' ) );
		add_action( 'save_post', array( self::class, 'post_saved' ), 20, 2 );
	}

	public static function settings_url(): string {
		return admin_url( 'admin.php?page=gyftup-shop' );
	}

	/** Store the action result for this administrator only. Keep it out of bookmarks and browser history. */
	private static function result_url( string $result ): string {
		set_transient( 'gyftup_shop_result_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
		return self::settings_url();
	}

	public static function take_result(): string {
		$key    = 'gyftup_shop_result_' . get_current_user_id();
		$result = get_transient( $key );
		if ( false !== $result ) {
			delete_transient( $key );
		}
		return is_string( $result ) ? $result : '';
	}

	private static function approve_url( bool $wait ): string {
		$state = wp_generate_password( 32, false, false );
		set_transient( 'gyftup_shop_state_' . get_current_user_id(), $state, 15 * MINUTE_IN_SECONDS );
		$args = array(
			'site'  => rawurlencode( home_url( '/' ) ),
			'back'  => rawurlencode( self::settings_url() ),
			'state' => $state,
		);
		if ( $wait ) {
			$args['wait'] = '1';
		}
		return add_query_arg( $args, Plugin::origin() . '/biz/website-shop/wordpress' );
	}

	public static function start(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'gyftup-shop' ), 403 );
		}
		check_admin_referer( 'gyftup_shop_connect' );
		wp_redirect( self::approve_url( false ) ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Gyftup itself, a fixed address.
		exit;
	}

	public static function begin(): void {
		check_ajax_referer( 'gyftup_shop_connect' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_send_json_success( array( 'url' => self::approve_url( true ) ) );
	}

	public static function wait(): void {
		check_ajax_referer( 'gyftup_shop_connect' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$state = (string) get_transient( 'gyftup_shop_state_' . get_current_user_id() );
		if ( '' === $state ) {
			wp_send_json_error( array( 'url' => self::result_url( 'expired' ) ) );
		}
		$reply = self::call( 'collect', array( 'state' => $state, 'site' => home_url( '/' ) ) );
		// A temporary failure is not a rejection. Keep the approval valid for the next poll.
		if ( empty( $reply['ok'] ) && empty( $reply['waiting'] ) && empty( $reply['error'] ) ) {
			wp_send_json_error( array( 'retry' => true ) );
		}
		if ( ! empty( $reply['waiting'] ) ) {
			wp_send_json_success( array( 'waiting' => true ) );
		}
		delete_transient( 'gyftup_shop_state_' . get_current_user_id() );
		if ( ! self::save( $reply ) ) {
			wp_send_json_error( array( 'url' => self::result_url( 'expired' ) ) );
		}
		wp_send_json_success( array( 'url' => self::result_url( 'connected' ) ) );
	}

	private static function save( array $reply ): bool {
		if ( empty( $reply['ok'] ) || ! preg_match( '/^pk_shop_[a-f0-9]{24}$/', (string) ( $reply['key'] ?? '' ) ) || ! preg_match( '/^gwp_[a-f0-9]{48}$/', (string) ( $reply['token'] ?? '' ) ) ) {
			return false;
		}
		update_option(
			Plugin::OPTION_CONNECTION,
			array(
				'key'          => (string) $reply['key'],
				'token'        => (string) $reply['token'],
				'connected_at' => time(),
			),
			true
		);
		self::sync();
		return '' !== Plugin::key();
	}

	/** Back from Gyftup with a one-time code. */
	public static function finish(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the state value below is this flow's nonce.
		if ( ! isset( $_GET['page'], $_GET['gyftup_code'], $_GET['gyftup_state'] ) || 'gyftup-shop' !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$code  = sanitize_text_field( wp_unslash( $_GET['gyftup_code'] ) );
		$state = sanitize_text_field( wp_unslash( $_GET['gyftup_state'] ) );
		// phpcs:enable
		$expected = (string) get_transient( 'gyftup_shop_state_' . get_current_user_id() );
		if ( '' === $expected || ! hash_equals( $expected, $state ) || ! preg_match( '/^[a-f0-9]{40}$/', $code ) ) {
			wp_safe_redirect( self::result_url( 'expired' ) );
			exit;
		}
		delete_transient( 'gyftup_shop_state_' . get_current_user_id() );
		$reply = self::call( 'exchange', array( 'code' => $code, 'site' => home_url( '/' ) ) );
		if ( ! self::save( $reply ) ) {
			wp_safe_redirect( self::result_url( 'expired' ) );
			exit;
		}
		wp_safe_redirect( self::result_url( 'connected' ) );
		exit;
	}

	public static function disconnect(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'gyftup-shop' ), 403 );
		}
		check_admin_referer( 'gyftup_shop_disconnect' );
		self::call( 'disconnect', array() );
		self::forget();
		wp_safe_redirect( self::result_url( 'disconnected' ) );
		exit;
	}

	public static function refresh(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'gyftup-shop' ), 403 );
		}
		check_admin_referer( 'gyftup_shop_refresh' );
		self::sync();
		if ( '' === Plugin::key() ) {
			wp_safe_redirect( self::result_url( 'disconnected' ) );
		} else {
			// When unreachable the connection card already explains the problem.
			wp_safe_redirect( ! empty( self::status()['reachable'] ) ? self::result_url( 'refreshed' ) : self::settings_url() );
		}
		exit;
	}

	public static function forget(): void {
		delete_option( Plugin::OPTION_CONNECTION );
		delete_option( self::OPTION_STATUS );
	}

	/** A page that shows the shop was saved: bring the list of shop pages up to date shortly. */
	public static function post_saved( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || '' === Plugin::key() ) {
			return;
		}
		$listed = in_array( get_permalink( $post ), (array) ( self::status()['wp_pages'] ?? array() ), true );
		if ( ( $listed || Render::shows_shop( (string) $post->post_content ) ) && ! has_action( 'shutdown', array( self::class, 'sync' ) ) ) {
			// Once, at the end of this save, so a new shop page is allowed on Gyftup before anyone opens it.
			add_action( 'shutdown', array( self::class, 'sync' ) );
		}
	}

	/** Tell Gyftup which published pages show the shop, and keep the shop's status for the settings page. */
	public static function sync(): void {
		if ( '' === Plugin::key() ) {
			return;
		}
		$pages = self::shop_pages();
		$reply = self::call(
			'sync',
			array(
				'pages'  => $pages,
				'plugin' => GYFTUP_SHOP_VERSION,
				'wp'     => get_bloginfo( 'version' ),
				'php'    => PHP_VERSION,
			)
		);
		if ( isset( $reply['error'] ) && 'disconnected' === $reply['error'] ) {
			self::forget();
			return;
		}
		if ( empty( $reply['ok'] ) ) {
			$status              = self::status();
			$status['reachable'] = false;
			update_option( self::OPTION_STATUS, $status, false );
			return;
		}
		$reply['wp_pages']  = $pages;
		$reply['reachable'] = true;
		$reply['checked']   = time();
		if ( isset( $reply['php'] ) && is_array( $reply['php'] ) ) {
			Php_Check::remember( $reply['php'] );
		}
		unset( $reply['php'], $reply['ok'] );
		// The key can change on Gyftup ("Make a new key"). Follow it so the shop keeps working.
		if ( isset( $reply['key'] ) && preg_match( '/^pk_shop_[a-f0-9]{24}$/', (string) $reply['key'] ) && $reply['key'] !== Plugin::key() ) {
			$conn        = Plugin::connection();
			$conn['key'] = (string) $reply['key'];
			update_option( Plugin::OPTION_CONNECTION, $conn, true );
		}
		update_option( self::OPTION_STATUS, $reply, false );
	}

	/** @return array<string,mixed> */
	public static function status(): array {
		$s = get_option( self::OPTION_STATUS, array() );
		return is_array( $s ) ? $s : array();
	}

	/**
	 * Published pages and posts that show the shop, most recent first, up to the five Gyftup allows.
	 *
	 * @return list<string>
	 */
	public static function shop_pages(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a narrow read of published content, run on save and twice a day.
		$ids  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision','nav_menu_item','wp_template','wp_template_part') AND (post_content LIKE %s OR post_content LIKE %s) ORDER BY post_modified_gmt DESC LIMIT 20",
				'%' . $wpdb->esc_like( '<!-- wp:gyftup/shop' ) . '%',
				'%' . $wpdb->esc_like( '[gyftup_shop' ) . '%'
			)
		);
		$urls = array();
		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );
			if ( $post && is_post_publicly_viewable( $post ) ) {
				$urls[] = (string) get_permalink( $post );
			}
			if ( count( $urls ) >= 4 ) {
				break;
			}
		}
		return array_values( array_unique( $urls ) );
	}

	/**
	 * One call to Gyftup, server to server.
	 *
	 * @param array<string,mixed> $body
	 * @return array<string,mixed>
	 */
	public static function call( string $what, array $body ): array {
		$headers = array( 'Content-Type' => 'application/json' );
		$token   = (string) ( Plugin::connection()['token'] ?? '' );
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}
		$res = wp_remote_post(
			Plugin::origin() . '/api/wordpress/' . $what,
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'headers'     => $headers,
				'body'        => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return array( 'ok' => false );
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return is_array( $data ) ? $data : array( 'ok' => false );
	}
}
