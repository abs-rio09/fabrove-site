<?php
/**
 * Customer accounts: Page 4 — My Account when logged in.
 *   Sidebar: Account Information · Address Book · Order History · Wishlist · Logout, then "Need help?" → Messenger.
 *   Account Information (dashboard): Customer ID (read-only), names, email, mobile, date of birth, EDIT, Change password.
 *   Edit (WooCommerce's edit-account endpoint): adds mobile + date of birth, email optional for mobile-only accounts,
 *   duplicate checks for email and mobile. Templates: woocommerce/myaccount/dashboard.php + form-edit-account.php.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

const FABROVE_DOB_META = '_fabrove_dob';

/* Sidebar items (WooCommerce endpoints underneath). Downloads and payment methods are not used by this shop. */
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	$out = array(
		'dashboard'    => __( 'Account Information', 'fabrove-child' ),
		'edit-address' => __( 'Address Book', 'fabrove-child' ),
		'orders'       => __( 'Order History', 'fabrove-child' ),
		'fr-wishlist'  => __( 'Wishlist', 'fabrove-child' ),
	);
	foreach ( $items as $key => $label ) {
		// keep anything a plugin adds (except the ones replaced above)
		if ( ! isset( $out[ $key ] ) && ! in_array( $key, array( 'downloads', 'payment-methods', 'edit-account', 'customer-logout' ), true ) ) {
			$out[ $key ] = $label;
		}
	}
	$out['customer-logout'] = __( 'Logout', 'fabrove-child' );
	return $out;
}, 20 );

/* "Wishlist" is our /wishlist/ page, not a WooCommerce endpoint. */
add_filter( 'woocommerce_get_endpoint_url', function ( $url, $endpoint ) {
	return 'fr-wishlist' === $endpoint ? home_url( '/wishlist/' ) : $url;
}, 10, 2 );

/* Editing account details counts as "Account Information" in the sidebar. */
add_filter( 'woocommerce_account_menu_item_classes', function ( $classes, $endpoint ) {
	if ( 'dashboard' === $endpoint && is_wc_endpoint_url( 'edit-account' ) ) {
		$classes[] = 'is-active';
	}
	return $classes;
}, 10, 2 );

add_action( 'woocommerce_after_account_navigation', function () {
	?>
	<div class="fr-acc-help">
		<p class="fr-acc-help__title"><?php esc_html_e( 'Need help?', 'fabrove-child' ); ?></p>
		<a class="fr-acc-help__link" href="<?php echo fabrove_messenger_url(); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url inside. ?>" target="_blank" rel="noopener"><?php echo fabrove_icon( 'messenger' ); // phpcs:ignore ?><?php esc_html_e( 'Contact Us', 'fabrove-child' ); ?></a>
	</div>
	<?php
} );

/** Date of birth stored as Y-m-d, or ''. */
function fabrove_get_dob( $user_id ) {
	$dob = (string) get_user_meta( (int) $user_id, FABROVE_DOB_META, true );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $dob ) ? $dob : '';
}

/** Valid date of birth (Y-m-d, real date, between 1900 and today) or ''. */
function fabrove_clean_dob( $raw ) {
	$raw = trim( (string) $raw );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
		return '';
	}
	return ( (int) $m[1] >= 1900 && $raw <= wp_date( 'Y-m-d' ) ) ? $raw : '';
}

