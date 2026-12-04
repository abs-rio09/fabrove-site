<?php
/**
 * FabRove Child (Kadence) — brand styles + shop features.
 *
 * Settings you can change with WP-CLI (no code edit needed):
 *   wp option update fabrove_messenger_url  "https://m.me/YOUR_PAGE"
 *   wp option update fabrove_whatsapp_number "8801XXXXXXXXX"   (digits only, no +)
 *   wp option update fabrove_announcements  "Line 1|Line 2|Line 3"
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

define( 'FABROVE_CHILD_VER', '1.0.0' );
define( 'FABROVE_CHILD_DIR', get_stylesheet_directory() );
define( 'FABROVE_CHILD_URI', get_stylesheet_directory_uri() );
// 600×800 (3:4) sits between WooCommerce's 450w and 768w: right size for phone category cards and product images.
add_action( 'after_setup_theme', function () {
	add_image_size( 'fabrove-600', 600, 800, true );
} );
define( 'FABROVE_CAT_SIZES', '(max-width: 767px) 75vw, 33vw' ); // category cards: 74% wide scroller on phones, 3 columns above

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */
function fabrove_messenger_url() {
	return esc_url( get_option( 'fabrove_messenger_url', 'https://m.me/fabrove' ) );
}

function fabrove_whatsapp_url( $text = '' ) {
	$num = preg_replace( '/\D+/', '', (string) get_option( 'fabrove_whatsapp_number', '' ) );
	$url = 'https://wa.me/' . $num;
	if ( $text ) {
		$url .= '?text=' . rawurlencode( $text );
	}
	return esc_url( $url );
}

function fabrove_announcements() {
	$raw = get_option(
		'fabrove_announcements',
		'🚚 Inside Dhaka ৳70 · Outside Dhaka ৳130|💵 Cash on Delivery all over Bangladesh|📲 bKash · Nagad · Rocket accepted'
	);
	return array_filter( array_map( 'trim', explode( '|', $raw ) ) );
}

function fabrove_icon( $name ) {
	$icons = array(
		'heart'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.3 3 4.5 6.7 4.5c2.1 0 3.6 1.1 4.3 2.4.7-1.3 2.2-2.4 4.3-2.4 3.7 0 5.8 3.8 4.3 7.2C19.5 16.4 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>',
		'eye'       => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z" fill="none" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>',
		'messenger' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C6.4 2 2 6.1 2 11.7c0 2.9 1.2 5.5 3.2 7.2V22l3-1.6c.9.2 1.8.4 2.8.4 5.6 0 10-4.1 10-9.7S17.6 2 12 2zm1 13l-2.6-2.7-5 2.7 5.5-5.8 2.6 2.7 4.9-2.7L13 15z"/></svg>',
		'whatsapp'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.2-1.4A10 10 0 1 0 12 2zm0 18.1c-1.5 0-3-.4-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.1 8.1 0 1 1 12 20.1zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.6 6.6 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.7.3-.2.3-.9.9-.9 2.2s1 2.6 1.1 2.8c.1.2 1.9 2.9 4.6 4.1 1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.6-.3z"/></svg>',
		'ruler'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 16.5 16.5 3 21 7.5 7.5 21z M7 12.5l1.5 1.5 M9.5 10l2 2 M12 7.5l1.5 1.5 M14.5 5l2 2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
		'close'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
		'arrow-l'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'arrow-r'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'filter'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M6 12h12M10 18h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
		'truck'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 6h11v9H2zM13 9h4l3 3v3h-7M6 18.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM17 18.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
		'cash'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M6 9.5v5M18 9.5v5" stroke="currentColor" stroke-width="1.5"/></svg>',
		'exchange'  => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h13l-3-3M20 16H7l3 3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		'shield'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5 4 5.5v6c0 5 3.4 8.6 8 10 4.6-1.4 8-5 8-10v-6z M8.5 12l2.5 2.5 4.5-5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round"/></svg>',
		'sparkle'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>',
		'bag'       => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1.2 12.2a1 1 0 0 1-1 .8H7.2a1 1 0 0 1-1-.8zM9 8V6a3 3 0 0 1 6 0v2" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
		'search'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>',
	);
	return isset( $icons[ $name ] ) ? '<span class="fr-icon fr-icon-' . esc_attr( $name ) . '">' . $icons[ $name ] . '</span>' : '';
}

