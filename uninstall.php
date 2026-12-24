<?php
/**
 * Removes the gateway's settings when the add-on is deleted.
 *
 * @package ZestCart\PayU_India
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'zestcart_gateway_payu' );
