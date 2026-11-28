<?php
/**
 * Customer accounts: logged-out My Account screens (centred card on a photo background).
 *   Page 1  Login, step 1/2 — "Email or mobile number" → CONTINUE
 * Rendered by woocommerce/myaccount/form-login.php → fabrove_account_render_auth().
 *
 * @package fabrove-child
 */

defined( 'ABSPATH' ) || exit;

/** Facebook button shows only once Nextend Social Login is installed AND switched on here. */
function fabrove_facebook_login_enabled() {
	return class_exists( 'NextendSocialLogin', false ) && 'yes' === get_option( 'fabrove_facebook_login', 'no' );
}

function fabrove_account_url( $args = array() ) {
	return add_query_arg( $args, wc_get_page_permalink( 'myaccount' ) );
}

/** Logged-out My Account screens (login, sign-up, lost/reset password) drawn as the photo + card layout. */
function fabrove_is_auth_page() {
	return function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in();
}

/* Full-width layout (see .fr-auth-page in fabrove.css). */
add_filter( 'body_class', function ( $classes ) {
	if ( fabrove_is_auth_page() ) {
		$classes[] = 'fr-auth-page';
	}
	return $classes;
} );

/* The card has its own <h1>: drop Kadence's page-title hero so the page has exactly one. */
add_action( 'template_redirect', function () {
	if ( fabrove_is_auth_page() ) {
		remove_action( 'kadence_entry_hero', 'Kadence\kadence_entry_header', 10 );
	}
} );

/* -------------------------------------------------------------------------
 * Header account icon (desktop: next to the wishlist; mobile: before the cart)
 * ---------------------------------------------------------------------- */
function fabrove_account_icon_link( $extra_class = '' ) {
	$label = is_user_logged_in() ? __( 'My account', 'fabrove-child' ) : __( 'Login', 'fabrove-child' );
	return '<a class="fr-account-link ' . esc_attr( $extra_class ) . '" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" aria-label="' . esc_attr( $label ) . '">'
		. '<span class="fr-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M4 20.5c1.4-3.6 4.4-5.5 8-5.5s6.6 1.9 8 5.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span></a>';
}
add_filter( 'theme_mod_header_html_content', function ( $html ) {
	return is_admin() ? $html : $html . fabrove_account_icon_link( 'fr-account-link--desktop' );
} );
add_action( 'kadence_mobile_cart', function () {
	echo fabrove_account_icon_link( 'fr-account-link--mobile' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
}, 5 );

/* -------------------------------------------------------------------------
 * Screens
 * ---------------------------------------------------------------------- */

/**
 * Which logged-out screen to show.
 *   login            Page 1  (default)
 *   password         Page 2  (account found, or WooCommerce login failed and re-renders)
 *   register         Page 3 step 1   (?action=register)
 *   register_password Page 3 step 2  (?action=register&step=2, needs the saved step-1 data)
 */
function fabrove_account_current_view() {
	// phpcs:disable WordPress.Security.NonceVerification -- routing only; every handler checks its own nonce.
	$post_action = isset( $_POST['fr_auth_action'] ) ? sanitize_key( wp_unslash( $_POST['fr_auth_action'] ) ) : '';
	$action      = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	$step        = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
	// phpcs:enable
	$state = fabrove_state_get();
	if ( isset( $_POST['login'] ) || 'register1' === $post_action || 'register2' === $post_action ) { // phpcs:ignore WordPress.Security.NonceVerification
		$view = isset( $_POST['login'] ) ? 'password' : ( 'register1' === $post_action ? 'register' : 'register_password' ); // phpcs:ignore WordPress.Security.NonceVerification
	} elseif ( 'register' === $action ) {
		$view = ( '2' === $step && ! empty( $state['reg'] ) ) ? 'register_password' : 'register';
	} elseif ( 'password' === $step && ! empty( $state['login'] ) ) {
		$view = 'password';
	} else {
		$view = 'login';
	}
	return apply_filters( 'fabrove_account_view', $view );
}

/* -------------------------------------------------------------------------
 * Page 1 → CONTINUE: look the email / mobile up (nonce + 10 lookups per 10 minutes per IP).
 * Found     → Page 2 (password).    Not found → sign-up, prefilled.
 * Runs on wp_loaded before WooCommerce's own form handlers (priority 20).
 * ---------------------------------------------------------------------- */
add_action( 'wp_loaded', function () {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['fr_auth_action'] ) || 'lookup' !== $_POST['fr_auth_action'] || is_user_logged_in() ) { // phpcs:ignore
		return;
	}
	if ( ! isset( $_POST['fabrove_lookup_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['fabrove_lookup_nonce'] ) ), 'fabrove_lookup' ) ) {
		wc_add_notice( __( 'Your session expired. Please try again.', 'fabrove-child' ), 'error' );
		return;
	}
	$raw = isset( $_POST['fr_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_identifier'] ) ) : '';
	$id  = fabrove_parse_identifier( $raw );
	if ( '' === $raw || 'invalid' === $id['type'] ) {
		wc_add_notice( __( 'Please enter a valid email address or a Bangladeshi mobile number (01XXXXXXXXX).', 'fabrove-child' ), 'error', array( 'id' => 'fr-identifier' ) );
		return;
	}
	if ( ! fabrove_rate_limit( 'lookup', 10, 10 * MINUTE_IN_SECONDS ) ) {
		wc_add_notice( __( 'Too many tries. Please wait 10 minutes and try again.', 'fabrove-child' ), 'error' );
		return;
	}
	$user = fabrove_find_account( $id );
	if ( $user ) {
		fabrove_state_set( array( 'login' => $id ) );
		wp_safe_redirect( fabrove_account_url( array( 'step' => 'password' ) ) );
	} else {
		fabrove_state_set( array( 'prefill' => $id ) );
		wp_safe_redirect( fabrove_account_url( array( 'action' => 'register', 'new' => '1' ) ) );
	}
	exit;
}, 15 );

