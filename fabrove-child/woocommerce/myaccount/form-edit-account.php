<?php
/**
 * Edit account form — FabRove: first/last name, email (optional for mobile-only accounts), mobile,
 * date of birth, password change. No "display name" field (it follows the first name).
 * Saved by WooCommerce (WC_Form_Handler::save_account_details) + inc/account/dashboard.php.
 *
 * Overrides woocommerce/templates/myaccount/form-edit-account.php
 *
 * @package fabrove-child
 * @version 11.0.0
 */

defined( 'ABSPATH' ) || exit;

$fr_mobile_only = fabrove_is_placeholder_email( $user->user_email );
$fr_mobile      = (string) get_user_meta( $user->ID, FABROVE_MOBILE_META, true );
$fr_req         = '&nbsp;<span class="required" aria-hidden="true">*</span>';

do_action( 'woocommerce_before_edit_account_form' );
?>

<form class="woocommerce-EditAccountForm edit-account fr-acc-form" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >

	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>

	<h2 class="fr-acc-card__title"><?php esc_html_e( 'Edit account information', 'fabrove-child' ); ?></h2>

	<p class="fr-acc-cid"><?php esc_html_e( 'Customer ID', 'fabrove-child' ); ?> <strong><?php echo esc_html( fabrove_get_customer_id( $user->ID ) ); ?></strong></p>

	<p class="woocommerce-form-row woocommerce-form-row--first form-row form-row-first">
		<label for="account_first_name"><?php esc_html_e( 'First name', 'woocommerce' ); ?><?php echo $fr_req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" aria-required="true" />
	</p>
	<p class="woocommerce-form-row woocommerce-form-row--last form-row form-row-last">
		<label for="account_last_name"><?php esc_html_e( 'Last name (optional)', 'fabrove-child' ); ?></label>
		<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" />
	</p>
	<div class="clear"></div>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="account_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?><?php echo $fr_mobile_only ? '' : $fr_req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="email" class="woocommerce-Input woocommerce-Input--email input-text" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( fabrove_visible_email( $user->user_email ) ); ?>" <?php echo $fr_mobile_only ? 'aria-describedby="account_email_hint"' : 'aria-required="true"'; ?> />
		<?php if ( $fr_mobile_only ) : ?>
			<span class="fr-field__hint" id="account_email_hint"><?php esc_html_e( 'Optional. Add one to get order emails and reset your password yourself.', 'fabrove-child' ); ?></span>
		<?php endif; ?>
	</p>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="account_mobile"><?php esc_html_e( 'Mobile number', 'fabrove-child' ); ?><?php echo $fr_mobile_only ? $fr_req : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
		<input type="tel" inputmode="tel" class="woocommerce-Input input-text" name="account_mobile" id="account_mobile" autocomplete="tel" maxlength="17" placeholder="01XXXXXXXXX" value="<?php echo esc_attr( $fr_mobile ); ?>" />
	</p>

	<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
		<label for="account_dob"><?php esc_html_e( 'Date of birth (optional)', 'fabrove-child' ); ?></label>
		<input type="date" class="woocommerce-Input input-text" name="account_dob" id="account_dob" min="1900-01-01" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( fabrove_get_dob( $user->ID ) ); ?>" />
	</p>

	<?php
		/**
		 * Hook where additional fields should be rendered.
		 *
		 * @since 8.7.0
		 */
		do_action( 'woocommerce_edit_account_form_fields' );
	?>

	<fieldset id="fr-password">
		<legend><?php esc_html_e( 'Change password', 'fabrove-child' ); ?></legend>

		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password_current"><?php esc_html_e( 'Current password (leave blank to leave unchanged)', 'woocommerce' ); ?></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_current" id="password_current" autocomplete="current-password" />
		</p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password_1"><?php esc_html_e( 'New password (leave blank to leave unchanged)', 'woocommerce' ); ?></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_1" id="password_1" autocomplete="new-password" />
		</p>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="password_2"><?php esc_html_e( 'Confirm new password', 'woocommerce' ); ?></label>
			<input type="password" class="woocommerce-Input woocommerce-Input--password input-text" name="password_2" id="password_2" autocomplete="new-password" />
		</p>
	</fieldset>
	<div class="clear"></div>

	<?php
		/**
		 * My Account edit account form.
		 *
		 * @since 2.6.0
		 */
		do_action( 'woocommerce_edit_account_form' );
	?>

	<p class="fr-acc-form__actions">
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<button type="submit" class="woocommerce-Button button<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="save_account_details" value="<?php esc_attr_e( 'Save changes', 'woocommerce' ); ?>"><?php esc_html_e( 'Save changes', 'woocommerce' ); ?></button>
		<a class="fr-acc-link" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'Cancel', 'fabrove-child' ); ?></a>
		<input type="hidden" name="action" value="save_account_details" />
	</p>

	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
