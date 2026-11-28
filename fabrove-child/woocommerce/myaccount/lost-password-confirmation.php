<?php
/**
 * Lost password confirmation — FabRove card.
 *
 * Overrides woocommerce/templates/myaccount/lost-password-confirmation.php
 *
 * @package fabrove-child
 * @version 3.9.0
 */

defined( 'ABSPATH' ) || exit;

ob_start();
do_action( 'woocommerce_before_lost_password_confirmation_message' );
?>
<p class="fr-auth__text"><?php echo esc_html( apply_filters( 'woocommerce_lost_password_confirmation_message', esc_html__( 'If an account uses that email address, a reset link is on its way. It can take several minutes — please wait at least 10 minutes before asking for another one.', 'fabrove-child' ) ) ); ?></p>
<p class="fr-auth__hint">
	<?php esc_html_e( 'No email after 10 minutes? Check your spam folder, or', 'fabrove-child' ); ?>
	<a href="<?php echo fabrove_messenger_url(); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url inside. ?>" target="_blank" rel="noopener"><?php esc_html_e( 'message us on Messenger', 'fabrove-child' ); ?></a>.
</p>
<?php
do_action( 'woocommerce_after_lost_password_confirmation_message' );
$fr_body = ob_get_clean();
$fr_foot = '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">← ' . esc_html__( 'Back to login', 'fabrove-child' ) . '</a>';
echo fabrove_auth_card( '', __( 'Check your email', 'fabrove-child' ), '', $fr_body, $fr_foot ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