require_once FABROVE_CHILD_DIR . '/inc/empty-states.php';
require_once FABROVE_CHILD_DIR . '/inc/checkout.php';
require_once FABROVE_CHILD_DIR . '/inc/account/core.php';
require_once FABROVE_CHILD_DIR . '/inc/account/login.php';
require_once FABROVE_CHILD_DIR . '/inc/account/register.php';
require_once FABROVE_CHILD_DIR . '/inc/account/dashboard.php';
if ( is_admin() ) {
	require_once FABROVE_CHILD_DIR . '/inc/account/admin.php';
}
require_once FABROVE_CHILD_DIR . '/inc/mobile.php';
require_once FABROVE_CHILD_DIR . '/inc/performance.php';
require_once FABROVE_CHILD_DIR . '/inc/seo.php';
require_once FABROVE_CHILD_DIR . '/inc/branding.php';
require_once FABROVE_CHILD_DIR . '/inc/hero.php';

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
	// Minified build (scripts/build-theme.sh) unless SCRIPT_DEBUG is on. Fonts are self-hosted (see CSS @font-face).
	$css = fabrove_asset( 'css/fabrove', 'css' );
	wp_enqueue_style( 'fabrove-child', FABROVE_CHILD_URI . '/assets/' . $css, array( 'kadence-global' ), FABROVE_CHILD_VER . '.' . filemtime( FABROVE_CHILD_DIR . '/assets/' . $css ) );

	$deps = array( 'jquery' );
	if ( function_exists( 'is_woocommerce' ) ) {
		$deps[] = 'wc-add-to-cart';
		// Quick view can contain variable products, so the variation script is needed on listings.
		if ( ( is_woocommerce() || is_front_page() ) && fabrove_has_public_products() ) {
			wp_enqueue_script( 'wc-add-to-cart-variation' );
		}
	}
	$js = fabrove_asset( 'js/fabrove', 'js' );
	wp_enqueue_script(
		'fabrove-child',
		FABROVE_CHILD_URI . '/assets/' . $js,
		$deps,
		FABROVE_CHILD_VER . '.' . filemtime( FABROVE_CHILD_DIR . '/assets/' . $js ),
		array( 'in_footer' => true, 'strategy' => 'defer' )
	);
	wp_localize_script( 'fabrove-child', 'FabRove', array(
		'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
		'qvNonce'     => wp_create_nonce( 'fabrove-quick-view' ),
		'wcAjaxUrl'   => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
		'storeApi'    => esc_url_raw( rest_url( 'wc/store/v1/products' ) ),
		'shopUrl'     => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ),
		'wishlistUrl' => home_url( '/wishlist/' ),
		'i18n'        => array(
			'noResults' => __( 'No products found', 'fabrove-child' ),
			'viewAll'   => __( 'View all results', 'fabrove-child' ),
			'added'     => __( 'Added to cart', 'fabrove-child' ),
			'wishEmpty' => __( 'Your wishlist is empty. Tap the ♡ on any product to save it here.', 'fabrove-child' ),
			'remove'    => __( 'Remove', 'fabrove-child' ),
		),
	) );
}, 20 );

/**
 * Path of a theme asset, preferring the minified build.
 *
 * @param string $base e.g. 'css/fabrove'.
 * @param string $ext  'css' or 'js'.
 */
function fabrove_asset( $base, $ext ) {
	$min = $base . '.min.' . $ext;
	if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( FABROVE_CHILD_DIR . '/assets/' . $min ) ) {
		return $min;
	}
	return $base . '.' . $ext;
}



/* -------------------------------------------------------------------------
 * Announcement bar (above header)
 * ---------------------------------------------------------------------- */