/* -------------------------------------------------------------------------
 * Log in with a mobile number: WordPress only knows usernames and emails,
 * so map 01XXXXXXXXX (any format) to the account's username and check the password.
 * Limit Login Attempts still counts failures (it hooks wp_login_failed / authenticate).
 * ---------------------------------------------------------------------- */
add_filter( 'authenticate', function ( $user, $username, $password ) {
	if ( $user instanceof WP_User || '' === (string) $username || '' === (string) $password || false !== strpos( (string) $username, '@' ) ) {
		return $user;
	}
	$mobile = fabrove_canonical_mobile( $username );
	if ( '' === $mobile || username_exists( $username ) ) {
		return $user;
	}
	$account = fabrove_get_user_by_mobile( $mobile );
	return $account ? wp_authenticate_username_password( null, $account->user_login, $password ) : $user;
}, 30, 3 );

/* Remember why the last login failed (error codes), so the message below can tell a lockout from a wrong password. */
add_filter( 'authenticate', function ( $user ) {
	$GLOBALS['fabrove_login_error_codes'] = is_wp_error( $user ) ? $user->get_error_codes() : array();
	return $user;
}, PHP_INT_MAX );

/*
 * Failed logins from our card: wrong password / unknown account → one generic message (no usernames, no hints).
 * Limit Login Attempts lockout (code too_many_retries) → a clear "wait" message instead. Anything else unchanged.
 */
