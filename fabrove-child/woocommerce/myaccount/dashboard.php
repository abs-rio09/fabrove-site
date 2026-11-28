<?php
/**
 * My Account dashboard → FabRove "Account Information" card.
 *
 * Overrides woocommerce/templates/myaccount/dashboard.php
 *
 * @package fabrove-child
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;

$fr_user   = wp_get_current_user();
$fr_email  = fabrove_visible_email( $fr_user->user_email );
$fr_mobile = (string) get_user_meta( $fr_user->ID, FABROVE_MOBILE_META, true );
$fr_dob    = fabrove_get_dob( $fr_user->ID );
$fr_edit   = wc_get_account_endpoint_url( 'edit-account' );
$fr_rows   = array(
	__( 'Customer ID', 'fabrove-child' )   => fabrove_get_customer_id( $fr_user->ID ),
	__( 'First name', 'fabrove-child' )    => $fr_user->first_name,
	__( 'Last name', 'fabrove-child' )     => $fr_user->last_name,
	__( 'Email', 'fabrove-child' )         => $fr_email,
	__( 'Mobile number', 'fabrove-child' ) => $fr_mobile,
	__( 'Date of birth', 'fabrove-child' ) => $fr_dob ? date_i18n( 'j F Y', strtotime( $fr_dob ) ) : '',
);
?>
<section class="fr-acc-card" aria-labelledby="fr-acc-title">
	<header class="fr-acc-card__head">
		<h2 class="fr-acc-card__title" id="fr-acc-title"><?php esc_html_e( 'Account Information', 'fabrove-child' ); ?></h2>
		<a class="fr-acc-btn" href="<?php echo esc_url( $fr_edit ); ?>"><?php esc_html_e( 'Edit', 'fabrove-child' ); ?></a>
	</header>
	<dl class="fr-acc-list">
		<?php foreach ( $fr_rows as $fr_label => $fr_value ) : ?>
			<div class="fr-acc-list__row">
				<dt><?php echo esc_html( $fr_label ); ?></dt>
				<dd><?php echo '' !== (string) $fr_value ? esc_html( $fr_value ) : '<span class="fr-acc-empty">' . esc_html__( 'Not added', 'fabrove-child' ) . '</span>'; ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
	<p class="fr-acc-card__foot">
		<a class="fr-acc-link" href="<?php echo esc_url( $fr_edit . '#fr-password' ); ?>"><?php esc_html_e( 'Change password', 'fabrove-child' ); ?></a>
	</p>
</section>
<?php
/**
 * My Account dashboard.
 *
 * @since 2.6.0
 */
do_action( 'woocommerce_account_dashboard' );
