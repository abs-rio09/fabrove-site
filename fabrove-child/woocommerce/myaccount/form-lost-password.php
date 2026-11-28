<?php
/**
 * Lost password form — FabRove card (same look as Login).
 * Same field names and nonce as WooCommerce, so WooCommerce's handler does the work.
 *
 * Overrides woocommerce/templates/myaccount/form-lost-password.php
 *
 * @package fabrove-child
 * @version 9.2.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_lost_password_form' );

ob_start();
?>
<form method="post" class="woocommerce-ResetPassword lost_reset_password fr-auth__form">
	<p class="fr-field">
		<label for="user_login"><?php esc_html_e( 'Email address', 'fabrove-child' ); ?></label>
		<input class="woocommerce-Input woocommerce-Input--text input-text" type="text" name="user_login" id="user_login" autocomplete="email" autocapitalize="off" spellcheck="false" placeholder="you@example.com" required aria-required="true" />
	</p>
	<?php do_action( 'woocommerce_lostpassword_form' ); ?>
	<p class="fr-auth__hint">
		<?php esc_html_e( 'Signed up with a mobile number only? We reset passwords by hand —', 'fabrove-child' ); ?>
		<a href="<?php echo fabrove_messenger_url(); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url inside. ?>" target="_blank" rel="noopener"><?php esc_html_e( 'message us on Messenger', 'fabrove-child' ); ?></a>.
	</p>
	<input type="hidden" name="wc_reset_password" value="true" />
	<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
	<button type="submit" class="fr-auth__btn" value="<?php esc_attr_e( 'Reset password', 'woocommerce' ); ?>"><?php esc_html_e( 'Send reset link', 'fabrove-child' ); ?></button>
</form>
<?php
$fr_body = ob_get_clean();
$fr_foot = '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">← ' . esc_html__( 'Back to login', 'fabrove-child' ) . '</a>';
echo fabrove_auth_card( '', __( 'Forgot password?', 'fabrove-child' ), __( 'Enter the email address of your account and we will email you a link to choose a new password.', 'fabrove-child' ), $fr_body, $fr_foot ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.

do_action( 'woocommerce_after_lost_password_form' );