add_filter( 'login_errors', function ( $msg ) {
	if ( empty( $_POST['fr_auth'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- marker only.
		return $msg;
	}
	$codes = isset( $GLOBALS['fabrove_login_error_codes'] ) ? (array) $GLOBALS['fabrove_login_error_codes'] : array();
	if ( in_array( 'too_many_retries', $codes, true ) ) {
		return esc_html__( 'Too many failed attempts. For your safety, logging in is paused for 20 minutes. You can reset your password with “Forgot password?”.', 'fabrove-child' );
	}
	if ( array_intersect( $codes, array( 'incorrect_password', 'invalid_username', 'invalid_email', 'empty_password' ) ) ) {
		return esc_html__( 'Incorrect password. Please try again or use “Forgot password?”.', 'fabrove-child' );
	}
	return $msg;
}, 50 );

/* After logging in from the card, drop the temporary state. */
add_action( 'wp_login', function () {
	if ( function_exists( 'fabrove_state_clear' ) ) {
		fabrove_state_clear();
	}
} );

/** Background: the three category photos side by side (one on phones), under a plum veil. */
function fabrove_auth_background() {
	$ids = array();
	foreach ( array( 'three-piece', 'kurti', 'saree' ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		$id   = $term ? (int) get_term_meta( $term->term_id, 'thumbnail_id', true ) : 0;
		if ( $id ) {
			$ids[] = $id;
		}
	}
	$out = '<div class="fr-auth__bg" aria-hidden="true">';
	foreach ( $ids as $i => $id ) {
		$out .= wp_get_attachment_image(
			$id,
			'full',
			false,
			array(
				'alt'           => '',
				'class'         => 'fr-auth__photo',
				'sizes'         => '(max-width: 767px) 100vw, 34vw',
				'loading'       => 0 === $i ? 'eager' : 'lazy',
				'fetchpriority' => 0 === $i ? 'high' : 'auto',
				'decoding'      => 'async',
			)
		);
	}
	return $out . '</div>';
}

/** Card wrapper. $body is already-escaped HTML. */
function fabrove_auth_card( $step, $title, $lead, $body, $foot ) {
	ob_start();
	?>
	<section class="fr-auth">
		<?php echo fabrove_auth_background(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="fr-auth__card">
			<div class="fr-auth__body">
				<?php if ( '' !== (string) $step ) : ?>
					<p class="fr-auth__step"><?php echo esc_html( $step ); ?></p>
				<?php endif; ?>
				<h1 class="fr-auth__title" id="fr-auth-title"><?php echo esc_html( $title ); ?></h1>
				<?php if ( $lead ) : ?>
					<p class="fr-auth__lead"><?php echo esc_html( $lead ); ?></p>
				<?php endif; ?>
				<div class="fr-auth__notices"><?php wc_print_notices(); ?></div>
				<?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<p class="fr-auth__foot"><?php echo $foot; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

function fabrove_auth_facebook_block() {
	if ( ! fabrove_facebook_login_enabled() ) {
		return '';
	}
	return '<div class="fr-auth__or"><span>' . esc_html__( 'or', 'fabrove-child' ) . '</span></div>'
		. '<div class="fr-auth__social">' . do_shortcode( '[nextend_social_login provider="facebook" style="fullwidth" redirect="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '"]' ) . '</div>';
}

/** Page 1 — Login 1/2. */
function fabrove_auth_view_login() {
	$state = fabrove_state_get();
	$value = isset( $_POST['fr_identifier'] ) ? sanitize_text_field( wp_unslash( $_POST['fr_identifier'] ) ) : ( isset( $state['login']['value'] ) ? $state['login']['value'] : '' ); // phpcs:ignore WordPress.Security.NonceVerification -- only echoed back into the field.
	ob_start();
	?>
	<form class="fr-auth__form" method="post" action="<?php echo esc_url( fabrove_account_url() ); ?>" novalidate>
		<p class="fr-field">
			<label for="fr-identifier"><?php esc_html_e( 'Email or mobile number', 'fabrove-child' ); ?></label>
			<input type="text" id="fr-identifier" name="fr_identifier" value="<?php echo esc_attr( $value ); ?>" autocomplete="username" autocapitalize="off" spellcheck="false" placeholder="<?php esc_attr_e( 'you@example.com or 01XXXXXXXXX', 'fabrove-child' ); ?>" required aria-required="true">
		</p>
		<input type="hidden" name="fr_auth_action" value="lookup">
		<?php wp_nonce_field( 'fabrove_lookup', 'fabrove_lookup_nonce' ); ?>
		<button type="submit" class="fr-auth__btn"><?php esc_html_e( 'Continue', 'fabrove-child' ); ?></button>
	</form>
	<?php
	$body = ob_get_clean() . fabrove_auth_facebook_block();
	$foot = esc_html__( 'Not registered?', 'fabrove-child' ) . ' <a href="' . esc_url( fabrove_account_url( array( 'action' => 'register' ) ) ) . '">' . esc_html__( 'Sign up now', 'fabrove-child' ) . '</a>';
	return fabrove_auth_card( '1/2', __( 'Login', 'fabrove-child' ), __( 'Welcome back. Enter your email or mobile number to continue.', 'fabrove-child' ), $body, $foot );
}

/** Page 2 — Login 2/2: password for the account found in step 1. */
function fabrove_auth_view_password() {
	$state = fabrove_state_get();
	// phpcs:ignore WordPress.Security.NonceVerification -- re-render after WooCommerce rejected the login; value only echoed back.
	$ident = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : ( isset( $state['login']['value'] ) ? $state['login']['value'] : '' );
	if ( '' === $ident ) {
		return fabrove_auth_view_login();
	}
	$is_mobile = 'mobile' === fabrove_parse_identifier( $ident )['type'];
	ob_start();
	?>
	<p class="fr-auth__who">
		<span class="fr-auth__who-label"><?php echo $is_mobile ? esc_html__( 'Mobile number', 'fabrove-child' ) : esc_html__( 'Email', 'fabrove-child' ); ?></span>
		<span class="fr-auth__who-value"><?php echo esc_html( $ident ); ?></span>
		<a class="fr-auth__change" href="<?php echo esc_url( fabrove_account_url() ); ?>"><?php esc_html_e( 'Change', 'fabrove-child' ); ?></a>
	</p>
	<form class="fr-auth__form" method="post" action="<?php echo esc_url( fabrove_account_url() ); ?>" novalidate>
		<input type="hidden" name="username" value="<?php echo esc_attr( $ident ); ?>" autocomplete="username">
		<p class="fr-field">
			<label for="fr-password"><?php esc_html_e( 'Password', 'fabrove-child' ); ?></label>
			<input type="password" class="woocommerce-Input" id="fr-password" name="password" autocomplete="current-password" required aria-required="true" autofocus>
		</p>
		<div class="fr-auth__row">
			<label class="fr-check"><input type="checkbox" name="rememberme" value="forever" checked> <span><?php esc_html_e( 'Keep me logged in', 'fabrove-child' ); ?></span></label>
			<a class="fr-auth__link" href="<?php echo esc_url( wc_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot password?', 'fabrove-child' ); ?></a>
		</div>
		<?php if ( $is_mobile ) : ?>
			<p class="fr-auth__hint">
				<?php esc_html_e( 'Signed up with a mobile number only? We reset passwords by hand —', 'fabrove-child' ); ?>
				<a href="<?php echo fabrove_messenger_url(); // phpcs:ignore WordPress.Security.EscapeOutput -- esc_url inside. ?>" target="_blank" rel="noopener"><?php esc_html_e( 'message us on Messenger', 'fabrove-child' ); ?></a>.
			</p>
		<?php endif; ?>
		<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
		<input type="hidden" name="fr_auth" value="1">
		<input type="hidden" name="redirect" value="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
		<button type="submit" class="fr-auth__btn" name="login" value="<?php esc_attr_e( 'Log in', 'fabrove-child' ); ?>"><?php esc_html_e( 'Log in', 'fabrove-child' ); ?></button>
	</form>
	<?php
	$body = ob_get_clean();
	$foot = '<a href="' . esc_url( fabrove_account_url() ) . '">← ' . esc_html__( 'Back', 'fabrove-child' ) . '</a>';
	return fabrove_auth_card( '2/2', __( 'Login', 'fabrove-child' ), __( 'Enter your password to log in.', 'fabrove-child' ), $body, $foot );
}

/** Entry point used by the form-login.php template override. */
function fabrove_account_render_auth() {
	$view = fabrove_account_current_view();
	$fn   = 'fabrove_auth_view_' . str_replace( '-', '_', $view );
	echo function_exists( $fn ) ? $fn() : fabrove_auth_view_login(); // phpcs:ignore WordPress.Security.EscapeOutput -- views escape their own output.
}

/* Notices are printed inside the card (fabrove_auth_card), not above it. */
add_action( 'init', function () {
	remove_action( 'woocommerce_before_customer_login_form', 'woocommerce_output_all_notices', 10 );
	remove_action( 'woocommerce_before_lost_password_form', 'woocommerce_output_all_notices', 10 );
	remove_action( 'woocommerce_before_reset_password_form', 'woocommerce_output_all_notices', 10 );
} );

/* Browser tab / share title follows the step: "Login | FabRove", "Create an account | FabRove". */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( fabrove_is_auth_page() ) {
		if ( is_wc_endpoint_url( 'lost-password' ) ) {
			$parts['title'] = __( 'Reset password', 'fabrove-child' );
		} else {
			$parts['title'] = 0 === strpos( fabrove_account_current_view(), 'register' ) ? __( 'Create an account', 'fabrove-child' ) : __( 'Login', 'fabrove-child' );
		}
	}
	return $parts;
}, 20 );

/* Logged-out cards have no dropdowns or address forms: skip WooCommerce's select box library (~24 KB gzipped).
   Logged-in account pages (Address Book) keep it. */
add_action( 'wp_enqueue_scripts', function () {
	if ( fabrove_is_auth_page() ) {
		wp_dequeue_script( 'wc-account-i18n' );
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
	}
}, 100 );