/* Welcome message after creating an account. */
add_action( 'woocommerce_account_content', function () {
	if ( empty( $_GET['welcome'] ) || ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$cid = fabrove_get_customer_id( get_current_user_id() );
	echo '<div class="woocommerce-message fr-acc-welcome" role="status">';
	/* translators: %s customer ID */
	echo esc_html( sprintf( __( 'Welcome to FabRove! Your account is ready. Your Customer ID is %s.', 'fabrove-child' ), $cid ) );
	echo '</div>';
}, 5 );

/* -------------------------------------------------------------------------
 * Edit account: email optional for mobile-only accounts, mobile + date of birth, no "display name" field.
 * ---------------------------------------------------------------------- */
add_filter( 'woocommerce_save_account_details_required_fields', function ( $fields ) {
	unset( $fields['account_display_name'] );
	unset( $fields['account_last_name'] ); // last name is optional
	$user = wp_get_current_user();
	if ( $user && fabrove_is_placeholder_email( $user->user_email ) ) {
		unset( $fields['account_email'] ); // mobile-only account: email may stay empty
	}
	return $fields;
} );

add_action( 'woocommerce_save_account_details_errors', function ( $errors, $user ) {
	// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce verified save_account_details just before this hook.
	$current = get_userdata( $user->ID );
	$first   = isset( $_POST['account_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['account_first_name'] ) ) : '';
	$user->display_name = '' !== $first ? $first : $current->display_name;

	$raw_mobile = isset( $_POST['account_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['account_mobile'] ) ) : '';
	$mobile     = '' !== $raw_mobile ? fabrove_canonical_mobile( $raw_mobile ) : '';
	if ( '' !== $raw_mobile && '' === $mobile ) {
		$errors->add( 'fr_mobile', __( 'Please enter a valid Bangladeshi mobile number, like 01XXXXXXXXX (11 digits).', 'fabrove-child' ) );
	} elseif ( '' !== $mobile ) {
		$other = fabrove_get_user_by_mobile( $mobile );
		if ( $other && (int) $other->ID !== (int) $user->ID ) {
			$errors->add( 'fr_mobile', __( 'This mobile number is already used by another account.', 'fabrove-child' ) );
		}
	}
	$email_after = isset( $user->user_email ) ? $user->user_email : $current->user_email;
	if ( fabrove_is_placeholder_email( $email_after ) && '' === $mobile ) {
		$errors->add( 'fr_mobile', __( 'Please keep a mobile number or add an email — you need one of them to log in.', 'fabrove-child' ) );
	}
	if ( isset( $user->user_email ) && fabrove_is_placeholder_email( $user->user_email ) && $user->user_email !== $current->user_email ) {
		$errors->add( 'fr_email', __( 'Please provide a valid email address.', 'fabrove-child' ) );
	}
	$raw_dob = isset( $_POST['account_dob'] ) ? sanitize_text_field( wp_unslash( $_POST['account_dob'] ) ) : '';
	if ( '' !== $raw_dob && '' === fabrove_clean_dob( $raw_dob ) ) {
		$errors->add( 'fr_dob', __( 'Please enter a valid date of birth.', 'fabrove-child' ) );
	}
	// phpcs:enable
}, 10, 2 );

add_action( 'woocommerce_save_account_details', function ( $user_id ) {
	// phpcs:disable WordPress.Security.NonceVerification -- runs only after WooCommerce's nonce check and our validation passed.
	$raw_mobile = isset( $_POST['account_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['account_mobile'] ) ) : '';
	$mobile     = fabrove_canonical_mobile( $raw_mobile );
	if ( '' !== $mobile ) {
		update_user_meta( $user_id, FABROVE_MOBILE_META, $mobile );
		if ( '' === (string) get_user_meta( $user_id, 'billing_phone', true ) ) {
			update_user_meta( $user_id, 'billing_phone', $mobile );
		}
	} elseif ( '' === $raw_mobile ) {
		delete_user_meta( $user_id, FABROVE_MOBILE_META );
	}
	$dob = fabrove_clean_dob( isset( $_POST['account_dob'] ) ? sanitize_text_field( wp_unslash( $_POST['account_dob'] ) ) : '' );
	if ( '' !== $dob ) {
		update_user_meta( $user_id, FABROVE_DOB_META, $dob );
	} else {
		delete_user_meta( $user_id, FABROVE_DOB_META );
	}
	// A real email replaces the placeholder: use it for order emails too.
	$u = get_userdata( $user_id );
	if ( $u && ! fabrove_is_placeholder_email( $u->user_email ) && '' === (string) get_user_meta( $user_id, 'billing_email', true ) ) {
		update_user_meta( $user_id, 'billing_email', $u->user_email );
	}
	// phpcs:enable
} );

/* Never show the placeholder address: checkout email field and the billing address card. */
add_filter( 'woocommerce_checkout_get_value', function ( $value, $input ) {
	return ( 'billing_email' === $input && fabrove_is_placeholder_email( $value ) ) ? '' : $value;
}, 10, 2 );
add_filter( 'woocommerce_customer_get_billing_email', function ( $value ) {
	return fabrove_is_placeholder_email( $value ) ? '' : $value;
} );

/* WooCommerce 11 "Confirm your email to link past orders" prompt: pointless for mobile-only accounts (placeholder email). */
add_filter( 'woocommerce_customer_email_verification_should_show_prompt', function ( $show, $user_id ) {
	$u = get_userdata( (int) $user_id );
	return ( $u && fabrove_is_placeholder_email( $u->user_email ) ) ? false : $show;
}, 10, 2 );

/* WooCommerce copies the account email into an empty order billing email on every save (WC_Order::save →
   maybe_set_user_billing_email). For mobile-only accounts that is the placeholder: keep the order's email empty. */
add_action( 'woocommerce_before_order_object_save', function ( $order ) {
	if ( $order instanceof WC_Order && fabrove_is_placeholder_email( $order->get_billing_email( 'edit' ) ) ) {
		$order->set_billing_email( '' );
	}
} );

/* Address Book: checkout delivers to the billing address only (inc/checkout.php), so show one "Delivery address".
   Display only — WooCommerce shipping settings are not changed. */
add_filter( 'woocommerce_my_account_get_addresses', function ( $addresses ) {
	return isset( $addresses['billing'] ) ? array( 'billing' => __( 'Delivery address', 'fabrove-child' ) ) : $addresses;
}, 20 );

/*
 * Sidebar greeting: Kadence shows a Gravatar photo + "Update Profile Photo" link to gravatar.com (an outside request with a
 * hash of the customer's email, and confusing for shoppers). Replace it with a local initial + name + Customer ID.
 */
add_action( 'woocommerce_before_account_navigation', function () {
	global $wp_filter;
	if ( empty( $wp_filter['woocommerce_before_account_navigation']->callbacks[20] ) ) {
		return;
	}
	foreach ( $wp_filter['woocommerce_before_account_navigation']->callbacks[20] as $cb ) {
		if ( is_array( $cb['function'] ) && isset( $cb['function'][1] ) && 'myaccount_nav_avatar' === $cb['function'][1] ) {
			remove_action( 'woocommerce_before_account_navigation', $cb['function'], 20 );
		}
	}
}, 1 );
add_action( 'woocommerce_before_account_navigation', function () {
	$user = wp_get_current_user();
	if ( ! $user->ID ) {
		return;
	}
	$name    = '' !== $user->first_name ? $user->first_name : $user->display_name;
	$initial = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) : strtoupper( substr( $name, 0, 1 ) );
	$cid     = fabrove_get_customer_id( $user->ID );
	?>
	<div class="fr-acc-hello">
		<span class="fr-acc-hello__initial" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
		<span class="fr-acc-hello__text">
			<?php /* translators: %s first name */ ?>
			<span class="fr-acc-hello__name"><?php echo esc_html( sprintf( __( 'Hi, %s', 'fabrove-child' ), $name ) ); ?></span>
			<?php if ( $cid ) : ?><span class="fr-acc-hello__id"><?php echo esc_html( $cid ); ?></span><?php endif; ?>
		</span>
	</div>
	<?php
}, 20 );

/* Address Book edit form: WooCommerce pre-fills billing email with the account email → never show/save the placeholder.
   Email is optional there, same as at checkout (inc/checkout.php). */
add_filter( 'woocommerce_address_to_edit', function ( $address, $load_address ) {
	if ( 'billing' === $load_address && isset( $address['billing_email'] ) ) {
		$address['billing_email']['required'] = false;
		if ( fabrove_is_placeholder_email( isset( $address['billing_email']['value'] ) ? $address['billing_email']['value'] : '' ) ) {
			$address['billing_email']['value'] = '';
		}
	}
	return $address;
}, 20, 2 );
add_filter( 'woocommerce_billing_fields', function ( $fields ) {
	if ( isset( $fields['billing_email'] ) && is_wc_endpoint_url( 'edit-address' ) ) {
		$fields['billing_email']['required'] = false;
	}
	return $fields;
}, 10000 );