add_action( 'kadence_before_header', function () {
	$items = fabrove_announcements();
	if ( ! $items ) {
		return;
	}
	echo '<div class="fr-announce" role="region" aria-label="' . esc_attr__( 'Shop information', 'fabrove-child' ) . '"><div class="fr-announce__track">';
	foreach ( array_values( $items ) as $i => $text ) {
		printf( '<p class="fr-announce__item%s">%s</p>', 0 === $i ? ' is-active' : '', esc_html( $text ) );
	}
	echo '</div></div>';
}, 5 );

/* -------------------------------------------------------------------------
 * Floating Messenger button + wishlist toast + quick view modal shell
 * ---------------------------------------------------------------------- */
add_action( 'wp_footer', function () {
	?>
	<a class="fr-float-msg" href="<?php echo fabrove_messenger_url(); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Chat with us on Messenger', 'fabrove-child' ); ?>">
		<?php echo fabrove_icon( 'messenger' ); ?><span class="fr-float-msg__label"><?php esc_html_e( 'Order on Messenger', 'fabrove-child' ); ?></span>
	</a>
	<div class="fr-modal" id="fr-modal" hidden>
		<div class="fr-modal__backdrop" data-fr-close></div>
		<div class="fr-modal__dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Product details', 'fabrove-child' ); ?>">
			<button type="button" class="fr-modal__close" data-fr-close aria-label="<?php esc_attr_e( 'Close', 'fabrove-child' ); ?>"><?php echo fabrove_icon( 'close' ); ?></button>
			<div class="fr-modal__body"></div>
		</div>
	</div>
	<div class="fr-toast" role="status" aria-live="polite"></div>
	<?php
} );

/* -------------------------------------------------------------------------
 * Shortcodes for the homepage (used inside Gutenberg shortcode blocks)
 * ---------------------------------------------------------------------- */

/**
 * [fabrove_slider type="new|best|sale" limit="8" title="New Arrivals" link="/shop/"]
 */
