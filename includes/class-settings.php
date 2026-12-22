<?php
/**
 * The Gyftup Shop page in the WordPress dashboard: connect, see the shop's status, and set the site-wide look.
 *
 * @package GyftupShop
 */

declare(strict_types=1);

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public static function hooks(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GYFTUP_SHOP_FILE ), array( self::class, 'links' ) );
	}

	public static function menu(): void {
		$hook = add_menu_page(
			__( 'Gyftup Shop', 'gyftup-shop' ),
			__( 'Gyftup Shop', 'gyftup-shop' ),
			'manage_options',
			'gyftup-shop',
			array( self::class, 'page' ),
			'dashicons-cart',
			58
		);
		add_action( 'load-' . $hook, array( Connection::class, 'finish' ) );
	}

	/** @param list<string> $links */
	public static function links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( Connection::settings_url() ) . '">' . esc_html__( 'Settings', 'gyftup-shop' ) . '</a>' );
		return $links;
	}

	public static function register(): void {
		register_setting(
			'gyftup_shop',
			Plugin::OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * @param mixed $in
	 * @return array<string,string>
	 */
	public static function sanitize( $in ): array {
		$in            = is_array( $in ) ? $in : array();
		$out           = Look::clean( $in );
		$out['basket'] = in_array( (string) ( $in['basket'] ?? '' ), array( 'both', 'float', 'shop' ), true ) ? (string) $in['basket'] : 'both';
		$out['corner'] = 'left' === ( $in['corner'] ?? '' ) ? 'left' : 'right';
		$lift          = absint( $in['lift'] ?? 0 );
		$out['lift']   = (string) min( 240, $lift );
		return $out;
	}

	public static function assets( string $hook ): void {
		if ( 'toplevel_page_gyftup-shop' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'gyftup-shop-admin', GYFTUP_SHOP_URL . 'assets/admin.css', array(), GYFTUP_SHOP_VERSION );
		wp_enqueue_script( 'gyftup-shop-admin', GYFTUP_SHOP_URL . 'assets/admin.js', array( 'wp-color-picker' ), GYFTUP_SHOP_VERSION, true );
		wp_localize_script(
			'gyftup-shop-admin',
			'gyftupShopAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'waiting' => __( 'Approve this website in the Gyftup tab. This page finishes by itself.', 'gyftup-shop' ),
				'again'   => __( 'Open Gyftup again', 'gyftup-shop' ),
				'open'    => __( 'Open Gyftup to approve', 'gyftup-shop' ),
				'expired' => __( 'Approval timed out. Press Connect to Gyftup to try again.', 'gyftup-shop' ),
				'failed'  => __( 'Gyftup could not be reached. Check your connection and press Connect to Gyftup again.', 'gyftup-shop' ),
			)
		);
	}

	private static function notice(): string {
		$which = Connection::take_result();
		$all   = array(
			'connected'    => array( 'success', __( 'Connected. Add the Gyftup Shop block to any page to show your shop.', 'gyftup-shop' ) ),
			'disconnected' => array( 'success', __( 'Disconnected. Your shop no longer shows on this website.', 'gyftup-shop' ) ),
			'refreshed'    => array( 'success', __( 'Status updated.', 'gyftup-shop' ) ),
			'expired'      => array( 'error', __( 'That connection did not finish in time. Press Connect to Gyftup again.', 'gyftup-shop' ) ),
		);
		if ( ! isset( $all[ $which ] ) ) {
			return '';
		}
		return '<div class="notice notice-' . esc_attr( $all[ $which ][0] ) . ' inline is-dismissible"><p>' . esc_html( $all[ $which ][1] ) . '</p></div>';
	}

	private static function action_button( string $action, string $label, string $class = 'button' ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="gyftup-admin__inline">'
			. wp_nonce_field( $action, '_wpnonce', true, false )
			. '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
			. '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/** A page's title where WordPress knows it, otherwise its address. */
	private static function page_name( string $url ): string {
		$id = url_to_postid( $url );
		if ( $id > 0 ) {
			return get_the_title( $id );
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		return '' === $path || '/' === $path ? __( 'Home page', 'gyftup-shop' ) : $path;
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$key       = Plugin::key();
		$status    = Connection::status();
		$settings  = Plugin::settings();
		$connected = '' !== $key;
		$opt       = Plugin::OPTION_SETTINGS;
		echo '<div class="wrap gyftup-admin">';
		echo '<div class="gyftup-admin__head"><img src="' . esc_url( GYFTUP_SHOP_URL . 'assets/gyftup-logo.svg' ) . '" alt="" width="52" height="40"><h1>' . esc_html__( 'Gyftup Shop', 'gyftup-shop' ) . '</h1>';
		echo $connected ? '<span class="gyftup-admin__pill is-live">' . esc_html__( 'Connected', 'gyftup-shop' ) . '</span>' : '<span class="gyftup-admin__pill is-off">' . esc_html__( 'Not connected', 'gyftup-shop' ) . '</span>';
		echo '</div>';
		echo wp_kses_post( self::notice() );

		echo '<div class="gyftup-admin__grid">';

		// The connection.
		echo '<section class="gyftup-admin__card">';
		if ( ! $connected ) {
			echo '<h2>' . esc_html__( 'Connect your shop', 'gyftup-shop' ) . '</h2>';
			echo '<ol class="gyftup-admin__steps">';
			echo '<li>' . esc_html__( 'Press Connect to Gyftup and sign in to your Gyftup business account.', 'gyftup-shop' ) . '</li>';
			echo '<li>' . esc_html__( 'Press Connect on Gyftup to approve this website.', 'gyftup-shop' ) . '</li>';
			echo '<li>' . esc_html__( 'Add the Gyftup Shop block to any page.', 'gyftup-shop' ) . '</li>';
			echo '</ol>';
			echo self::action_button( 'gyftup_shop_connect', __( 'Connect to Gyftup', 'gyftup-shop' ), 'button button-primary button-hero' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			echo '<p class="description">' . esc_html__( 'No Gyftup account yet? You can make one when you press Connect.', 'gyftup-shop' ) . '</p>';
		} else {
			$live     = ! empty( $status['live'] );
			$problems = array_filter( array_map( 'strval', (array) ( $status['problems'] ?? array() ) ) );
			echo '<h2>' . esc_html( (string) ( $status['business'] ?? __( 'Your shop', 'gyftup-shop' ) ) ) . '</h2>';
			if ( ! empty( $status['venue'] ) ) {
				/* translators: %s: the venue whose products are sold. */
				echo '<p>' . esc_html( sprintf( __( 'Selling from %s', 'gyftup-shop' ), (string) $status['venue'] ) ) . '</p>';
			}
			echo '<p><span class="gyftup-admin__pill ' . ( $live ? 'is-live' : 'is-off' ) . '">' . esc_html( $live ? __( 'Live on this website', 'gyftup-shop' ) : __( 'Not live yet', 'gyftup-shop' ) ) . '</span></p>';
			if ( isset( $status['reachable'] ) && ! $status['reachable'] ) {
				echo '<p class="gyftup-admin__warn">' . esc_html__( 'Gyftup could not be reached just now. The shop status may be out of date. Please try again later.', 'gyftup-shop' ) . '</p>';
			}
			if ( $problems ) {
				echo '<p>' . esc_html__( 'To start selling, finish these on Gyftup:', 'gyftup-shop' ) . '</p><ul class="gyftup-admin__list">';
				foreach ( $problems as $p ) {
					echo '<li>' . esc_html( $p ) . '</li>';
				}
				echo '</ul>';
			}
			echo '<div class="gyftup-admin__actions">';
			if ( ! empty( $status['settings'] ) ) {
				echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( (string) $status['settings'] ) . '">' . esc_html__( 'Open Gyftup settings', 'gyftup-shop' ) . '</a>';
			}
			echo self::action_button( 'gyftup_shop_refresh', __( 'Check again', 'gyftup-shop' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			echo self::action_button( 'gyftup_shop_disconnect', __( 'Disconnect', 'gyftup-shop' ), 'button gyftup-admin__danger' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			echo '</div>';
		}
		echo '</section>';

		// Where the shop shows.
		echo '<section class="gyftup-admin__card">';
		echo '<h2>' . esc_html__( 'Show it on a page', 'gyftup-shop' ) . '</h2>';
		echo '<p>' . esc_html__( 'In the page editor, add the Gyftup Shop block. Pick the whole shop, one product or a Buy button.', 'gyftup-shop' ) . '</p>';
		echo '<p>' . esc_html__( 'Using a page builder or the classic editor? Paste this where the shop should go:', 'gyftup-shop' ) . '</p>';
		echo '<p class="gyftup-admin__code"><code id="gyftup-shortcode">[gyftup_shop]</code> <button type="button" class="button" data-gyftup-copy="gyftup-shortcode">' . esc_html__( 'Copy', 'gyftup-shop' ) . '</button></p>';
		$home  = wp_parse_url( home_url( '/' ) );
		$here  = strtolower( ( $home['scheme'] ?? '' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) );
		$pages = array_values(
			array_filter(
				(array) ( $status['pages'] ?? array() ),
				static function ( $p ) use ( $here ): bool {
					$u = wp_parse_url( (string) ( $p['url'] ?? '' ) );
					return is_array( $u ) && strtolower( ( $u['scheme'] ?? '' ) . '://' . ( $u['host'] ?? '' ) . ( isset( $u['port'] ) ? ':' . $u['port'] : '' ) ) === $here;
				}
			)
		);
		if ( $connected && $pages ) {
			echo '<h3>' . esc_html__( 'Pages showing your shop', 'gyftup-shop' ) . '</h3><ul class="gyftup-admin__list">';
			foreach ( $pages as $p ) {
				$seen = ! empty( $p['seen'] );
				echo '<li><a href="' . esc_url( (string) ( $p['url'] ?? '' ) ) . '" target="_blank" rel="noopener">' . esc_html( self::page_name( (string) ( $p['url'] ?? '' ) ) ) . '</a> <span class="gyftup-admin__pill ' . ( $seen ? 'is-live' : 'is-off' ) . '">' . esc_html( $seen ? __( 'Seen', 'gyftup-shop' ) : __( 'Not seen yet', 'gyftup-shop' ) ) . '</span></li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Pages are added and removed by themselves when you publish or change them.', 'gyftup-shop' ) . '</p>';
		}
		echo '</section>';

		echo '</div>';

		// The site-wide look.
		echo '<form method="post" action="options.php" class="gyftup-admin__card gyftup-admin__look">';
		settings_fields( 'gyftup_shop' );
		echo '<h2>' . esc_html__( 'Look', 'gyftup-shop' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'These apply to every shop on this website. Each block can change them for its own page.', 'gyftup-shop' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row">' . esc_html__( 'Match my theme', 'gyftup-shop' ) . '</th><td><label class="gyftup-admin__toggle"><input type="checkbox" name="' . esc_attr( $opt ) . '[match]" value="1"' . checked( '1', $settings['match'], false ) . '> <span>' . esc_html__( 'Use my theme\'s colours and font', 'gyftup-shop' ) . '</span></label></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-mode">' . esc_html__( 'Light or dark', 'gyftup-shop' ) . '</label></th><td><select id="gyftup-mode" name="' . esc_attr( $opt ) . '[mode]">';
		foreach ( array( '' => __( 'Follow my theme', 'gyftup-shop' ), 'light' => __( 'Light', 'gyftup-shop' ), 'dark' => __( 'Dark', 'gyftup-shop' ) ) as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $v, $settings['mode'], false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';

		$colours = array(
			'main'    => __( 'Main colour', 'gyftup-shop' ),
			'button'  => __( 'Buttons', 'gyftup-shop' ),
			'text'    => __( 'Text', 'gyftup-shop' ),
			'heading' => __( 'Headings', 'gyftup-shop' ),
			'card'    => __( 'Product cards', 'gyftup-shop' ),
		);
		foreach ( $colours as $k => $label ) {
			echo '<tr><th scope="row"><label for="gyftup-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input type="text" class="gyftup-admin__colour" id="gyftup-' . esc_attr( $k ) . '" name="' . esc_attr( $opt ) . '[' . esc_attr( $k ) . ']" value="' . esc_attr( (string) $settings[ $k ] ) . '" maxlength="7" placeholder="#rrggbb"></td></tr>';
		}

		echo '<tr><th scope="row"><label for="gyftup-radius">' . esc_html__( 'Corners', 'gyftup-shop' ) . '</label></th><td><select id="gyftup-radius" name="' . esc_attr( $opt ) . '[radius]">';
		foreach ( array( '' => __( 'Gyftup default', 'gyftup-shop' ), '0' => __( 'Square', 'gyftup-shop' ), '8' => __( 'Slightly rounded', 'gyftup-shop' ), '16' => __( 'Rounded', 'gyftup-shop' ), '24' => __( 'Very rounded', 'gyftup-shop' ) ) as $v => $label ) {
			echo '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $v, $settings['radius'], false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-font">' . esc_html__( 'Font name', 'gyftup-shop' ) . '</label></th><td><input type="text" id="gyftup-font" class="regular-text" name="' . esc_attr( $opt ) . '[font]" value="' . esc_attr( (string) $settings['font'] ) . '" maxlength="40"><p class="description">' . esc_html__( 'Leave empty to use your theme\'s font.', 'gyftup-shop' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-width">' . esc_html__( 'Widest it gets', 'gyftup-shop' ) . '</label></th><td><input type="number" id="gyftup-width" class="small-text" min="320" max="2400" step="10" name="' . esc_attr( $opt ) . '[width]" value="' . esc_attr( (string) $settings['width'] ) . '"> px<p class="description">' . esc_html__( 'Leave empty to fill the space it is in.', 'gyftup-shop' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-basket">' . esc_html__( 'Basket', 'gyftup-shop' ) . '</label></th><td><select id="gyftup-basket" name="' . esc_attr( $opt ) . '[basket]">';
		foreach ( array(
			'both'  => __( 'In the shop, and floating on every page', 'gyftup-shop' ),
			'float' => __( 'Floating only, on every page', 'gyftup-shop' ),
			'shop'  => __( 'In the shop only', 'gyftup-shop' ),
		) as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $v, Plugin::basket_mode(), false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'The floating basket sits in a corner of the screen once something is in it. Single products and Buy buttons always get it, as they have no basket of their own.', 'gyftup-shop' ) . '</p></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-corner">' . esc_html__( 'Basket corner', 'gyftup-shop' ) . '</label></th><td><select id="gyftup-corner" name="' . esc_attr( $opt ) . '[corner]">';
		foreach ( array( 'right' => __( 'Bottom right', 'gyftup-shop' ), 'left' => __( 'Bottom left', 'gyftup-shop' ) ) as $v => $label ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( $v, (string) $settings['corner'], false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td></tr>';

		echo '<tr><th scope="row"><label for="gyftup-lift">' . esc_html__( 'Basket height from the bottom', 'gyftup-shop' ) . '</label></th><td><input type="number" id="gyftup-lift" class="small-text" min="0" max="240" step="4" name="' . esc_attr( $opt ) . '[lift]" value="' . esc_attr( (string) $settings['lift'] ) . '"> px<p class="description">' . esc_html__( 'Raise it if your theme has its own button in that corner.', 'gyftup-shop' ) . '</p></td></tr>';

		echo '</tbody></table>';
		submit_button( __( 'Save', 'gyftup-shop' ) );
		echo '</form>';

		// WordPress handles update checks and prompts for all plugins.
		echo '<div class="gyftup-admin__card gyftup-admin__version">';
		echo '<h2>' . esc_html__( 'Versions', 'gyftup-shop' ) . '</h2>';
		/* translators: %s: installed plugin version. */
		echo '<p>' . esc_html( sprintf( __( 'Gyftup Shop %s', 'gyftup-shop' ), GYFTUP_SHOP_VERSION ) ) . '</p>';
		echo '<p class="description gyftup-admin__php">' . esc_html( Php_Check::description() ) . '</p>';
		if ( current_user_can( 'update_plugins' ) ) {
			echo '<p><a href="' . esc_url( network_admin_url( 'update-core.php' ) ) . '">' . esc_html__( 'View WordPress updates', 'gyftup-shop' ) . '</a></p>';
		}
		echo '</div>';
		echo '</div>';
	}
}
