<?php
/**
 * The shop on the page: the Gyftup Shop block, the [gyftup_shop] shortcode and the floating basket.
 *
 * Everything is placed in its own box with the gyftup-shop class, and the only script is Gyftup's loader, added on
 * pages that show the shop. Nothing here touches the theme, other plugins or jQuery.
 *
 * @package GyftupShop
 */

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Render {

	public static function hooks(): void {
		add_action( 'wp_footer', array( self::class, 'footer' ), 5 );
		add_filter( 'script_loader_tag', array( self::class, 'script_tag' ), 10, 2 );
	}

	public static function register(): void {
		wp_register_script( 'gyftup-shop-loader', Plugin::origin() . '/embed.js', array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- served fresh by Gyftup.
		wp_register_style( 'gyftup-shop', GYFTUP_SHOP_URL . 'assets/shop.css', array(), GYFTUP_SHOP_VERSION );
		wp_register_script(
			'gyftup-shop-editor',
			GYFTUP_SHOP_URL . 'blocks/shop/index.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
			GYFTUP_SHOP_VERSION,
			true
		);
		wp_set_script_translations( 'gyftup-shop-editor', 'gyftup-shop', GYFTUP_SHOP_DIR . 'languages' );
		if ( is_admin() ) {
			wp_add_inline_script( 'gyftup-shop-editor', 'window.gyftupShop = ' . wp_json_encode( self::editor_data() ) . ';', 'before' );
		}
		register_block_type( GYFTUP_SHOP_DIR . 'blocks/shop', array( 'render_callback' => array( self::class, 'block' ) ) );
		add_shortcode( 'gyftup_shop', array( self::class, 'shortcode' ) );
	}

	/** What the block editor needs: whether the site is connected, and the products to pick from. */
	public static function editor_data(): array {
		$status = Connection::status();
		return array(
			'connected' => '' !== Plugin::key(),
			'business'  => (string) ( $status['business'] ?? '' ),
			'items'     => array_values( array_slice( (array) ( $status['items'] ?? array() ), 0, 500 ) ),
			'settings'  => Connection::settings_url(),
			'loader'    => Plugin::origin() . '/embed.js',
			'key'       => Plugin::key(),
			'look'      => Look::resolve( array() ),
		);
	}

	/** @param array<string,mixed> $attrs */
	public static function block( array $attrs ): string {
		return self::html( $attrs );
	}

	/** [gyftup_shop item="123" style="button" main="#336699" radius="8" mode="dark" width="960"] */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'item'    => '',
				'style'   => '',
				'main'    => '',
				'button'  => '',
				'text'    => '',
				'heading' => '',
				'card'    => '',
				'radius'  => '',
				'mode'    => '',
				'font'    => '',
				'width'   => '',
				'match'   => '',
			),
			(array) $atts,
			'gyftup_shop'
		);
		if ( '' === $atts['match'] ) {
			unset( $atts['match'] );
		}
		return self::html( $atts );
	}

	/** @param array<string,mixed> $attrs */
	public static function html( array $attrs ): string {
		$key = Plugin::key();
		if ( '' === $key ) {
			return current_user_can( 'manage_options' )
				? '<p class="gyftup-shop-note">' . esc_html__( 'Connect Gyftup Shop in the WordPress dashboard to show your shop here. Only you can see this note.', 'gyftup-shop' ) . '</p>'
				: '';
		}
		wp_enqueue_script( 'gyftup-shop-loader' );
		wp_enqueue_style( 'gyftup-shop' );
		$look  = Look::resolve( $attrs );
		$item  = absint( $attrs['item'] ?? 0 );
		$style = 'button' === ( $attrs['style'] ?? '' ) ? 'button' : '';
		$data  = array( 'data-gyftup-shop' => $key );
		if ( $item > 0 ) {
			$data['data-gyftup-item'] = (string) $item;
			if ( '' !== $style ) {
				$data['data-gyftup-style'] = $style;
			}
		}
		foreach ( array( 'main', 'button', 'text', 'heading', 'card', 'radius', 'mode', 'font' ) as $k ) {
			if ( '' !== $look[ $k ] ) {
				$data[ 'data-gyftup-' . $k ] = $look[ $k ];
			}
		}
		$attr = '';
		foreach ( $data as $name => $value ) {
			$attr .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		$width = '' !== $look['width'] ? ' style="max-width:' . (int) $look['width'] . 'px"' : '';
		$label = $item > 0 ? __( 'Buy now', 'gyftup-shop' ) : __( 'Shop now', 'gyftup-shop' );
		$link  = (string) ( Connection::status()['shop_link'] ?? Plugin::origin() );
		$class = 'gyftup-shop gyftup-shop--' . ( $item > 0 ? ( '' !== $style ? 'button' : 'card' ) : 'full' );
		if ( ! empty( $attrs['align'] ) && in_array( $attrs['align'], array( 'wide', 'full' ), true ) ) {
			$class .= ' align' . $attrs['align'];
		}
		if ( ! empty( $attrs['className'] ) ) {
			$class .= ' ' . sanitize_html_class( (string) $attrs['className'] );
		}
		return '<div class="' . esc_attr( $class ) . '"' . $width . '><div class="gyftup-shop__frame"' . $attr . '><a class="gyftup-shop__link" href="' . esc_url( $link ) . '">' . esc_html( $label ) . '</a></div></div>';
	}

	/** Whether a page's content shows the shop. */
	public static function shows_shop( string $content ): bool {
		return false !== strpos( $content, '<!-- wp:gyftup/shop' ) || has_shortcode( $content, 'gyftup_shop' );
	}

	/** The floating basket on every page, when the owner wants it, so shoppers can reach their basket anywhere. */
	public static function footer(): void {
		$key = Plugin::key();
		if ( '' === $key || 'shop' === Plugin::basket_mode() || is_admin() ) {
			return;
		}
		wp_enqueue_script( 'gyftup-shop-loader' );
		$set = Plugin::settings();
		echo '<div class="gyftup-shop-basket" data-gyftup-basket="' . esc_attr( $key ) . '" data-gyftup-corner="' . esc_attr( 'left' === $set['corner'] ? 'left' : 'right' ) . '" data-gyftup-lift="' . (int) $set['lift'] . '"' . ( 'float' === Plugin::basket_mode() ? ' data-gyftup-in-shop="0"' : '' ) . ' hidden></div>';
	}

	/** Gyftup's loader needs no cookies or referrer from this page. */
	public static function script_tag( string $tag, string $handle ): string {
		if ( 'gyftup-shop-loader' !== $handle || false !== strpos( $tag, 'crossorigin' ) ) {
			return $tag;
		}
		return str_replace( ' src=', ' crossorigin="anonymous" referrerpolicy="strict-origin" src=', $tag );
	}
}
