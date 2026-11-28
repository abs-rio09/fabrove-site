<?php
/**
 * Customer accounts: Page 3 — Create an account (two steps on the same card).
 *   1/2  First name · Last name (optional) · Mobile · Email (at least one of mobile/email) → CONTINUE
 *   2/2  Password + confirm → CREATE ACCOUNT
 *
 * Step-1 data waits on the server (fabrove_state_*), never in the URL.
 * Protection: nonces, honeypot + minimum fill time, 5 new accounts per hour per IP,
 * duplicate checks (email case-insensitive, mobile in any format: 01…, +880…, 880…, Bangla digits)
 * repeated right before creating, plus a short lock so two simultaneous sign-ups can't both pass.
 *
 * Mobile-only accounts get an internal placeholder email (see core.php) that never receives mail.
 * Nothing here links past guest orders to the new account.
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

const FABROVE_SIGNUPS_PER_HOUR = 5;
const FABROVE_MIN_PASSWORD     = 8;

/** Signed "form shown at" stamp for the minimum-fill-time check. */
function fabrove_form_stamp() {
	$t = (string) time();
	return $t . '.' . substr( wp_hash( 'fr_reg_' . $t ), 0, 16 );
}

/** True when the stamp is genuine and the form was open for at least $min seconds (bots submit instantly) and at most 2 h. */
function fabrove_form_stamp_ok( $stamp, $min = 2 ) {
	$parts = explode( '.', (string) $stamp );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) || ! hash_equals( substr( wp_hash( 'fr_reg_' . $parts[0] ), 0, 16 ), $parts[1] ) ) {
		return false;
	}
	$age = time() - (int) $parts[0];
	return $age >= $min && $age <= 2 * HOUR_IN_SECONDS;
}

/** Honeypot field: hidden from people (CSS + aria-hidden), bots fill it. */
function fabrove_honeypot_html() {
	return '<p class="fr-hp" aria-hidden="true"><label for="fr-company">Company</label><input type="text" id="fr-company" name="fr_company" value="" tabindex="-1" autocomplete="off"></p>'
		. '<input type="hidden" name="fr_ts" value="' . esc_attr( fabrove_form_stamp() ) . '">';
}

/**
 * Validate the sign-up details. Returns [clean data, errors] — errors keyed by field id.
 *
 * @param array $in Raw values (first, last, mobile, email).
 */
function fabrove_validate_signup( array $in ) {
	$d   = array(
		'first'  => sanitize_text_field( isset( $in['first'] ) ? $in['first'] : '' ),
		'last'   => sanitize_text_field( isset( $in['last'] ) ? $in['last'] : '' ),
		'mobile' => '',
		'email'  => '',
	);
	$err = array();
	$raw_mobile = trim( (string) ( isset( $in['mobile'] ) ? $in['mobile'] : '' ) );
	$raw_email  = trim( (string) ( isset( $in['email'] ) ? $in['email'] : '' ) );

	if ( '' === $d['first'] ) {
		$err['fr-first'] = __( 'Please enter your first name.', 'fabrove-child' );
	} elseif ( mb_strlen( $d['first'] ) > 50 ) {
		$err['fr-first'] = __( 'First name is too long.', 'fabrove-child' );
	}
	if ( mb_strlen( $d['last'] ) > 50 ) { // last name is optional (many customers use one name)
		$err['fr-last'] = __( 'Last name is too long.', 'fabrove-child' );
	}
	if ( '' === $raw_mobile && '' === $raw_email ) {
		$err['fr-mobile'] = __( 'Please enter a mobile number or an email address (at least one).', 'fabrove-child' );
	}
	if ( '' !== $raw_mobile ) {
		$d['mobile'] = fabrove_canonical_mobile( $raw_mobile );
		if ( '' === $d['mobile'] ) {
			$err['fr-mobile'] = __( 'Please enter a valid Bangladeshi mobile number, like 01XXXXXXXXX (11 digits).', 'fabrove-child' );
		} elseif ( fabrove_get_user_by_mobile( $d['mobile'] ) ) {
			$err['fr-mobile'] = __( 'An account with this mobile number already exists. Please log in instead.', 'fabrove-child' );
		}
	}
	if ( '' !== $raw_email ) {
		$d['email'] = strtolower( sanitize_email( $raw_email ) );
		if ( ! is_email( $d['email'] ) || fabrove_is_placeholder_email( $d['email'] ) ) {
			$err['fr-email'] = __( 'Please enter a valid email address.', 'fabrove-child' );
		} elseif ( email_exists( $d['email'] ) ) {
			$err['fr-email'] = __( 'An account with this email already exists. Please log in instead.', 'fabrove-child' );
		}
	}
	return array( $d, $err );
}