add_shortcode( 'fabrove_slider', function ( $atts ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$a = shortcode_atts( array(
		'type'  => 'new',
		'limit' => 8,
		'title' => '',
		'sub'   => '',
		'link'  => '',
	), $atts, 'fabrove_slider' );

	$args = array(
		'status'     => 'publish',
		'limit'      => absint( $a['limit'] ),
		'visibility' => 'catalog',
		'return'     => 'ids',
	);
	if ( 'best' === $a['type'] ) {
		$args['orderby']  = 'meta_value_num';
		$args['meta_key'] = 'total_sales'; // phpcs:ignore
		$args['order']    = 'DESC';
	} elseif ( 'sale' === $a['type'] ) {
		$args['include'] = wc_get_product_ids_on_sale() ?: array( 0 );
	} else {
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
	}
	$ids = wc_get_products( $args );
	if ( ! $ids ) {
		return '';
	}

	ob_start();
	echo '<section class="fr-slider fr-reveal" data-fr-slider>';
	if ( $a['title'] ) {
		echo '<div class="fr-section-head">';
		echo '<div><h2 class="fr-section-title">' . esc_html( $a['title'] ) . '</h2>';
		if ( $a['sub'] ) {
			echo '<p class="fr-section-sub">' . esc_html( $a['sub'] ) . '</p>';
		}
		echo '</div><div class="fr-slider__nav">';
		echo '<button type="button" class="fr-slider__btn" data-dir="-1" aria-label="' . esc_attr__( 'Previous', 'fabrove-child' ) . '">' . fabrove_icon( 'arrow-l' ) . '</button>';
		echo '<button type="button" class="fr-slider__btn" data-dir="1" aria-label="' . esc_attr__( 'Next', 'fabrove-child' ) . '">' . fabrove_icon( 'arrow-r' ) . '</button>';
		if ( $a['link'] ) {
			echo '<a class="fr-link-arrow" href="' . esc_url( $a['link'] ) . '">' . esc_html__( 'View all', 'fabrove-child' ) . '</a>';
		}
		echo '</div></div>';
	}
	echo '<div class="woocommerce fr-slider__viewport">';
	wc_set_loop_prop( 'name', 'fabrove_slider' );
	wc_set_loop_prop( 'columns', 4 );
	woocommerce_product_loop_start();
	foreach ( $ids as $id ) {
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore
		setup_postdata( $GLOBALS['post'] );
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	wp_reset_postdata();
	wc_reset_loop();
	echo '</div></section>';
	return ob_get_clean();
} );

/**
 * [fabrove_categories slugs="three-piece,kurti,saree"]
 */
add_shortcode( 'fabrove_categories', function ( $atts ) {
	$a     = shortcode_atts( array( 'slugs' => 'three-piece,kurti,saree' ), $atts, 'fabrove_categories' );
	$slugs = array_filter( array_map( 'sanitize_title', explode( ',', $a['slugs'] ) ) );
	$bn    = array(
		'three-piece' => 'থ্রি-পিস',
		'kurti'       => 'কুর্তি',
		'saree'       => 'শাড়ি',
		'western'     => 'ওয়েস্টার্ন',
	);
	ob_start();
	echo '<div class="fr-cats">';
	foreach ( $slugs as $i => $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		// The first card is the mobile LCP element: no reveal fade, eager + high priority (it is also preloaded in <head>).
		$first = ! isset( $shown );
		$shown = true;
		$iattr = array( 'class' => 'fr-cat__img', 'sizes' => FABROVE_CAT_SIZES );
		if ( $first ) {
			$iattr['loading']       = 'eager';
			$iattr['fetchpriority'] = 'high';
		} else {
			$iattr['loading'] = 'lazy'; // off-screen in the phone scroller; would steal bandwidth from the LCP image
		}
		$img = $thumb ? wp_get_attachment_image( $thumb, 'woocommerce_single', false, $iattr ) : wc_placeholder_img( 'woocommerce_single', array( 'class' => 'fr-cat__img' ) );
		printf(
			'<a class="fr-cat%7$s" style="--fr-delay:%1$dms" href="%2$s">%3$s<span class="fr-cat__shade"></span><span class="fr-cat__text"><span class="fr-cat__bn" lang="bn">%4$s</span><span class="fr-cat__name">%5$s</span><span class="fr-cat__cta">%6$s →</span></span></a>',
			(int) $i * 120,
			esc_url( get_term_link( $term ) ),
			$img, // phpcs:ignore
			esc_html( isset( $bn[ $slug ] ) ? $bn[ $slug ] : '' ),
			esc_html( $term->name ),
			esc_html__( 'Shop now', 'fabrove-child' ),
			$first ? '' : ' fr-reveal'
		);
	}
	echo '</div>';
	return ob_get_clean();
} );

/**
 * [fabrove_trust compact="0"]
 */
add_shortcode( 'fabrove_trust', function ( $atts ) {
	$a     = shortcode_atts( array( 'compact' => '0' ), $atts, 'fabrove_trust' );
	$items = array(
		array( 'truck', __( 'Fast delivery', 'fabrove-child' ), 'ঢাকায় ৳৭০ · ঢাকার বাইরে ৳১৩০' ),
		array( 'cash', __( 'Cash on Delivery', 'fabrove-child' ), 'পণ্য হাতে পেয়ে টাকা দিন' ),
		array( 'exchange', __( 'Easy exchange', 'fabrove-child' ), 'ভুল বা ত্রুটিপূর্ণ পণ্যে ৩ দিনে এক্সচেঞ্জ' ),
		array( 'shield', __( 'Secure payment', 'fabrove-child' ), 'bKash · Nagad · Rocket' ),
	);
	$out = '<ul class="fr-trust' . ( '1' === $a['compact'] ? ' fr-trust--compact' : '' ) . '">';
	foreach ( $items as $i => $it ) {
		$out .= sprintf(
			'<li class="fr-trust__item fr-reveal" style="--fr-delay:%1$dms">%2$s<span><strong>%3$s</strong><small lang="bn">%4$s</small></span></li>',
			(int) $i * 100,
			fabrove_icon( $it[0] ),
			esc_html( $it[1] ),
			esc_html( $it[2] )
		);
	}
	return $out . '</ul>';
} );

/**
 * [fabrove_wishlist] — rendered client-side from localStorage.
 */
add_shortcode( 'fabrove_wishlist', function () {
	return '<div class="fr-wishlist-page woocommerce" data-fr-wishlist-page><div class="fr-wl-skel" aria-busy="true"><div><div class="fr-skel is-img"></div><div class="fr-skel fr-skel-line"></div></div><div><div class="fr-skel is-img"></div><div class="fr-skel fr-skel-line"></div></div></div></div>';
} );

/* -------------------------------------------------------------------------
 * Product cards: quick view + wishlist buttons, badges
 * ---------------------------------------------------------------------- */
add_action( 'woocommerce_before_shop_loop_item', function () {
	global $product;
	if ( ! $product ) {
		return;
	}
	echo '<div class="fr-card-actions">';
	printf(
		'<button type="button" class="fr-wish-btn" data-fr-wish="%1$d" aria-pressed="false" aria-label="%2$s">%3$s</button>',
		(int) $product->get_id(),
		esc_attr__( 'Add to wishlist', 'fabrove-child' ),
		fabrove_icon( 'heart' ) // phpcs:ignore
	);
	printf(
		'<button type="button" class="fr-qv-btn" data-fr-quickview="%1$d" aria-label="%2$s">%3$s<span>%4$s</span></button>',
		(int) $product->get_id(),
		esc_attr__( 'Quick view', 'fabrove-child' ),
		fabrove_icon( 'eye' ), // phpcs:ignore
		esc_html__( 'Quick view', 'fabrove-child' )
	);
	echo '</div>';
	if ( $product->get_date_created() && $product->get_date_created()->getTimestamp() > time() - 21 * DAY_IN_SECONDS && ! $product->is_on_sale() ) {
		echo '<span class="fr-badge fr-badge--new">' . esc_html__( 'New', 'fabrove-child' ) . '</span>';
	}
}, 5 );

// Nicer sale badge with percentage.
add_filter( 'woocommerce_sale_flash', function ( $html, $post, $product ) {
	$pct = 0;
	if ( $product && $product->is_type( 'simple' ) && $product->get_regular_price() > 0 ) {
		$pct = round( 100 - ( (float) $product->get_sale_price() / (float) $product->get_regular_price() ) * 100 );
	}
	$label = $pct > 0 ? sprintf( '-%d%%', $pct ) : __( 'Sale', 'fabrove-child' );
	return '<span class="onsale fr-badge fr-badge--sale">' . esc_html( $label ) . '</span>';
}, 10, 3 );

/* -------------------------------------------------------------------------
 * Quick view (AJAX)
 * ---------------------------------------------------------------------- */
function fabrove_quick_view() {
	// Read-only public data, but still require a valid nonce (cache-safe: the action is not "woocommerce-*",
	// so WooCommerce's guest-session nonce user does not apply and cached pages keep valid nonces for 12 h).
	if ( ! check_ajax_referer( 'fabrove-quick-view', 'nonce', false ) ) {
		wp_send_json_error( array( 'reason' => 'nonce' ), 403 );
	}
	$id      = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
	$product = $id ? wc_get_product( $id ) : null;
	if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
		wp_send_json_error( null, 404 );
	}
	$GLOBALS['post']    = get_post( $id ); // phpcs:ignore
	$GLOBALS['product'] = $product; // phpcs:ignore
	setup_postdata( $GLOBALS['post'] );

	ob_start();
	echo '<div class="fr-qv product">';
	echo '<div class="fr-qv__media">';
	$ids = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
	if ( $ids ) {
		echo '<div class="fr-qv__track">';
		foreach ( array_slice( $ids, 0, 6 ) as $img_id ) {
			echo wp_get_attachment_image( $img_id, 'woocommerce_single', false, array( 'sizes' => '(max-width: 767px) 90vw, 420px' ) );
		}
		echo '</div>';
	} else {
		echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore
	}
	echo '</div><div class="fr-qv__summary summary entry-summary">';
	echo '<h2 class="fr-qv__title">' . esc_html( $product->get_name() ) . '</h2>';
	echo '<p class="price">' . $product->get_price_html() . '</p>'; // phpcs:ignore
	if ( $product->get_short_description() ) {
		echo '<div class="fr-qv__desc">' . wp_kses_post( wpautop( $product->get_short_description() ) ) . '</div>';
	}
	woocommerce_template_single_add_to_cart();
	echo '<a class="fr-link-arrow" href="' . esc_url( $product->get_permalink() ) . '">' . esc_html__( 'View full details', 'fabrove-child' ) . '</a>';
	echo '</div></div>';
	wp_reset_postdata();
	wp_send_json_success( array( 'html' => ob_get_clean() ) );
}
add_action( 'wp_ajax_fabrove_quick_view', 'fabrove_quick_view' );
add_action( 'wp_ajax_nopriv_fabrove_quick_view', 'fabrove_quick_view' );

