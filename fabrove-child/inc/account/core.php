<?php
/**
 * Customer accounts: shared core.
 *  - client IP + simple rate limiter
 *  - mobile number lookup (stored as 01XXXXXXXXX in user meta `_fabrove_mobile`)
 *  - permanent Customer IDs (FR-000001), atomic counter, never reused / editable
 *  - placeholder emails (…@….invalid) for mobile-only accounts: never mailed
 *  - no page caching for account, cart and checkout
 *
 * Phone helpers fabrove_normalize_bd_phone() / fabrove_is_valid_bd_phone() live in inc/checkout.php.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

const FABROVE_CID_META    = '_fabrove_customer_id';
const FABROVE_MOBILE_META = '_fabrove_mobile';
const FABROVE_CID_SEQ     = 'fabrove_customer_id_seq';

/* -------------------------------------------------------------------------
 * Client IP + rate limiting
 * ---------------------------------------------------------------------- */

/**
 * Visitor IP. The site is reached through the Cloudflare tunnel, so the real IP is in CF-Connecting-IP
 * (same source Limit Login Attempts uses).
 */
function fabrove_client_ip() {
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $key ) {
		if ( ! empty( $_SERVER[ $key ] ) ) {
			$ip = trim( wp_unslash( $_SERVER[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}
	return '0.0.0.0';
}

/**
 * Fixed-window rate limit. Counts one hit and says whether it is still allowed.
 *
 * @param string $bucket Name of the action, e.g. "lookup".
 * @param int    $max    Allowed hits per window.
 * @param int    $window Window length in seconds.
 * @param string $key    What to count by (default: visitor IP).
 * @return bool True if allowed.
 */
function fabrove_rate_limit( $bucket, $max, $window, $key = '' ) {
	$name = 'fr_rl_' . $bucket . '_' . md5( '' !== $key ? $key : fabrove_client_ip() );
	$hits = (int) get_transient( $name );
	if ( $hits >= $max ) {
		return false;
	}
	set_transient( $name, $hits + 1, $window );
	return true;
}

/* -------------------------------------------------------------------------
 * Short-lived sign-in state (between "CONTINUE" and the next step).
 * The browser only holds a random token in an HttpOnly cookie; the email/mobile and
 * the half-filled sign-up data stay on the server in a 20-minute transient.
 * ---------------------------------------------------------------------- */
const FABROVE_STATE_COOKIE = 'fr_auth_state';

function fabrove_state_get() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$token = isset( $_COOKIE[ FABROVE_STATE_COOKIE ] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', (string) $_COOKIE[ FABROVE_STATE_COOKIE ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$data  = 32 === strlen( $token ) ? get_transient( 'fr_as_' . $token ) : false;
	$cache = is_array( $data ) ? $data : array();
	return $cache;
}

/** Replace the state (keeps the same token when there is one). */
function fabrove_state_set( array $data ) {
	$token = isset( $_COOKIE[ FABROVE_STATE_COOKIE ] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', (string) $_COOKIE[ FABROVE_STATE_COOKIE ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 32 !== strlen( $token ) ) {
		$token = wp_generate_password( 32, false, false );
	}
	set_transient( 'fr_as_' . $token, $data, 20 * MINUTE_IN_SECONDS );
	fabrove_state_cookie( $token, time() + 20 * MINUTE_IN_SECONDS );
	$_COOKIE[ FABROVE_STATE_COOKIE ] = $token;
}

function fabrove_state_clear() {
	$token = isset( $_COOKIE[ FABROVE_STATE_COOKIE ] ) ? preg_replace( '/[^a-zA-Z0-9]/', '', (string) $_COOKIE[ FABROVE_STATE_COOKIE ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( 32 === strlen( $token ) ) {
		delete_transient( 'fr_as_' . $token );
	}
	if ( isset( $_COOKIE[ FABROVE_STATE_COOKIE ] ) ) {
		fabrove_state_cookie( '', time() - YEAR_IN_SECONDS );
		unset( $_COOKIE[ FABROVE_STATE_COOKIE ] );
	}
}

function fabrove_state_cookie( $value, $expires ) {
	if ( headers_sent() ) {
		return;
	}
	setcookie(
		FABROVE_STATE_COOKIE,
		$value,
		array(
			'expires'  => $expires,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		)
	);
}

/**
 * Sort an "email or mobile" entry.
 *
 * @return array{type:string,value:string} type = email|mobile|invalid; value = lower-case email or 01XXXXXXXXX.
 */
function fabrove_parse_identifier( $raw ) {
	$raw = trim( (string) $raw );
	if ( false !== strpos( $raw, '@' ) ) {
		$email = strtolower( sanitize_email( $raw ) );
		return ( is_email( $email ) && ! fabrove_is_placeholder_email( $email ) ) ? array( 'type' => 'email', 'value' => $email ) : array( 'type' => 'invalid', 'value' => '' );
	}
	$mobile = fabrove_canonical_mobile( $raw );
	return '' !== $mobile ? array( 'type' => 'mobile', 'value' => $mobile ) : array( 'type' => 'invalid', 'value' => '' );
}

/** Account for a parsed identifier, or null. */
function fabrove_find_account( array $id ) {
	if ( 'email' === $id['type'] ) {
		$u = get_user_by( 'email', $id['value'] );
		return $u ? $u : null;
	}
	return 'mobile' === $id['type'] ? fabrove_get_user_by_mobile( $id['value'] ) : null;
}

/* -------------------------------------------------------------------------
 * Mobile numbers and placeholder emails
 * ---------------------------------------------------------------------- */

/** Canonical mobile (01XXXXXXXXX) or '' when the input is not a valid Bangladeshi mobile number. */
function fabrove_canonical_mobile( $raw ) {
	$num = fabrove_normalize_bd_phone( $raw );
	return fabrove_is_valid_bd_phone( $num ) ? $num : '';
}

/** User with this account mobile number, or null. */
function fabrove_get_user_by_mobile( $canonical ) {
	if ( '' === $canonical ) {
		return null;
	}
	$ids = get_users(
		array(
			'meta_key'    => FABROVE_MOBILE_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => $canonical, // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'      => 1,
			'fields'      => 'ID',
			'count_total' => false,
		)
	);
	return $ids ? get_user_by( 'id', (int) $ids[0] ) : null;
}

/** True for the internal address given to mobile-only accounts (reserved .invalid TLD — undeliverable). */
function fabrove_is_placeholder_email( $email ) {
	return (bool) preg_match( '/\.invalid$/i', trim( (string) $email ) );
}

/** New placeholder address, e.g. m-3f9a…@no-email.fabrove.invalid */
function fabrove_new_placeholder_email() {
	return 'm-' . strtolower( wp_generate_password( 16, false, false ) ) . '@no-email.fabrove.invalid';
}

/** Email to show the customer: '' for placeholders. */
function fabrove_visible_email( $email ) {
	return fabrove_is_placeholder_email( $email ) ? '' : (string) $email;
}

/* Never send mail to a placeholder address (covers WordPress, WooCommerce and any plugin). */
add_filter( 'wp_mail', function ( $atts ) {
	$to = is_array( $atts['to'] ) ? $atts['to'] : explode( ',', (string) $atts['to'] );
	$to = array_values( array_filter( array_map( 'trim', $to ), function ( $addr ) {
		return '' !== $addr && ! fabrove_is_placeholder_email( preg_replace( '/^.*<([^>]+)>.*$/', '$1', $addr ) );
	} ) );
	$atts['to'] = $to;
	return $atts;
}, PHP_INT_MAX );
add_filter( 'pre_wp_mail', function ( $return, $atts ) {
	return empty( $atts['to'] ) ? false : $return; // nothing left to send to → do not send
}, PHP_INT_MAX, 2 );

/* -------------------------------------------------------------------------
 * Customer ID  (FR-000001)
 * ---------------------------------------------------------------------- */

/** Next number from the counter. Atomic in MySQL (LAST_INSERT_ID is per connection), so two sign-ups never share one. */
function fabrove_next_customer_number() {
	global $wpdb;
	add_option( FABROVE_CID_SEQ, '0', '', false ); // no-op when it exists
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID( CAST( option_value AS UNSIGNED ) + 1 ) WHERE option_name = %s", FABROVE_CID_SEQ ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_cache_delete( FABROVE_CID_SEQ, 'options' );
	return $n;
}

function fabrove_format_customer_id( $n ) {
	return sprintf( 'FR-%06d', (int) $n );
}

/** The user's Customer ID ('' if none yet). */
function fabrove_get_customer_id( $user_id ) {
	return (string) get_user_meta( (int) $user_id, FABROVE_CID_META, true );
}

/** Give the user a Customer ID if they have none. Returns the ID. */
function fabrove_assign_customer_id( $user_id ) {
	global $wpdb;
	$user_id = (int) $user_id;
	if ( $user_id <= 0 ) {
		return '';
	}
	$existing = fabrove_get_customer_id( $user_id );
	if ( '' !== $existing ) {
		return $existing;
	}
	for ( $try = 0; $try < 5; $try++ ) {
		$cid   = fabrove_format_customer_id( fabrove_next_customer_number() );
		$taken = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1", FABROVE_CID_META, $cid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $taken ) {
			$GLOBALS['fabrove_cid_writing'] = true;
			add_user_meta( $user_id, FABROVE_CID_META, $cid, true );
			$GLOBALS['fabrove_cid_writing'] = false;
			return $cid;
		}
	}
	return '';
}

/* Every new account gets an ID (email, mobile, Facebook, admin-created). */
add_action( 'user_register', 'fabrove_assign_customer_id', 5 );

/* Existing users: one-time backfill, oldest account first. */
add_action( 'init', function () {
	if ( get_option( 'fabrove_cid_backfilled' ) ) {
		return;
	}
	update_option( 'fabrove_cid_backfilled', time(), false );
	foreach ( get_users( array( 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ID' ) ) as $uid ) {
		fabrove_assign_customer_id( $uid );
	}
}, 20 );

/* The ID can never be changed or removed once set (deleting the whole user still works). */
function fabrove_guard_customer_id( $check, $object_id, $meta_key ) {
	if ( FABROVE_CID_META !== $meta_key || ! empty( $GLOBALS['fabrove_cid_writing'] ) ) {
		return $check;
	}
	return false;
}
add_filter( 'add_user_metadata', 'fabrove_guard_customer_id', 1, 3 );
add_filter( 'update_user_metadata', 'fabrove_guard_customer_id', 1, 3 );
add_filter( 'delete_user_metadata', 'fabrove_guard_customer_id', 1, 3 );

/* -------------------------------------------------------------------------
 * Never cache account, cart or checkout (second guard; Cache Enabler also excludes them)
 * ---------------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_account_page' ) && ( is_account_page() || is_cart() || is_checkout() ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
}, 1 );
