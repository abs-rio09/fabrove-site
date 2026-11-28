<?php
/**
 * Reset password form (from the emailed link) — FabRove card.
 * Same field names, hidden key/login and nonce as WooCommerce.
 *
 * Overrides woocommerce/templates/myaccount/form-reset-password.php
 *
 * @package fabrove-child
 * @version 9.2.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_reset_password_form' );

ob_start();
?>
<form method="post" class="woocommerce-ResetPassword lost_reset_password fr-auth__form">
	<p class="fr-field">
		<label for="password_1"><?php esc_html_e( 'New password', 'woocommerce' ); ?></label>
		<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_1" id="password_1" autocomplete="new-password" required aria-required="true" />
	</p>
	<p class="fr-field">
		<label for="password_2"><?php esc_html_e( 'Re-enter new password', 'woocommerce' ); ?></label>
		<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password_2" id="password_2" autocomplete="new-password" required aria-required="true" />
	</p>
	<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>" />
	<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>" />
	<?php do_action( 'woocommerce_resetpassword_form' ); ?>
	<input type="hidden" name="wc_reset_password" value="true" />
	<?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
	<button type="submit" class="fr-auth__btn" value="<?php esc_attr_e( 'Save', 'woocommerce' ); ?>"><?php esc_html_e( 'Save new password', 'fabrove-child' ); ?></button>
</form>
<?php
$fr_body = ob_get_clean();
echo fabrove_auth_card( '', __( 'Choose a new password', 'fabrove-child' ), '', $fr_body, '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">← ' . esc_html__( 'Back to login', 'fabrove-child' ) . '</a>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

do_action( 'woocommerce_after_reset_password_form' );
