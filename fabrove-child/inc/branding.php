<?php
/**
 * FabRove "Stitch Seal" logo.
 *
 * - Header (desktop + mobile): seal mark + "Fab<em>R</em>ove" wordmark, links home.
 *   Replaces Kadence's site_branding / mobile_site_branding output; the Kadence
 *   .site-branding wrapper classes are kept so header layout is unchanged.
 * - Footer: stacked lockup replaces the "FabRove" text in the footer brand widget.
 * - Preloads the 792-byte italic "R" so the wordmark never swaps fonts.
 *
 * Files: assets/logo/*.svg (text converted to paths; built by scripts/logo/build_logo.py).
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

/** URL of a logo asset with a cache-busting version. */
function fabrove_logo_url( $file ) {
	$path = FABROVE_CHILD_DIR . '/assets/logo/' . $file;
	return FABROVE_CHILD_URI . '/assets/logo/' . $file . '?v=' . ( file_exists( $path ) ? filemtime( $path ) : FABROVE_CHILD_VER );
}

/** Wordmark: "Fab" + italic "R" + "ove". Decorative; the link/wrapper carries the accessible name. */
function fabrove_wordmark() {
	return '<span class="fr-logo__word" aria-hidden="true">Fab<em>R</em>ove</span>';
}

/**
 * Header branding markup.
 *
 * @param string $wrap_class Kadence wrapper classes (desktop or mobile variant).
 * @param int    $size       Intrinsic mark size in px (CSS sets the rendered size; 1:1 so no layout shift).
 */
function fabrove_header_branding( $wrap_class, $size ) {
	echo '<div class="' . esc_attr( $wrap_class ) . '">';
	if ( function_exists( 'Kadence\kadence' ) ) {
		\Kadence\kadence()->customizer_quick_link();
	}
	printf(
		'<a class="brand fr-logo" href="%1$s" rel="home" aria-label="%2$s"><img class="fr-logo__mark" src="%3$s" width="%4$d" height="%4$d" alt="" decoding="async">%5$s</a>',
		esc_url( apply_filters( 'kadence_logo_url', home_url( '/' ) ) ),
		esc_attr__( 'FabRove home', 'fabrove-child' ),
		esc_url( fabrove_logo_url( 'mark-dark.svg' ) ),
		(int) $size,
		fabrove_wordmark() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
	);
	echo '</div>';
}

add_action( 'after_setup_theme', function () {
	remove_action( 'kadence_site_branding', 'Kadence\site_branding' );
	remove_action( 'kadence_mobile_site_branding', 'Kadence\mobile_site_branding' );

	add_action( 'kadence_site_branding', function () {
		fabrove_header_branding( 'site-branding branding-layout-standard fr-branding', 44 );
	} );
	add_action( 'kadence_mobile_site_branding', function () {
		fabrove_header_branding( 'site-branding mobile-site-branding branding-layout-standard branding-tablet-layout-standard branding-mobile-layout-standard fr-branding', 36 );
	} );
}, 20 );

/* Footer: swap the "FabRove" text paragraph in the brand widget for the stacked lockup. */
add_filter( 'widget_block_content', function ( $content ) {
	if ( false === strpos( $content, 'fr-footer-brand' ) ) {
		return $content;
	}
	$lockup = sprintf(
		'<div class="fr-footer-logo" role="img" aria-label="FabRove"><img class="fr-footer-logo__mark" src="%s" width="64" height="64" alt="" loading="lazy" decoding="async">%s</div>',
		esc_url( fabrove_logo_url( 'mark-dark.svg' ) ),
		fabrove_wordmark()
	);
	return preg_replace( '#<p class="fr-footer-brand[^"]*">\s*FabRove\s*</p>#', $lockup, $content, 1 );
} );

/*
 * Favicon + app icons: serve the exact pre-rendered PNGs (scripts/logo/render-assets.js) instead of
 * WordPress's resized copies. The WordPress Site Icon (Settings) is the same 512 PNG, so admin,
 * schema.org logo and anything else using get_site_icon_url() stay consistent.
 */
add_filter( 'site_icon_meta_tags', function ( $tags ) {
	return array(
		sprintf( '<link rel="icon" href="%s" type="image/svg+xml">', esc_url( fabrove_logo_url( 'favicon.svg' ) ) ),
		sprintf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">', esc_url( fabrove_logo_url( 'favicon-32.png' ) ) ),
		sprintf( '<link rel="icon" href="%s" sizes="192x192" type="image/png">', esc_url( fabrove_logo_url( 'icon-192.png' ) ) ),
		sprintf( '<link rel="apple-touch-icon" href="%s">', esc_url( fabrove_logo_url( 'apple-touch-icon-180.png' ) ) ),
		sprintf( '<meta name="msapplication-TileImage" content="%s">', esc_url( fabrove_logo_url( 'icon-512.png' ) ) ),
	);
} );

/* The italic "R" is tiny (792 B) and used above the fold on every page: preload it. */
add_action( 'wp_head', function () {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( FABROVE_CHILD_URI . '/assets/fonts/cormorant-garamond-600italic-R.woff2' )
	);
}, 2 );
