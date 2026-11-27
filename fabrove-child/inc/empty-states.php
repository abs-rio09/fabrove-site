<?php
/**
 * Empty states: homepage without products, shop/search with no results, wishlist, cart.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * True when at least one product is publicly visible in the catalog.
 * Cached per request; the page cache is cleared whenever a product is saved.
 */
function fabrove_has_public_products() {
	static $has = null;
	if ( null === $has ) {
		$has = function_exists( 'wc_get_products' ) && (bool) wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => 1,
				'return'     => 'ids',
			)
		);
	}
	return $has;
}

/**
 * Homepage blocks:
 *  - `fr-needs-products`  → removed when no product is public (sliders, promo).
 *  - `fr-only-empty`      → shown only when no product is public ("Coming soon").
 *  - hero "New arrivals" button points to #coming-soon when the shop is empty.
 */
add_filter( 'render_block', function ( $html, $block ) {
	$class = isset( $block['attrs']['className'] ) ? ' ' . $block['attrs']['className'] . ' ' : '';
	if ( '' === trim( $class ) ) {
		return $html;
	}
	$has = fabrove_has_public_products();
	if ( ! $has && false !== strpos( $class, ' fr-needs-products ' ) ) {
		return '';
	}
	if ( $has && false !== strpos( $class, ' fr-only-empty ' ) ) {
		return '';
	}
	if ( ! $has && false !== strpos( $class, ' fr-hero ' ) ) {
		$html = str_replace(
			array( 'href="#new-arrivals">New arrivals<', 'href="/shop/">Shop the collection<' ),
			array( 'href="https://www.facebook.com/fabrove" target="_blank" rel="noopener">Follow on Facebook<', 'href="#coming-soon">See what\'s coming<' ),
			$html
		);
	}
	return $html;
}, 10, 2 );

/**
 * Shared empty-state markup.
 *
 * @param string $icon    Icon name from fabrove_icon().
 * @param string $title   Heading.
 * @param string $text    Text (may contain Bangla).
 * @param array  $buttons List of [label, url, style] (style: primary|ghost|messenger).
 * @param bool   $cats    Show category chips.
 */
function fabrove_empty_state( $icon, $title, $text, $buttons = array(), $cats = true ) {
	$out  = '<div class="fr-empty">';
	$out .= '<div class="fr-empty__icon" aria-hidden="true">' . fabrove_icon( $icon ) . '</div>';
	$out .= '<h2 class="fr-empty__title">' . esc_html( $title ) . '</h2>';
	$out .= '<p class="fr-empty__text" lang="bn">' . esc_html( $text ) . '</p>';
	if ( $buttons ) {
		$out .= '<div class="fr-empty__actions">';
		foreach ( $buttons as $b ) {
			$style = isset( $b[2] ) ? $b[2] : 'primary';
			$ext   = 0 === strpos( $b[1], 'http' ) && false === strpos( $b[1], home_url() );
			$out  .= sprintf(
				'<a class="button fr-btn fr-btn--%1$s" href="%2$s"%3$s>%4$s%5$s</a>',
				esc_attr( $style ),
				esc_url( $b[1] ),
				$ext ? ' target="_blank" rel="noopener"' : '',
				'messenger' === $style ? fabrove_icon( 'messenger' ) : '',
				esc_html( $b[0] )
			);
		}
		$out .= '</div>';
	}
	if ( $cats ) {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'slug' => array( 'three-piece', 'kurti', 'saree' ), 'hide_empty' => false ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$out .= '<nav class="fr-empty__chips" aria-label="' . esc_attr__( 'Categories', 'fabrove-child' ) . '">';
			foreach ( $terms as $t ) {
				$out .= '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
			}
			$out .= '</nav>';
		}
	}
	return $out . '</div>';
}

