<?php
/**
 * How the shop looks on this website: the site-wide choices, each block's own choices, and the theme's colours.
 *
 * @package GyftupShop
 */

namespace GyftupShop;

defined( 'ABSPATH' ) || exit;

final class Look {

	public const COLOURS = array( 'main', 'button', 'text', 'heading', 'card' );
	public const RADII   = array( '', '0', '8', '16', '24' );

	/** @return array<string,string> */
	public static function defaults(): array {
		return array(
			'match'    => '1',
			'mode'     => '',
			'main'     => '',
			'button'   => '',
			'text'     => '',
			'heading'  => '',
			'card'     => '',
			'radius'   => '',
			'font'     => '',
			'width'    => '',
		);
	}

	/**
	 * Only checked values are kept: colours as #rrggbb, fixed choices, a plain font name and a width in pixels.
	 *
	 * @param array<string,mixed> $in
	 * @return array<string,string>
	 */
	public static function clean( array $in ): array {
		$out = array();
		foreach ( self::COLOURS as $k ) {
			$v         = isset( $in[ $k ] ) ? (string) sanitize_hex_color( (string) $in[ $k ] ) : '';
			$out[ $k ] = 7 === strlen( $v ) ? strtolower( $v ) : '';
		}
		$out['match']  = ! empty( $in['match'] ) && '0' !== (string) $in['match'] ? '1' : '0';
		$out['mode']   = in_array( (string) ( $in['mode'] ?? '' ), array( 'light', 'dark' ), true ) ? (string) $in['mode'] : '';
		$out['radius'] = in_array( (string) ( $in['radius'] ?? '' ), self::RADII, true ) ? (string) ( $in['radius'] ?? '' ) : '';
		$font          = trim( (string) ( $in['font'] ?? '' ) );
		$out['font']   = preg_match( '/^[A-Za-z0-9 \-]{2,40}$/', $font ) ? $font : '';
		$width         = absint( $in['width'] ?? 0 );
		$out['width']  = $width >= 320 && $width <= 2400 ? (string) $width : '';
		return $out;
	}

	/**
	 * The look for one shop on a page: the block's own choices, then the site-wide ones, then the theme's.
	 *
	 * @param array<string,mixed> $block
	 * @return array<string,string>
	 */
	public static function resolve( array $block ): array {
		$site  = self::clean( Plugin::settings() );
		if ( ! isset( $block['match'] ) || '' === (string) $block['match'] ) {
			$block['match'] = $site['match'];
		}
		$own   = self::clean( $block );
		$theme = '1' === $own['match'] ? self::theme() : array();
		$out   = array();
		foreach ( array_merge( self::COLOURS, array( 'mode', 'radius', 'font', 'width' ) ) as $k ) {
			$out[ $k ] = '' !== $own[ $k ] ? $own[ $k ] : ( '' !== $site[ $k ] ? $site[ $k ] : (string) ( $theme[ $k ] ?? '' ) );
		}
		return $out;
	}

	/**
	 * Colours and font from the active theme's style settings, where the theme has them. Classic themes without
	 * style settings give nothing here, and the shop then reads the page itself.
	 *
	 * @return array<string,string>
	 */
	public static function theme(): array {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = array();
		if ( ! function_exists( 'wp_get_global_styles' ) || ! function_exists( 'wp_get_global_settings' ) ) {
			return $cache;
		}
		$palette = array();
		foreach ( (array) wp_get_global_settings( array( 'color', 'palette' ) ) as $origin ) {
			foreach ( (array) $origin as $c ) {
				if ( isset( $c['slug'], $c['color'] ) ) {
					$palette[ (string) $c['slug'] ] = (string) $c['color'];
				}
			}
		}
		$fonts = array();
		foreach ( (array) wp_get_global_settings( array( 'typography', 'fontFamilies' ) ) as $origin ) {
			foreach ( (array) $origin as $f ) {
				if ( isset( $f['slug'], $f['fontFamily'] ) ) {
					$fonts[ (string) $f['slug'] ] = (string) $f['fontFamily'];
				}
			}
		}
		$styles = (array) wp_get_global_styles();
		$colour = static function ( $v ) use ( $palette ): string {
			$v = (string) $v;
			if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $v, $m ) || preg_match( '/^var:preset\|color\|([a-z0-9-]+)$/', $v, $m ) ) {
				$v = (string) ( $palette[ $m[1] ] ?? '' );
			}
			$hex = (string) sanitize_hex_color( $v );
			return 7 === strlen( $hex ) ? strtolower( $hex ) : '';
		};
		$text   = $colour( $styles['color']['text'] ?? '' );
		$link   = $colour( $styles['elements']['link']['color']['text'] ?? '' );
		$button = $colour( $styles['elements']['button']['color']['background'] ?? '' );
		$head   = $colour( $styles['elements']['heading']['color']['text'] ?? '' );
		$bg     = $colour( $styles['color']['background'] ?? '' );
		$main   = '' !== $link ? $link : ( $colour( $palette['primary'] ?? $palette['accent'] ?? $palette['accent-1'] ?? '' ) );
		$font   = (string) ( $styles['typography']['fontFamily'] ?? '' );
		if ( preg_match( '/--wp--preset--font-family--([a-z0-9-]+)/', $font, $m ) || preg_match( '/^var:preset\|font-family\|([a-z0-9-]+)$/', $font, $m ) ) {
			$font = (string) ( $fonts[ $m[1] ] ?? '' );
		}
		$font  = trim( (string) strtok( $font, ',' ), " \"'" );
		$cache = array_filter(
			array(
				'main'    => $main,
				'button'  => '' !== $button ? $button : $text,
				'text'    => $text,
				'heading' => '' !== $head ? $head : $text,
				'font'    => preg_match( '/^[A-Za-z0-9 \-]{2,40}$/', $font ) ? $font : '',
				'mode'    => '' !== $bg && self::dark( $bg ) ? 'dark' : '',
			)
		);
		return $cache;
	}

	private static function dark( string $hex ): bool {
		$r = hexdec( substr( $hex, 1, 2 ) );
		$g = hexdec( substr( $hex, 3, 2 ) );
		$b = hexdec( substr( $hex, 5, 2 ) );
		return ( 0.2126 * $r + 0.7152 * $g + 0.0722 * $b ) < 110;
	}
}
