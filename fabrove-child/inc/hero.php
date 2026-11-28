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
