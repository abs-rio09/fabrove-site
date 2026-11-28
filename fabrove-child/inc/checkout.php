<?php
/**
 * Bangladesh-friendly classic checkout: fewer fields, BD phone validation.
 * Payment gateways and their settings are not touched.
 *
 * Fields: Full name · Mobile number · District · Area/Thana · Full address · Email (optional) · Note (optional)
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalise a Bangladeshi mobile number to 01XXXXXXXXX.
 * Accepts +8801…, 8801…, 01…, with spaces/dashes and Bangla digits.
 *
 * @param string $raw Raw input.
 * @return string Normalised number (may still be invalid).
 */
function fabrove_normalize_bd_phone( $raw ) {
	$raw = strtr( (string) $raw, array( '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9' ) );
	$num = preg_replace( '/\D+/', '', $raw );
	if ( 0 === strpos( $num, '880' ) ) {
		$num = substr( $num, 2 );
	}
	return $num;
}

function fabrove_is_valid_bd_phone( $num ) {
	return (bool) preg_match( '/^01[3-9]\d{8}$/', $num );
}

/* Address field labels/visibility for Bangladesh (checkout + My account). */
add_filter( 'woocommerce_get_country_locale', function ( $locale ) {
	$locale['BD'] = array_merge(
		isset( $locale['BD'] ) ? $locale['BD'] : array(),
		array(
			'postcode'  => array( 'required' => false, 'hidden' => true ),
			'state'     => array( 'label' => __( 'District', 'fabrove-child' ), 'required' => true, 'priority' => 30 ),
			'city'      => array( 'label' => __( 'Area / Thana', 'fabrove-child' ), 'required' => true, 'priority' => 40 ),
			'address_1' => array( 'label' => __( 'Full address', 'fabrove-child' ), 'placeholder' => __( 'House, road, area, landmark', 'fabrove-child' ), 'priority' => 50 ),
			'address_2' => array( 'required' => false, 'hidden' => true ),
			'phone'     => array( 'label' => __( 'Mobile number', 'fabrove-child' ), 'required' => true, 'priority' => 20 ),
		)
	);
	return $locale;
} );

/* WooCommerce's address JS also applies a default phone locale (from the "Phone: optional" setting) — override it. */
add_filter( 'woocommerce_get_country_locale_default', function ( $locale ) {
	$locale['phone'] = array_merge(
		isset( $locale['phone'] ) ? $locale['phone'] : array(),
		array( 'label' => __( 'Mobile number', 'fabrove-child' ), 'required' => true, 'priority' => 20 )
	);
	return $locale;
} );

/* Checkout fields. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
	$b = &$fields['billing'];

	unset( $b['billing_last_name'], $b['billing_company'], $b['billing_address_2'], $b['billing_postcode'] );

	if ( isset( $b['billing_first_name'] ) ) {
		$b['billing_first_name']['label']        = __( 'Full name', 'fabrove-child' );
		$b['billing_first_name']['placeholder']  = __( 'Your name', 'fabrove-child' );
		$b['billing_first_name']['class']        = array( 'form-row-wide' );
		$b['billing_first_name']['autocomplete'] = 'name';
		$b['billing_first_name']['priority']     = 10;
	}
	if ( isset( $b['billing_phone'] ) ) {
		$b['billing_phone']['label']             = __( 'Mobile number', 'fabrove-child' );
		$b['billing_phone']['placeholder']       = '01XXXXXXXXX';
		$b['billing_phone']['required']          = true;
		$b['billing_phone']['priority']          = 20;
		$b['billing_phone']['class']             = array( 'form-row-wide' );
		$b['billing_phone']['custom_attributes'] = array(
			'inputmode' => 'tel',
			'maxlength' => '17',
		);
		$b['billing_phone']['description']       = __( 'We will call this number to confirm your order.', 'fabrove-child' );
	}
	if ( isset( $b['billing_email'] ) ) {
		$b['billing_email']['label']    = __( 'Email', 'fabrove-child' );
		$b['billing_email']['required'] = false;
		$b['billing_email']['priority'] = 90;
		$b['billing_email']['class']    = array( 'form-row-wide' );
	}
	if ( isset( $b['billing_state'] ) ) {
		// Recalculate the delivery charge as soon as the district is picked
		// (WooCommerce otherwise waits until area + address are filled too).
		$b['billing_state']['class']   = isset( $b['billing_state']['class'] ) ? (array) $b['billing_state']['class'] : array();
		$b['billing_state']['class'][] = 'update_totals_on_change';
	}
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label']       = __( 'Note', 'fabrove-child' );
		$fields['order']['order_comments']['placeholder'] = __( 'Delivery time, size question, anything else…', 'fabrove-child' );
	}
	return $fields;
}, 9999 );

/* Deliver to the billing address — no separate shipping form. */
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );

/* Normalise + validate the phone number on submit. */
add_filter( 'woocommerce_process_checkout_field_billing_phone', function ( $value ) {
	return fabrove_normalize_bd_phone( $value );
} );
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	$phone = isset( $data['billing_phone'] ) ? fabrove_normalize_bd_phone( $data['billing_phone'] ) : '';
	if ( '' !== $phone && ! fabrove_is_valid_bd_phone( $phone ) ) {
		$errors->add(
			'validation',
			__( '<strong>Mobile number</strong> must be a Bangladeshi number like 01XXXXXXXXX (11 digits).', 'fabrove-child' ),
			array( 'id' => 'billing_phone' )
		);
	}
}, 10, 2 );

/* Without a last name WooCommerce still works; the phone is always required. */
add_filter( 'woocommerce_billing_fields', function ( $fields ) {
	if ( isset( $fields['billing_last_name'] ) ) {
		$fields['billing_last_name']['required'] = false;
	}
	if ( isset( $fields['billing_phone'] ) ) {
		$fields['billing_phone']['required'] = true;
		$fields['billing_phone']['priority'] = 20;
	}
	return $fields;
}, 9999 );

/* Small reassurance block above the payment methods. */
add_action( 'woocommerce_review_order_before_payment', function () {
	echo '<p class="fr-checkout-note" lang="bn">' . esc_html( 'অর্ডার কনফার্ম করতে আমরা আপনাকে ফোন করব। ক্যাশ অন ডেলিভারিতে পণ্য হাতে পেয়ে টাকা দিন।' ) . '</p>';
} );
