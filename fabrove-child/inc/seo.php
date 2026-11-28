<?php
/**
 * SEO basics without a plugin: titles, meta descriptions, Open Graph / Twitter cards,
 * Organization + WebSite JSON-LD, product schema enrichment, robots rules, sitemap tidy-up, favicon.
 *
 * Change the default share image:  wp option update fabrove_og_image_id <attachment ID>
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

function fabrove_seo_default_description() {
	return __( 'FabRove — elegant three piece, kurti and saree for women in Bangladesh. Cash on Delivery all over Bangladesh, bKash/Nagad/Rocket accepted. Inside Dhaka ৳70 delivery.', 'fabrove-child' );
}

function fabrove_seo_clean( $text, $len = 158 ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	$text = preg_replace( '/Demo product[^.]*\.?/i', '', $text ); // never put the demo note in snippets
	$text = trim( $text );
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > $len ) {
		$text = rtrim( mb_substr( $text, 0, $len - 1 ), " ,.;:-" ) . '…';
	}
	return $text;
}

/* ---------- Titles ---------- */
add_filter( 'document_title_separator', function () {
	return '|';
} );
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_front_page() ) {
		$parts['title']   = get_bloginfo( 'name' );
		$parts['tagline'] = __( 'Three Piece, Kurti & Saree · Cash on Delivery in Bangladesh', 'fabrove-child' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		$parts['title'] = __( 'Shop women\'s Three Piece, Kurti & Saree', 'fabrove-child' );
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		/* translators: %s category name */
		$parts['title'] = sprintf( __( '%s for women — buy online', 'fabrove-child' ), single_term_title( '', false ) );
	}
	return $parts;
} );

/* ---------- Description + canonical source data ---------- */
function fabrove_seo_context() {
	static $ctx = null;
	if ( null !== $ctx ) {
		return $ctx;
	}
	$og_id   = (int) get_option( 'fabrove_og_image_id', 0 );
	$default = $og_id ? wp_get_attachment_image_src( $og_id, 'full' ) : false;
	// Share crawlers (older Facebook/WhatsApp) handle WebP previews badly: use the uploaded PNG/JPG original.
	if ( $default && preg_match( '/\.webp$/i', $default[0] ) ) {
		$orig = wp_get_original_image_url( $og_id );
		if ( $orig && preg_match( '/\.(png|jpe?g)$/i', $orig ) ) {
			$default[0] = $orig;
		}
	}
	$ctx     = array(
		'title' => wp_get_document_title(),
		'desc'  => fabrove_seo_default_description(),
		'url'   => home_url( add_query_arg( array() ) ),
		'type'  => 'website',
		'image' => $default ? $default : null,
	);
	if ( is_singular() ) {
		$ctx['url'] = get_permalink();
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$ctx['type'] = 'product';
			$d           = fabrove_seo_clean( $product->get_short_description() ? $product->get_short_description() : $product->get_description() );
			/* translators: 1: product name, 2: description */
			$ctx['desc']    = $d ? $d : sprintf( __( '%s — order online from FabRove with Cash on Delivery all over Bangladesh.', 'fabrove-child' ), $product->get_name() );
			$img            = $product->get_image_id() ? wp_get_attachment_image_src( $product->get_image_id(), 'large' ) : false;
			$ctx['image']   = $img ? $img : $ctx['image'];
			$ctx['product'] = $product;
		}
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term        = get_queried_object();
		$ctx['url']  = get_term_link( $term );
		$d           = fabrove_seo_clean( term_description( $term ) );
		/* translators: %s category name */
		$ctx['desc'] = $d ? $d : sprintf( __( 'Shop %s for women at FabRove — new designs, fair prices, Cash on Delivery all over Bangladesh.', 'fabrove-child' ), $term->name );
		$thumb       = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$img         = $thumb ? wp_get_attachment_image_src( $thumb, 'large' ) : false;
		$ctx['image'] = $img ? $img : $ctx['image'];
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$ctx['url']  = wc_get_page_permalink( 'shop' );
		$ctx['desc'] = __( 'Browse FabRove\'s women\'s clothing: three piece, kurti and saree. Filter by size, colour and price. Cash on Delivery all over Bangladesh.', 'fabrove-child' );
	} elseif ( is_singular() && ! is_front_page() ) {
		$post = get_queried_object();
		$d    = fabrove_seo_clean( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content );
		if ( $d && strlen( $d ) > 40 ) {
			$ctx['desc'] = $d;
		}
	}
	return $ctx;
}

add_action( 'wp_head', function () {
	if ( is_404() ) {
		return;
	}
	$c = fabrove_seo_context();
	echo "\n<!-- FabRove SEO -->\n";
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $c['desc'] ) );
	$og = array(
		'og:site_name'           => get_bloginfo( 'name' ),
		'og:locale'              => 'en_US',
		'og:locale:alternate'    => 'bn_BD',
		'og:type'                => 'product' === $c['type'] ? 'product' : 'website',
		'og:title'               => $c['title'],
		'og:description'         => $c['desc'],
		'og:url'                 => $c['url'],
	);
	foreach ( $og as $k => $v ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
	}
	if ( $c['image'] ) {
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $c['image'][0] ) );
		printf( '<meta property="og:image:width" content="%d">' . "\n", (int) $c['image'][1] );
		printf( '<meta property="og:image:height" content="%d">' . "\n", (int) $c['image'][2] );
	}
	if ( ! empty( $c['product'] ) ) {
		$p = $c['product'];
		printf( '<meta property="product:price:amount" content="%s">' . "\n", esc_attr( wc_format_decimal( $p->get_price(), 0 ) ) );
		printf( '<meta property="product:price:currency" content="%s">' . "\n", esc_attr( get_woocommerce_currency() ) );
		printf( '<meta property="product:availability" content="%s">' . "\n", $p->is_in_stock() ? 'in stock' : 'out of stock' );
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $c['title'] ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $c['desc'] ) );
	if ( $c['image'] ) {
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $c['image'][0] ) );
	}
	echo '<meta name="theme-color" content="#39243F">' . "\n";
}, 3 );