/* -------------------------------------------------------------------------
 * Shop archive: mobile filter button
 * ---------------------------------------------------------------------- */
add_action( 'woocommerce_before_shop_loop', function () {
	if ( is_active_sidebar( 'sidebar-primary' ) ) {
		echo '<button type="button" class="fr-filter-toggle" data-fr-filter-toggle aria-expanded="false">' . fabrove_icon( 'filter' ) . esc_html__( 'Filter', 'fabrove-child' ) . '</button>'; // phpcs:ignore
	}
}, 15 );

/* -------------------------------------------------------------------------
 * Single product: size guide, Messenger/WhatsApp order, trust, sticky bar
 * ---------------------------------------------------------------------- */
function fabrove_needs_size_guide( $product ) {
	return $product && ! has_term( 'saree', 'product_cat', $product->get_id() );
}

add_action( 'woocommerce_before_add_to_cart_form', function () {
	global $product;
	if ( fabrove_needs_size_guide( $product ) ) {
		echo '<button type="button" class="fr-size-guide-btn" data-fr-sizeguide>' . fabrove_icon( 'ruler' ) . esc_html__( 'Size guide', 'fabrove-child' ) . '</button>'; // phpcs:ignore
	}
} );

add_action( 'woocommerce_after_add_to_cart_form', function () {
	global $product;
	if ( ! $product || ! is_product() ) {
		return;
	}
	$text = sprintf( "আমি এই পণ্যটি অর্ডার করতে চাই / I want to order: %s\n%s", $product->get_name(), $product->get_permalink() );
	echo '<div class="fr-order-chat">';
	echo '<span class="fr-order-chat__label" lang="bn">' . esc_html( 'অথবা চ্যাটে অর্ডার করুন' ) . '</span>';
	echo '<div class="fr-order-chat__btns">';
	echo '<a class="fr-chat-btn fr-chat-btn--msg" target="_blank" rel="noopener" href="' . fabrove_messenger_url() . '">' . fabrove_icon( 'messenger' ) . esc_html__( 'Messenger', 'fabrove-child' ) . '</a>'; // phpcs:ignore
	echo '<a class="fr-chat-btn fr-chat-btn--wa" target="_blank" rel="noopener" href="' . fabrove_whatsapp_url( $text ) . '">' . fabrove_icon( 'whatsapp' ) . esc_html__( 'WhatsApp', 'fabrove-child' ) . '</a>'; // phpcs:ignore
	echo '</div></div>';
	echo do_shortcode( '[fabrove_trust compact="1"]' );
}, 20 );