/* Shop / category / search with no products. */
add_action( 'init', function () {
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found' );
} );
add_action( 'woocommerce_no_products_found', function () {
	$fb = 'https://www.facebook.com/fabrove';
	if ( ! fabrove_has_public_products() ) {
		echo fabrove_empty_state( // phpcs:ignore
			'sparkle',
			__( 'Our first collection is coming soon', 'fabrove-child' ),
			'নতুন থ্রি-পিস, কুর্তি আর শাড়ি খুব শিগগিরই আসছে। আপডেট পেতে ফেসবুকে ফলো করুন।',
			array(
				array( __( 'Follow on Facebook', 'fabrove-child' ), $fb, 'primary' ),
				array( __( 'Message us', 'fabrove-child' ), fabrove_messenger_url(), 'messenger' ),
			),
			false
		);
		return;
	}
	$filtered = ! empty( $_GET ) && array_filter( array_keys( $_GET ), function ( $k ) { // phpcs:ignore
		return 0 === strpos( $k, 'filter_' ) || in_array( $k, array( 'min_price', 'max_price', 'rating_filter' ), true );
	} );
	if ( is_search() ) {
		echo fabrove_empty_state( // phpcs:ignore
			'search',
			sprintf( /* translators: %s search term */ __( 'No results for “%s”', 'fabrove-child' ), wp_strip_all_tags( get_search_query( false ) ) ),
			'বানানটা আরেকবার দেখুন, অথবা নিচের ক্যাটাগরি থেকে খুঁজুন। পছন্দের ডিজাইন না পেলে মেসেজ করুন।',
			array(
				array( __( 'Browse all products', 'fabrove-child' ), wc_get_page_permalink( 'shop' ), 'primary' ),
				array( __( 'Ask on Messenger', 'fabrove-child' ), fabrove_messenger_url(), 'messenger' ),
			)
		);
	} elseif ( $filtered ) {
		// Same page without query string; built from the site URL (never from the Host header).
		$path  = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore
		$clear = home_url( '/' . ltrim( $path, '/' ) );
		echo fabrove_empty_state( // phpcs:ignore
			'filter',
			__( 'No products match these filters', 'fabrove-child' ),
			'কিছু ফিল্টার সরিয়ে আবার চেষ্টা করুন।',
			array( array( __( 'Clear all filters', 'fabrove-child' ), $clear, 'primary' ) ),
			false
		);
	} else {
		echo fabrove_empty_state( // phpcs:ignore
			'sparkle',
			__( 'New styles are on the way', 'fabrove-child' ),
			'এই ক্যাটাগরিতে নতুন কালেকশন শিগগিরই আসছে। অন্য ক্যাটাগরি দেখুন।',
			array( array( __( 'Browse all products', 'fabrove-child' ), wc_get_page_permalink( 'shop' ), 'primary' ) )
		);
	}
} );

/* Classic cart: friendly empty cart. */
add_action( 'init', function () {
	remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
} );
add_filter( 'woocommerce_return_to_shop_text', function () {
	return __( 'Start shopping', 'fabrove-child' );
} );
add_action( 'woocommerce_cart_is_empty', function () {
	echo fabrove_empty_state( // phpcs:ignore
		'bag',
		__( 'Your cart is empty', 'fabrove-child' ),
		'আপনার কার্টে এখনো কিছু নেই। পছন্দের পোশাক বেছে নিন — ক্যাশ অন ডেলিভারি সারা বাংলাদেশে।',
		array(),
		true
	);
} );

/* Branded search form used on 404 / empty states. */
function fabrove_product_search_form() {
	return '<form role="search" method="get" class="fr-search-form search-form" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="fr-s">' . esc_html__( 'Search products', 'fabrove-child' ) . '</label>'
		. '<input type="search" id="fr-s" class="search-field" name="s" placeholder="' . esc_attr__( 'Search kurti, saree, three piece…', 'fabrove-child' ) . '" />'
		. '<input type="hidden" name="post_type" value="product" />'
		. '<button type="submit" class="fr-search-form__btn" aria-label="' . esc_attr__( 'Search', 'fabrove-child' ) . '">' . fabrove_icon( 'search' ) . '</button>'
		. '</form>';
}
