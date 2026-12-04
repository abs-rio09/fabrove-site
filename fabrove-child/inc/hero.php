<?php
/**
 * Homepage hero "Silk & Stitch": injects the light animated background
 * (template-parts/hero-silk.html — inline SVG, styled and animated in fabrove.css)
 * into the cover block with class `fr-hero`, right after its background layer.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/cover' !== $block['blockName'] || empty( $block['attrs']['className'] )
		|| false === strpos( ' ' . $block['attrs']['className'] . ' ', ' fr-hero ' )
		|| false !== strpos( $html, 'fr-silk' ) ) {
		return $html;
	}
	static $silk = null;
	if ( null === $silk ) {
		$silk = (string) file_get_contents( FABROVE_CHILD_DIR . '/template-parts/hero-silk.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local static markup.
		$silk = preg_replace( '/>\s+</', '><', trim( $silk ) ); // strip whitespace between tags
	}
	return preg_replace( '#(<span aria-hidden="true" class="wp-block-cover__background[^>]*></span>)#', '$1' . $silk, $html, 1 );
}, 20, 2 );

/*
 * The hero's Bangla line is above the fold: preload its font on the homepage so the paragraph
 * doesn't re-wrap (and shift the page) when Hind Siliguri swaps in. Same file the page loads anyway.
 */
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( FABROVE_CHILD_URI . '/assets/fonts/hind-siliguri-bengali-400.woff2' )
		);
	}
}, 2 );

/*
 * LCP: on phones the first category card (not the text hero) is the largest element in the viewport.
 * Preload its image so it downloads right after the CSS instead of when the parser reaches it.
 * Same srcset/sizes as the <img> (FABROVE_CAT_SIZES), so the browser reuses the preloaded file.
 */
add_action( 'wp_head', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$slug    = 'three-piece'; // shortcode default
	$content = (string) get_post_field( 'post_content', (int) get_option( 'page_on_front' ) );
	if ( preg_match( '/\[fabrove_categories[^\]]*slugs="([^"]+)"/', $content, $m ) ) {
		$slug = sanitize_title( strtok( $m[1], ',' ) );
	}
	$term  = get_term_by( 'slug', $slug, 'product_cat' );
	$thumb = $term ? (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) : 0;
	if ( ! $thumb ) {
		return;
	}
	$src    = wp_get_attachment_image_url( $thumb, 'woocommerce_single' );
	$srcset = wp_get_attachment_image_srcset( $thumb, 'woocommerce_single' );
	if ( $src ) {
		printf(
			'<link rel="preload" as="image" href="%s"%s imagesizes="%s" fetchpriority="high">' . "\n",
			esc_url( $src ),
			$srcset ? ' imagesrcset="' . esc_attr( $srcset ) . '"' : '',
			esc_attr( FABROVE_CAT_SIZES )
		);
	}
}, 1 );
