<?php
/**
 * Customer accounts in wp-admin: Customer ID + mobile columns in Users, search by
 * Customer ID (FR-000001 / 000001 / 1) or mobile number (any format), read-only ID on the profile.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'manage_users_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'username' === $key ) {
			$out['fr_customer_id'] = __( 'Customer ID', 'fabrove-child' );
			$out['fr_mobile']      = __( 'Mobile', 'fabrove-child' );
		}
	}
	return $out;
} );

add_filter( 'manage_users_custom_column', function ( $value, $column, $user_id ) {
	if ( 'fr_customer_id' === $column ) {
		$cid = fabrove_get_customer_id( $user_id );
		return $cid ? '<code>' . esc_html( $cid ) . '</code>' : '—';
	}
	if ( 'fr_mobile' === $column ) {
		$m = (string) get_user_meta( $user_id, FABROVE_MOBILE_META, true );
		return $m ? esc_html( $m ) : '—';
	}
	return $value;
}, 10, 3 );

add_action( 'admin_head-users.php', function () {
	echo '<style>.column-fr_customer_id{width:9em}.column-fr_mobile{width:9em}</style>';
} );

/* Search: Customer ID or mobile number → match the meta instead of the default columns. */
add_action( 'pre_get_users', function ( $query ) {
	if ( ! is_admin() || ! current_user_can( 'list_users' ) ) {
		return;
	}
	$term = trim( (string) $query->get( 'search' ), '* ' );
	if ( '' === $term ) {
		return;
	}
	$meta = null;
	if ( preg_match( '/^(?:FR-?)?0*(\d{1,9})$/i', $term, $m ) && strlen( $term ) < 10 ) {
		$meta = array( FABROVE_CID_META, fabrove_format_customer_id( $m[1] ) );
	} elseif ( '' !== ( $mobile = fabrove_canonical_mobile( $term ) ) ) {
		$meta = array( FABROVE_MOBILE_META, $mobile );
	}
	if ( $meta ) {
		$query->set( 'search', '' );
		$query->set( 'meta_query', array( array( 'key' => $meta[0], 'value' => $meta[1] ) ) );
	}
} );

/* Profile screen: show the ID read-only (it has no input, so it can't be edited). */
$fabrove_cid_row = function ( $user ) {
	$cid = fabrove_get_customer_id( $user->ID );
	$mob = (string) get_user_meta( $user->ID, FABROVE_MOBILE_META, true );
	?>
	<h2><?php esc_html_e( 'FabRove customer', 'fabrove-child' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr><th><?php esc_html_e( 'Customer ID', 'fabrove-child' ); ?></th><td><code><?php echo esc_html( $cid ? $cid : '—' ); ?></code> <span class="description"><?php esc_html_e( 'Permanent, cannot be changed.', 'fabrove-child' ); ?></span></td></tr>
		<tr><th><?php esc_html_e( 'Account mobile', 'fabrove-child' ); ?></th><td><?php echo esc_html( $mob ? $mob : '—' ); ?></td></tr>
		<?php if ( fabrove_is_placeholder_email( $user->user_email ) ) : ?>
			<tr><th><?php esc_html_e( 'Email', 'fabrove-child' ); ?></th><td><span class="description"><?php esc_html_e( 'Mobile-only account: the email above is an internal placeholder and never receives mail. Reset the password here with "Set New Password" when the customer asks.', 'fabrove-child' ); ?></span></td></tr>
		<?php endif; ?>
	</table>
	<?php
};
add_action( 'show_user_profile', $fabrove_cid_row );
add_action( 'edit_user_profile', $fabrove_cid_row );
