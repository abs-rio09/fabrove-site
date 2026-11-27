<?php
/**
 * Branded 404 page (overrides Kadence template part).
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="error fr-404">
	<div class="fr-404__inner">
		<p class="fr-404__code" aria-hidden="true">404</p>
		<h1 class="fr-404__title"><?php esc_html_e( 'This page has slipped off the rail', 'fabrove-child' ); ?></h1>
		<p class="fr-404__text" lang="bn"><?php echo esc_html( 'দুঃখিত, আপনি যে পেজটি খুঁজছেন সেটি পাওয়া যায়নি। নিচে খুঁজে দেখুন অথবা আমাদের কালেকশন দেখুন।' ); ?></p>
		<?php echo fabrove_product_search_form(); // phpcs:ignore ?>
		<div class="fr-empty__actions">
			<a class="button fr-btn fr-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'fabrove-child' ); ?></a>
			<a class="button fr-btn fr-btn--ghost" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Visit the shop', 'fabrove-child' ); ?></a>
		</div>
		<?php
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'slug' => array( 'three-piece', 'kurti', 'saree' ), 'hide_empty' => false ) );
		if ( $terms && ! is_wp_error( $terms ) ) {
			echo '<nav class="fr-empty__chips" aria-label="' . esc_attr__( 'Categories', 'fabrove-child' ) . '">';
			foreach ( $terms as $t ) {
				echo '<a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a>';
			}
			echo '</nav>';
		}
		?>
	</div>
</section>
