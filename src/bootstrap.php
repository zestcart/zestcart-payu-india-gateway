<?php
/**
 * Registers the gateway. ZestCart draws its settings (Settings → Payments), routes its
 * webhook and calls it at checkout.
 *
 * @package ZestCart\PayU_India
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-payu-india-gateway.php';

add_filter(
	'zestcart_payment_gateways',
	static function ( array $gateways ): array {
		$gateways[] = new ZestCart_PayU_India_Gateway();
		return $gateways;
	}
);

ZestCart_PayU_India_Gateway::register();

// Translations (languages/).
load_textdomain( 'payu-india-gateway', dirname( __DIR__ ) . '/languages/payu-india-gateway-' . determine_locale() . '.mo' );
