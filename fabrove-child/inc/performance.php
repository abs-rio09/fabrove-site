<?php
/**
 * Front-end performance for slow mobile connections.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

/*
 * WooCommerce prefetches the block Cart/Checkout bundle (~50 files, ~0.7 MB) on every page once the cart has
 * items. Our Cart and Checkout pages use the classic templates, so these hints are pure waste on mobile data.
 */
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'prefetch' !== $relation && 'prerender' !== $relation ) {
		return $urls;
	}
	return array_values(
		array_filter(
			$urls,
			function ( $u ) {
				$href = is_array( $u ) ? ( isset( $u['href'] ) ? $u['href'] : '' ) : (string) $u;
				return false === strpos( $href, '/woocommerce/assets/client/blocks/' ) && false === strpos( $href, '/wp-includes/js/dist/' );
			}
		)
	);
}, 99, 2 );

/* jQuery Migrate is not needed by the theme, WooCommerce or the payment plugin (checked) — drop it on the front end. */
add_action( 'wp_default_scripts', function ( $scripts ) {
	if ( is_admin() || ! isset( $scripts->registered['jquery'] ) ) {
		return;
	}
	$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
} );

/* Head clean-up: legacy editor links, oEmbed discovery, shortlink. */
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
add_action( 'wp_footer', function () {
	wp_dequeue_script( 'wp-embed' );
}, 1 );

/* Fonts: preconnect not needed any more (all fonts are self-hosted). */
add_filter( 'wp_resource_hints', function ( $urls, $relation ) {
	if ( 'preconnect' === $relation || 'dns-prefetch' === $relation ) {
		$urls = array_values(
			array_filter(
				$urls,
				function ( $u ) {
					$href = is_array( $u ) ? ( isset( $u['href'] ) ? $u['href'] : '' ) : (string) $u;
					return false === strpos( $href, 'fonts.googleapis.com' ) && false === strpos( $href, 'fonts.gstatic.com' );
				}
			)
		);
	}
	return $urls;
}, 99, 2 );