/* -------------------------------------------------------------------------
 * Handlers (wp_loaded, before WooCommerce's form handlers)
 * ---------------------------------------------------------------------- */
add_action( 'wp_loaded', function () {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['fr_auth_action'] ) || is_user_logged_in() ) { // phpcs:ignore
		return;
	}
	$action = sanitize_key( wp_unslash( $_POST['fr_auth_action'] ) );
	if ( 'register1' !== $action && 'register2' !== $action ) {
		return;
	}
	$nonce = isset( $_POST['fabrove_register_nonce'] ) ? sanitize_key( wp_unslash( $_POST['fabrove_register_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'fabrove_' . $action ) ) {
		wc_add_notice( __( 'Your session expired. Please try again.', 'fabrove-child' ), 'error' );
		return;
	}
	// Step 2 needs a valid step-1 session already, so no minimum time there (password managers fill it instantly).
	$bot = ! empty( $_POST['fr_company'] ) || ! fabrove_form_stamp_ok( isset( $_POST['fr_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_ts'] ) ) : '', 'register1' === $action ? 2 : 0 );
	if ( $bot ) {
		wc_add_notice( __( 'Please wait a moment and try again.', 'fabrove-child' ), 'error' );
		return;
	}

	if ( 'register1' === $action ) {
		list( $data, $err ) = fabrove_validate_signup(
			array(
				'first'  => isset( $_POST['fr_first'] ) ? wp_unslash( $_POST['fr_first'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in fabrove_validate_signup().
				'last'   => isset( $_POST['fr_last'] ) ? wp_unslash( $_POST['fr_last'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'mobile' => isset( $_POST['fr_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_mobile'] ) ) : '',
				'email'  => isset( $_POST['fr_email'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_email'] ) ) : '',
			)
		);
		if ( $err ) {
			foreach ( $err as $field => $msg ) {
				wc_add_notice( $msg, 'error', array( 'id' => $field ) );
			}
			$GLOBALS['fabrove_form_errors'] = $err;
			return;
		}
		fabrove_state_set( array( 'reg' => $data ) );
		wp_safe_redirect( fabrove_account_url( array( 'action' => 'register', 'step' => '2' ) ) );
		exit;
	}

	// Step 2: create the account.
	$state = fabrove_state_get();
	if ( empty( $state['reg'] ) ) {
		wc_add_notice( __( 'Your sign-up session expired. Please enter your details again.', 'fabrove-child' ), 'error' );
		return; // the view falls back to step 1
	}
	$pass1 = isset( $_POST['fr_pass1'] ) ? (string) wp_unslash( $_POST['fr_pass1'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- passwords are not sanitized.
	$pass2 = isset( $_POST['fr_pass2'] ) ? (string) wp_unslash( $_POST['fr_pass2'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( strlen( $pass1 ) < FABROVE_MIN_PASSWORD ) {
		/* translators: %d minimum length */
		wc_add_notice( sprintf( __( 'Password must be at least %d characters.', 'fabrove-child' ), FABROVE_MIN_PASSWORD ), 'error', array( 'id' => 'fr-pass1' ) );
		$GLOBALS['fabrove_form_errors'] = array( 'fr-pass1' => 1 );
		return;
	}
	if ( $pass1 !== $pass2 ) {
		wc_add_notice( __( 'The two passwords do not match.', 'fabrove-child' ), 'error', array( 'id' => 'fr-pass2' ) );
		$GLOBALS['fabrove_form_errors'] = array( 'fr-pass2' => 1 );
		return;
	}
	if ( ! fabrove_rate_limit( 'signup', FABROVE_SIGNUPS_PER_HOUR, HOUR_IN_SECONDS ) ) {
		wc_add_notice( __( 'Too many new accounts from this connection. Please try again in an hour, or message us on Messenger.', 'fabrove-child' ), 'error' );
		return;
	}

	$result = fabrove_create_customer( $state['reg'], $pass1 );
	if ( is_wp_error( $result ) ) {
		wc_add_notice( $result->get_error_message(), 'error' ); // shown on step 2; "Edit" goes back to step 1
		return;
	}
	fabrove_state_clear();
	wc_set_customer_auth_cookie( $result );
	wp_safe_redirect( fabrove_account_url( array( 'welcome' => '1' ) ) );
	exit;
}, 15 );

/**
 * Create the customer. Re-checks duplicates under a short lock.
 *
 * @param array  $d        Clean data from fabrove_validate_signup().
 * @param string $password Password.
 * @return int|WP_Error User ID.
 */
function fabrove_create_customer( array $d, $password ) {
	// Lock on the mobile / email so two simultaneous requests can't both create it.
	// add_option() is an INSERT on a unique key: only one request wins.
	$locks = array();
	foreach ( array( $d['mobile'], $d['email'] ) as $key ) {
		if ( '' === $key ) {
			continue;
		}
		$name = 'fr_reg_lock_' . md5( $key );
		$held = (int) get_option( $name, 0 );
		if ( $held && $held < time() - 60 ) {
			delete_option( $name ); // stale lock from a crashed request
		}
		if ( ! add_option( $name, time(), '', false ) ) {
			fabrove_release_locks( $locks );
			return new WP_Error( 'fr_busy', __( 'This account is being created right now. Please wait a few seconds and log in.', 'fabrove-child' ) );
		}
		$locks[] = $name;
	}

	list( , $err ) = fabrove_validate_signup( $d );
	if ( $err ) {
		fabrove_release_locks( $locks );
		return new WP_Error( 'fr_duplicate', reset( $err ) );
	}

	$email    = '' !== $d['email'] ? $d['email'] : fabrove_new_placeholder_email();
	$args     = array(
		'first_name'   => $d['first'],
		'last_name'    => $d['last'],
		'display_name' => $d['first'],
	);
	$username = wc_create_new_customer_username( '' !== $d['email'] ? $d['email'] : 'customer@fabrove.invalid', $args );
	$user_id  = wc_create_new_customer( $email, $username, $password, $args );

	if ( ! is_wp_error( $user_id ) ) {
		if ( '' !== $d['mobile'] ) {
			update_user_meta( $user_id, FABROVE_MOBILE_META, $d['mobile'] );
			update_user_meta( $user_id, 'billing_phone', $d['mobile'] );
		}
		update_user_meta( $user_id, 'billing_first_name', $d['first'] );
		update_user_meta( $user_id, 'billing_last_name', $d['last'] );
		if ( '' !== $d['email'] ) {
			update_user_meta( $user_id, 'billing_email', $d['email'] );
		}
		update_user_meta( $user_id, 'billing_country', 'BD' );
	}
	fabrove_release_locks( $locks );
	return $user_id;
}

function fabrove_release_locks( array $locks ) {
	foreach ( $locks as $name ) {
		delete_option( $name );
	}
}

/* -------------------------------------------------------------------------
 * Views
 * ---------------------------------------------------------------------- */

/** One labelled field with optional error state. */
function fabrove_auth_field( $id, $name, $label, $value, $attrs = '', $hint = '' ) {
	$errs    = isset( $GLOBALS['fabrove_form_errors'] ) ? (array) $GLOBALS['fabrove_form_errors'] : array();
	$invalid = isset( $errs[ $id ] ) ? ' aria-invalid="true"' : '';
	$hint_id = $hint ? $id . '-hint' : '';
	return '<p class="fr-field"><label for="' . esc_attr( $id ) . '">' . $label . '</label>'
		. '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . $attrs . $invalid . ( $hint_id ? ' aria-describedby="' . esc_attr( $hint_id ) . '"' : '' ) . '>'
		. ( $hint ? '<span class="fr-field__hint" id="' . esc_attr( $hint_id ) . '">' . esc_html( $hint ) . '</span>' : '' ) . '</p>';
}

/** Page 3, step 1/2. */
function fabrove_auth_view_register() {
	$state = fabrove_state_get();
	$saved = isset( $state['reg'] ) ? $state['reg'] : array();
	$pre   = isset( $state['prefill'] ) ? $state['prefill'] : array();
	// phpcs:disable WordPress.Security.NonceVerification -- values are only echoed back into the fields.
	$v = array(
		'first'  => isset( $_POST['fr_first'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_first'] ) ) : ( isset( $saved['first'] ) ? $saved['first'] : '' ),
		'last'   => isset( $_POST['fr_last'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_last'] ) ) : ( isset( $saved['last'] ) ? $saved['last'] : '' ),
		'mobile' => isset( $_POST['fr_mobile'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_mobile'] ) ) : ( isset( $saved['mobile'] ) ? $saved['mobile'] : ( isset( $pre['type'] ) && 'mobile' === $pre['type'] ? $pre['value'] : '' ) ),
		'email'  => isset( $_POST['fr_email'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_email'] ) ) : ( isset( $saved['email'] ) ? $saved['email'] : ( isset( $pre['type'] ) && 'email' === $pre['type'] ? $pre['value'] : '' ) ),
	);
	$is_new = ! empty( $_GET['new'] ) && $pre;
	// phpcs:enable
	$req = ' <span class="fr-req" aria-hidden="true">*</span>';
	ob_start();
	?>
	<form class="fr-auth__form" method="post" action="<?php echo esc_url( fabrove_account_url( array( 'action' => 'register' ) ) ); ?>" novalidate>
		<div class="fr-auth__pair">
			<?php
			echo fabrove_auth_field( 'fr-first', 'fr_first', esc_html__( 'First name', 'fabrove-child' ) . $req, $v['first'], 'type="text" autocomplete="given-name" maxlength="50" required aria-required="true"' ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo fabrove_auth_field( 'fr-last', 'fr_last', esc_html__( 'Last name (optional)', 'fabrove-child' ), $v['last'], 'type="text" autocomplete="family-name" maxlength="50"' ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
		</div>
		<?php
		echo fabrove_auth_field( 'fr-mobile', 'fr_mobile', esc_html__( 'Mobile number', 'fabrove-child' ), $v['mobile'], 'type="tel" inputmode="tel" autocomplete="tel" maxlength="17" placeholder="01XXXXXXXXX"' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo fabrove_auth_field( 'fr-email', 'fr_email', esc_html__( 'Email', 'fabrove-child' ), $v['email'], 'type="email" autocomplete="email" autocapitalize="off" spellcheck="false" placeholder="you@example.com"', __( 'Mobile number or email — at least one. You can log in with either.', 'fabrove-child' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo fabrove_honeypot_html(); // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'fabrove_register1', 'fabrove_register_nonce' );
		?>
		<input type="hidden" name="fr_auth_action" value="register1">
		<button type="submit" class="fr-auth__btn"><?php esc_html_e( 'Continue', 'fabrove-child' ); ?></button>
	</form>
	<?php
	$body = ob_get_clean() . fabrove_auth_facebook_block();
	$foot = esc_html__( 'Already have an account?', 'fabrove-child' ) . ' <a href="' . esc_url( fabrove_account_url() ) . '">' . esc_html__( 'Login now', 'fabrove-child' ) . '</a>';
	$lead = $is_new ? __( 'We couldn’t find an account with that — create one in a minute.', 'fabrove-child' ) : __( 'Save your details for faster checkout and see your orders.', 'fabrove-child' );
	return fabrove_auth_card( '1/2', __( 'Create an account', 'fabrove-child' ), $lead, $body, $foot );
}

/** Page 3, step 2/2. */
function fabrove_auth_view_register_password() {
	$state = fabrove_state_get();
	if ( empty( $state['reg'] ) ) {
		return fabrove_auth_view_register();
	}
	$d   = $state['reg'];
	$who = trim( ( '' !== $d['mobile'] ? $d['mobile'] : '' ) . ( '' !== $d['mobile'] && '' !== $d['email'] ? ' · ' : '' ) . ( '' !== $d['email'] ? $d['email'] : '' ) );
	ob_start();
	?>
	<p class="fr-auth__who">
		<span class="fr-auth__who-label"><?php echo esc_html( trim( $d['first'] . ' ' . $d['last'] ) ); ?></span>
		<span class="fr-auth__who-value"><?php echo esc_html( $who ); ?></span>
		<a class="fr-auth__change" href="<?php echo esc_url( fabrove_account_url( array( 'action' => 'register' ) ) ); ?>"><?php esc_html_e( 'Edit', 'fabrove-child' ); ?></a>
	</p>
	<form class="fr-auth__form" method="post" action="<?php echo esc_url( fabrove_account_url( array( 'action' => 'register', 'step' => '2' ) ) ); ?>" novalidate>
		<input type="hidden" name="username" value="<?php echo esc_attr( '' !== $d['email'] ? $d['email'] : $d['mobile'] ); ?>" autocomplete="username">
		<?php
		/* translators: %d minimum length */
		echo fabrove_auth_field( 'fr-pass1', 'fr_pass1', esc_html__( 'Password', 'fabrove-child' ), '', 'type="password" class="woocommerce-Input" autocomplete="new-password" minlength="' . FABROVE_MIN_PASSWORD . '" required aria-required="true" autofocus', sprintf( __( 'At least %d characters.', 'fabrove-child' ), FABROVE_MIN_PASSWORD ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo fabrove_auth_field( 'fr-pass2', 'fr_pass2', esc_html__( 'Confirm password', 'fabrove-child' ), '', 'type="password" class="woocommerce-Input" autocomplete="new-password" required aria-required="true"' ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo fabrove_honeypot_html(); // phpcs:ignore WordPress.Security.EscapeOutput
		wp_nonce_field( 'fabrove_register2', 'fabrove_register_nonce' );
		?>
		<input type="hidden" name="fr_auth_action" value="register2">
		<button type="submit" class="fr-auth__btn"><?php esc_html_e( 'Create account', 'fabrove-child' ); ?></button>
	</form>
	<?php
	$body = ob_get_clean();
	$foot = '<a href="' . esc_url( fabrove_account_url( array( 'action' => 'register' ) ) ) . '">← ' . esc_html__( 'Back', 'fabrove-child' ) . '</a>';
	return fabrove_auth_card( '2/2', __( 'Create an account', 'fabrove-child' ), __( 'Choose a password for your account.', 'fabrove-child' ), $body, $foot );
}