/* ---------- Organization + WebSite schema (home) ---------- */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$logo = get_site_icon_url( 512 );
	$data = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'         => 'ClothingStore',
				'@id'           => home_url( '/#organization' ),
				'name'          => get_bloginfo( 'name' ),
				'url'           => home_url( '/' ),
				'logo'          => $logo ? $logo : null,
				'image'         => $logo ? $logo : null,
				'description'   => fabrove_seo_default_description(),
				'sameAs'        => array( 'https://www.facebook.com/fabrove' ),
				'areaServed'    => 'BD',
				'currenciesAccepted' => 'BDT',
				'paymentAccepted'    => 'Cash on Delivery, bKash, Nagad, Rocket',
			),
			array(
				'@type'           => 'WebSite',
				'@id'             => home_url( '/#website' ),
				'url'             => home_url( '/' ),
				'name'            => get_bloginfo( 'name' ),
				'inLanguage'      => 'en-US',
				'publisher'       => array( '@id' => home_url( '/#organization' ) ),
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
					'query-input' => 'required name=search_term_string',
				),
			),
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 4 );

/* ---------- Product schema (WooCommerce outputs it; add brand, shipping country, return policy link) ---------- */
add_filter( 'woocommerce_structured_data_product', function ( $markup, $product ) {
	$markup['brand'] = array( '@type' => 'Brand', 'name' => get_bloginfo( 'name' ) );
	if ( empty( $markup['description'] ) ) {
		$markup['description'] = fabrove_seo_clean( $product->get_name() );
	} else {
		$markup['description'] = fabrove_seo_clean( $markup['description'], 300 );
	}
	if ( ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
		foreach ( $markup['offers'] as &$offer ) {
			$offer['shippingDetails'] = array(
				'@type'               => 'OfferShippingDetails',
				'shippingDestination' => array( '@type' => 'DefinedRegion', 'addressCountry' => 'BD' ),
			);
			$offer['hasMerchantReturnPolicy'] = array(
				'@type'                => 'MerchantReturnPolicy',
				'applicableCountry'    => 'BD',
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => 3,
				'merchantReturnLink'   => home_url( '/refund_returns/' ),
			);
		}
		unset( $offer );
	}
	return $markup;
}, 10, 2 );

/* ---------- Robots ---------- */
add_filter( 'wp_robots', function ( $robots ) {
	$noindex = is_search() || is_404();
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		$noindex = true;
	}
	if ( is_page( 'wishlist' ) ) {
		$noindex = true;
	}
	// Filtered/sorted shop listings are duplicates of the main listing.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	foreach ( array_keys( $_GET ) as $k ) {
		if ( 0 === strpos( $k, 'filter_' ) || in_array( $k, array( 'min_price', 'max_price', 'orderby', 'rating_filter' ), true ) ) {
			$noindex = true;
		}
	}
	if ( $noindex ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
} );

add_filter( 'robots_txt', function ( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}
	$extra  = "\n# FabRove: keep crawlers out of endless filter/sort combinations\n";
	$extra .= "User-agent: *\n";
	$extra .= "Disallow: /*?*filter_\n";
	$extra .= "Disallow: /*?*min_price=\n";
	$extra .= "Disallow: /*?*orderby=\n";
	$extra .= "Disallow: /*?*rating_filter=\n";
	$extra .= "Disallow: /xmlrpc.php\n";
	return $output . $extra;
}, 20, 2 );

/* ---------- Sitemap: leave out pages that should not be indexed ---------- */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
		$exclude = array_filter( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ) );
		$wish    = get_page_by_path( 'wishlist' );
		if ( $wish ) {
			$exclude[] = $wish->ID;
		}
		$args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( $args['post__not_in'], $exclude ) : $exclude;
	}
	return $args;
}, 10, 2 );

/* ---------- Favicon: serve the original PNG (WebP touch icons fail on older iPhones) ---------- */
add_filter( 'get_site_icon_url', function ( $url, $size, $blog_id ) {
	$id = (int) get_option( 'site_icon' );
	if ( $id && $url && preg_match( '/\.webp$/i', $url ) ) {
		$png = wp_get_original_image_url( $id );
		if ( ! $png ) {
			$png = wp_get_attachment_url( $id );
		}
		if ( $png && preg_match( '/\.png$/i', $png ) ) {
			return $png;
		}
	}
	return $url;
}, 10, 3 );

/* Product tag archives are thin pages — keep them out of the sitemap. */
add_filter( 'wp_sitemaps_taxonomies', function ( $taxonomies ) {
	unset( $taxonomies['product_tag'] );
	return $taxonomies;
} );
