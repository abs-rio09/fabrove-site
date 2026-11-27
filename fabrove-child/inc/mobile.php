<?php
/**
 * Mobile bottom navigation (Home · Shop · Search · Wishlist · Cart).
 * Hidden on product (sticky add-to-cart lives there), cart and checkout pages.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

function fabrove_show_bottom_nav() {
	if ( ! function_exists( 'is_product' ) ) {
		return true;
	}
	return ! ( is_product() || is_cart() || is_checkout() || is_account_page() );
}

add_filter( 'body_class', function ( $classes ) {
	if ( fabrove_show_bottom_nav() ) {
		$classes[] = 'fr-has-bottom-nav';
	}
	return $classes;
} );

function fabrove_cart_count_html() {
	$n = ( function_exists( 'WC' ) && WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
	return '<span class="fr-bn__count fr-bn-cart-count" data-count="' . (int) $n . '">' . ( $n ? (int) $n : '' ) . '</span>';
}

add_action( 'wp_footer', function () {
	if ( ! fabrove_show_bottom_nav() ) {
		return;
	}
	$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	$cart    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$current = is_front_page() ? 'home' : ( ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) ? 'shop' : ( is_page( 'wishlist' ) ? 'wish' : '' ) );
	$items   = array(
		'home'   => array( home_url( '/' ), __( 'Home', 'fabrove-child' ), '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>' ),
		'shop'   => array( $shop, __( 'Shop', 'fabrove-child' ), '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>' ),
		'search' => array( '#search-drawer', __( 'Search', 'fabrove-child' ), '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>' ),
		'wish'   => array( home_url( '/wishlist/' ), __( 'Wishlist', 'fabrove-child' ), '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.8 4.3 7.2C19.5 16.4 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>' ),
		'cart'   => array( $cart, __( 'Cart', 'fabrove-child' ), '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8zM9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>' ),
	);
	echo '<nav class="fr-bn" aria-label="' . esc_attr__( 'Quick navigation', 'fabrove-child' ) . '">';
	foreach ( $items as $key => $it ) {
		$extra = '';
		if ( 'wish' === $key ) {
			$extra = '<span class="fr-bn__count fr-wish-count" data-count="0"></span>';
		} elseif ( 'cart' === $key ) {
			$extra = fabrove_cart_count_html();
		}
		printf(
			'<a class="fr-bn__item%1$s" href="%2$s"%3$s%4$s><span class="fr-bn__icon">%5$s%6$s</span><span class="fr-bn__label">%7$s</span></a>',
			$current === $key ? ' is-current' : '',
			esc_url( $it[0] ),
			$current === $key ? ' aria-current="page"' : '',
			'search' === $key ? ' data-fr-open-search role="button"' : '',
			$it[2], // phpcs:ignore -- static SVG
			$extra, // phpcs:ignore -- escaped above
			esc_html( $it[1] )
		);
	}
	echo '</nav>';
}, 20 );

/* Keep the bottom-nav cart count fresh after AJAX add to cart. */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['span.fr-bn-cart-count'] = fabrove_cart_count_html();
	return $fragments;
} );
