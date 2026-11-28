<?php
/**
 * FabRove override of WooCommerce myaccount/form-login.php (logged-out My Account).
 * Renders the FabRove login / sign-up card; logic lives in inc/account/*.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package fabrove-child
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' );

fabrove_account_render_auth();

do_action( 'woocommerce_after_customer_login_form' );