// Wishlist heart next to product title.
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	printf(
		'<button type="button" class="fr-wish-btn fr-wish-btn--single" data-fr-wish="%1$d" aria-pressed="false">%2$s<span>%3$s</span></button>',
		(int) $product->get_id(),
		fabrove_icon( 'heart' ), // phpcs:ignore
		esc_html__( 'Save to wishlist', 'fabrove-child' )
	);
}, 31 );

add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product ) {
		return;
	}
	// Sticky mobile add-to-cart bar.
	if ( $product->is_purchasable() && $product->is_in_stock() ) {
		echo '<div class="fr-sticky-atc" aria-hidden="true">';
		echo '<div class="fr-sticky-atc__info">' . wp_get_attachment_image( $product->get_image_id(), 'woocommerce_gallery_thumbnail' );
		echo '<div><span class="fr-sticky-atc__name">' . esc_html( $product->get_name() ) . '</span><span class="fr-sticky-atc__price">' . wp_kses_post( $product->get_price_html() ) . '</span></div></div>';
		echo '<button type="button" class="button fr-sticky-atc__btn" data-fr-sticky-atc tabindex="-1">' . esc_html( $product->is_type( 'simple' ) ? __( 'Add to cart', 'fabrove-child' ) : __( 'Choose size', 'fabrove-child' ) ) . '</button>';
		echo '</div>';
	}
}, 5 );

// Size guide content (inert template for the modal; also used by quick view).
add_action( 'wp_footer', function () {
	if ( ! function_exists( 'is_woocommerce' ) || ! ( is_woocommerce() || is_front_page() ) ) {
		return;
	}
	{
		?>
		<template id="fr-size-guide-tpl">
			<div class="fr-size-guide">
				<h2><?php esc_html_e( 'Size guide', 'fabrove-child' ); ?> <span lang="bn">· সাইজ গাইড</span></h2>
				<p class="fr-muted" lang="bn">মাপ ইঞ্চিতে। বুকের মাপ নিয়ে নিচের টেবিল থেকে সাইজ বেছে নিন। দুই সাইজের মাঝে হলে বড়টি নিন।</p>
				<div class="fr-table-wrap"><table>
					<thead><tr><th><?php esc_html_e( 'Size', 'fabrove-child' ); ?></th><th><?php esc_html_e( 'Chest', 'fabrove-child' ); ?></th><th><?php esc_html_e( 'Waist', 'fabrove-child' ); ?></th><th><?php esc_html_e( 'Hip', 'fabrove-child' ); ?></th><th><?php esc_html_e( 'Kameez length', 'fabrove-child' ); ?></th></tr></thead>
					<tbody>
						<tr><td>S</td><td>36</td><td>30</td><td>38</td><td>42</td></tr>
						<tr><td>M</td><td>38</td><td>32</td><td>40</td><td>43</td></tr>
						<tr><td>L</td><td>40</td><td>34</td><td>42</td><td>44</td></tr>
						<tr><td>XL</td><td>42</td><td>36</td><td>44</td><td>45</td></tr>
						<tr><td>XXL</td><td>44</td><td>38</td><td>46</td><td>46</td></tr>
					</tbody>
				</table></div>
				<p class="fr-muted"><?php esc_html_e( 'Not sure? Message us your measurements and we will help you choose.', 'fabrove-child' ); ?></p>
				<a class="fr-chat-btn fr-chat-btn--msg" target="_blank" rel="noopener" href="<?php echo fabrove_messenger_url(); ?>"><?php echo fabrove_icon( 'messenger' ); ?><?php esc_html_e( 'Ask on Messenger', 'fabrove-child' ); ?></a>
			</div>
		</template>
		<?php
	}
}, 5 );

add_filter( 'body_class', function ( $classes ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$classes[] = 'fr-has-sticky-atc';
	}
	return $classes;
} );

// Related products: 4 items, 4 columns.
add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );

/* -------------------------------------------------------------------------
 * Performance
 * ---------------------------------------------------------------------- */
// New uploads: generate WebP sub-sizes instead of JPEG/PNG (no plugin needed).
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
} );
add_filter( 'wp_editor_set_quality', function ( $q, $mime ) {
	return 'image/webp' === $mime ? 80 : $q;
}, 10, 2 );

// Remove emoji scripts (saves a request on every page).
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
