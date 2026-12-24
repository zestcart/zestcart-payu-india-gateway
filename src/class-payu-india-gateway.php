<?php
/**
 * The PayU India gateway.
 *
 * @package ZestCart\PayU_India
 */

declare( strict_types = 1 );

use ZestCart\Payments\Gateway;

defined( 'ABSPATH' ) || exit;

/**
 * PayU India (PayU Hosted Checkout): UPI, cards, net banking, wallets and EMI.
 *
 * PayU's hosted checkout is started with a signed form POST, not a link, so the shopper goes
 * through a one-second page on this site that posts the form to PayU (it is signed with the
 * site's salt, so nobody else can make it post a form for an order). Payment is confirmed
 * with PayU's verify_payment API, on return and on webhooks; what PayU posts back is never
 * trusted on its own.
 */
final class ZestCart_PayU_India_Gateway extends Gateway {

	private const PAY_LIVE  = 'https://secure.payu.in/_payment';
	private const PAY_TEST  = 'https://test.payu.in/_payment';
	private const INFO_LIVE = 'https://info.payu.in/merchant/postservice.php?form=2';
	private const INFO_TEST = 'https://test.payu.in/merchant/postservice.php?form=2';
	private const TXN       = '_payu_txnid';
	private const QUERY     = 'zestcart_payu_pay';

	/**
	 * Serves the page that posts the form to PayU.
	 */
	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'maybe_render_bridge' ), 0 );
	}

	/**
	 * Stored on every order paid this way.
	 */
	public function id(): string {
		return 'payu';
	}

	/**
	 * Name at checkout.
	 */
	protected function default_title(): string {
		return __( 'PayU', 'payu-india-gateway' );
	}

	/**
	 * Line under the option.
	 */
	public function description(): string {
		return __( 'Pay by UPI, card, net banking, wallet or EMI on PayU’s secure page.', 'payu-india-gateway' );
	}

	/**
	 * Settings.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array(
			'environment'  => array(
				'type'    => 'select',
				'label'   => __( 'Environment', 'payu-india-gateway' ),
				'default' => 'test',
				'options' => array(
					'test' => __( 'Test (no real money)', 'payu-india-gateway' ),
					'live' => __( 'Live (real payments)', 'payu-india-gateway' ),
				),
			),
			'merchant_key' => array(
				'type'     => 'text',
				'label'    => __( 'Merchant key', 'payu-india-gateway' ),
				'required' => true,
				'help'     => __( 'PayU dashboard → Developers → API keys (Key and Salt). Test and live keys differ.', 'payu-india-gateway' ),
			),
			'salt'         => array(
				'type'     => 'password',
				'label'    => __( 'Salt (v1)', 'payu-india-gateway' ),
				'required' => true,
				'help'     => __( 'Signs every request and checks PayU’s answers. Never share it.', 'payu-india-gateway' ),
			),
		);
	}

	/**
	 * Extras.
	 *
	 * @return array<int, string>
	 */
	public function supports(): array {
		return array( 'refunds', 'webhooks' );
	}

	/**
	 * Rupees.
	 *
	 * @return array<int, string>
	 */
	public function currencies(): array {
		return array( 'INR' );
	}

	/**
	 * Test badge.
	 */
	public function test_mode(): bool {
		return 'live' !== $this->option( 'environment' );
	}

	/**
	 * Sends the shopper to the page that posts the PayU form.
	 *
	 * @param array<string, mixed> $order Order.
	 * @return array<string, string>
	 */
	public function process( array $order ): array {
		$txnid = 'zc' . (int) $order['id'] . 'x' . strtolower( wp_generate_password( 8, false ) );
		zestcart()->orders->update_meta( (int) $order['id'], self::TXN, $txnid );

		$url = add_query_arg(
			array(
				self::QUERY => rawurlencode( (string) $order['order_key'] ),
				'sig'       => self::bridge_signature( (string) $order['order_key'] ),
			),
			home_url( '/' )
		);

		return array(
			'status'    => 'pending',
			'redirect'  => $url,
			'reference' => $txnid,
			/* translators: %s: PayU transaction id. */
			'note'      => sprintf( __( 'PayU transaction %s started.', 'payu-india-gateway' ), $txnid ),
		);
	}

	/**
	 * The shopper is back (PayU posts to the return address): ask PayU.
	 *
	 * @param array<string, mixed> $order Order.
	 * @param array<string, mixed> $query Not trusted.
	 */
	public function handle_return( array $order, array $query ): void {
		unset( $query );
		$status = $this->sync( $order );

		// PayU sends failed and cancelled payments here too (furl). Let the shopper try again
		// instead of showing "we're confirming your payment" for a payment that won't come.
		if ( in_array( $status, array( 'failure', 'failed', 'dropped', 'bounced', 'usercancelled' ), true ) ) {
			/* translators: %s: PayU's status. */
			zestcart()->orders->add_note( (int) $order['id'], sprintf( __( 'PayU payment didn’t go through (%s). The customer was sent back to pay again.', 'payu-india-gateway' ), $status ) );
			wp_safe_redirect( add_query_arg( 'zc_failed', '1', \ZestCart\Frontend\PaymentReturn::pay_url( $order ) ) );
			exit;
		}
	}

	/**
	 * PayU webhook (set it in the PayU dashboard): looks the transaction up and asks PayU.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function handle_webhook( WP_REST_Request $request ) {
		$txnid = sanitize_text_field( (string) $request->get_param( 'txnid' ) );

		if ( preg_match( '/^zc(\d+)x[a-z0-9]+$/', $txnid, $m ) ) {
			$order = zestcart()->orders->find( (int) $m[1] );

			if ( $order && $order['payment_method'] === $this->id() && (string) zestcart()->orders->meta( (int) $order['id'], self::TXN ) === $txnid ) {
				$this->sync( $order );
			}
		}

		return new WP_REST_Response( array( 'received' => true ) );
	}

	/**
	 * Refunds through PayU's cancel_refund_transaction.
	 *
	 * @param array<string, mixed> $order  Order.
	 * @param int                  $amount Minor units.
	 * @param string               $reason Reason.
	 * @return true|WP_Error
	 */
	public function process_refund( array $order, int $amount, string $reason ) {
		unset( $reason );
		$payment = (string) zestcart()->orders->meta( (int) $order['id'], '_payu_mihpayid' );

		if ( '' === $payment ) {
			return new WP_Error( 'payu_no_payment', __( 'No PayU payment id is recorded for this order. Refund it from the PayU dashboard.', 'payu-india-gateway' ) );
		}

		$data = $this->command(
			'cancel_refund_transaction',
			$payment,
			array(
				'var2' => 'zcr' . (int) $order['id'] . strtolower( wp_generate_password( 6, false ) ),
				'var3' => $this->decimal_amount( $amount, 'INR' ),
			)
		);

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( 1 !== (int) ( $data['status'] ?? 0 ) ) {
			/* translators: %s: PayU's message. */
			return new WP_Error( 'payu_refund_failed', sprintf( __( 'PayU refused the refund: %s', 'payu-india-gateway' ), (string) ( $data['msg'] ?? '' ) ) );
		}

		return true;
	}

	/**
	 * Marks the order paid when PayU says the transaction succeeded for the full amount.
	 *
	 * @param array<string, mixed> $order Order.
	 * @return string PayU's status for the transaction (lower case), or '' when unknown.
	 */
	private function sync( array $order ): string {
		$txnid = (string) zestcart()->orders->meta( (int) $order['id'], self::TXN );

		if ( '' === $txnid ) {
			return '';
		}

		$data = $this->command( 'verify_payment', $txnid );

		if ( is_wp_error( $data ) ) {
			return '';
		}

		$row    = $data['transaction_details'][ $txnid ] ?? null;
		$status = is_array( $row ) ? strtolower( (string) ( $row['status'] ?? '' ) ) : '';

		if ( ! is_array( $row ) || 'success' !== $status ) {
			return $status;
		}

		if ( $this->decimal_amount( (int) $order['total'], 'INR' ) !== number_format( (float) ( $row['amt'] ?? ( $row['transaction_amount'] ?? 0 ) ), 2, '.', '' ) ) {
			/* translators: %s: PayU transaction id. */
			zestcart()->orders->add_note( (int) $order['id'], sprintf( __( 'PayU transaction %s succeeded, but the amount doesn’t match this order. It was not applied; check it in the PayU dashboard.', 'payu-india-gateway' ), $txnid ) );
			return 'mismatch';
		}

		$payment = (string) ( $row['mihpayid'] ?? '' );
		zestcart()->orders->update_meta( (int) $order['id'], '_payu_mihpayid', $payment );
		zestcart()->orders->payment_complete( (int) $order['id'], '' !== $payment ? $payment : $txnid );

		return $status;
	}

	/**
	 * Calls PayU's merchant postservice.
	 *
	 * @param string                $command Command.
	 * @param string                $var1    First argument.
	 * @param array<string, string> $extra   More arguments.
	 * @return array<mixed>|WP_Error
	 */
	private function command( string $command, string $var1, array $extra = array() ) {
		$key      = (string) $this->option( 'merchant_key' );
		$response = wp_remote_post(
			$this->test_mode() ? self::INFO_TEST : self::INFO_LIVE,
			array(
				'timeout' => 25,
				'body'    => array_merge(
					array(
						'key'     => $key,
						'command' => $command,
						'var1'    => $var1,
						'hash'    => hash( 'sha512', $key . '|' . $command . '|' . $var1 . '|' . (string) $this->option( 'salt' ) ),
					),
					$extra
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'payu_http', __( 'Couldn’t reach PayU. Please try again.', 'payu-india-gateway' ) );
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * The fields PayU's hosted checkout needs, signed.
	 *
	 * @param array<string, mixed> $order Order.
	 * @return array<string, string>
	 */
	public function form_fields( array $order ): array {
		$billing = is_array( $order['billing'] ?? null ) ? $order['billing'] : array();
		$key     = (string) $this->option( 'merchant_key' );
		$clean   = static fn( $v, int $len ): string => mb_substr( trim( (string) preg_replace( '/[|]/', ' ', (string) $v ) ), 0, $len );
		/* translators: %s: order number. */
		$product = $clean( sprintf( __( 'Order %s', 'payu-india-gateway' ), (string) $order['number'] ), 100 );
		$fields  = array(
			'key'         => $key,
			'txnid'       => (string) zestcart()->orders->meta( (int) $order['id'], self::TXN ),
			'amount'      => $this->decimal_amount( (int) $order['total'], 'INR' ),
			'productinfo' => $product,
			'firstname'   => $clean( '' !== (string) ( $billing['first_name'] ?? '' ) ? $billing['first_name'] : __( 'Customer', 'payu-india-gateway' ), 60 ),
			'email'       => $clean( $order['email'], 100 ),
			'udf1'        => (string) (int) $order['id'],
		);
		$hash    = hash( 'sha512', implode( '|', array( $key, $fields['txnid'], $fields['amount'], $fields['productinfo'], $fields['firstname'], $fields['email'], $fields['udf1'], '', '', '', '', '', '', '', '', '' ) ) . '|' . (string) $this->option( 'salt' ) );

		return array_merge(
			$fields,
			array(
				'lastname' => $clean( $billing['last_name'] ?? '', 60 ),
				'phone'    => (string) preg_replace( '/\D+/', '', (string) ( $billing['phone'] ?? '' ) ),
				'address1' => $clean( $billing['line1'] ?? '', 100 ),
				'city'     => $clean( $billing['city'] ?? '', 50 ),
				'state'    => $clean( $billing['state'] ?? '', 50 ),
				'country'  => $clean( $billing['country'] ?? '', 50 ),
				'zipcode'  => $clean( $billing['postcode'] ?? '', 20 ),
				'surl'     => $this->return_url( $order ),
				'furl'     => $this->return_url( $order ),
				'hash'     => $hash,
			)
		);
	}

	/**
	 * Where the form goes.
	 */
	public function form_action(): string {
		return $this->test_mode() ? self::PAY_TEST : self::PAY_LIVE;
	}

	/**
	 * Signature on the bridge link.
	 *
	 * @param string $order_key Order key.
	 */
	public static function bridge_signature( string $order_key ): string {
		return substr( hash_hmac( 'sha256', 'payu-bridge|' . $order_key, wp_salt( 'auth' ) ), 0, 32 );
	}

	/**
	 * Prints the page that posts the order to PayU.
	 */
	public static function maybe_render_bridge(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed link (bridge_signature), opened from the checkout redirect.
		if ( ! isset( $_GET[ self::QUERY ], $_GET['sig'] ) ) {
			return;
		}

		$key = sanitize_text_field( wp_unslash( $_GET[ self::QUERY ] ) );
		$sig = sanitize_text_field( wp_unslash( $_GET['sig'] ) );
		// phpcs:enable

		$order   = preg_match( '/^zc_[A-Za-z0-9]{20}$/', $key ) ? zestcart()->orders->find_by_key( $key ) : null;
		$gateway = zestcart()->gateways->get( 'payu' );

		if ( ! $order || ! $gateway instanceof self || ! hash_equals( self::bridge_signature( $key ), $sig ) || 'payu' !== $order['payment_method'] || 'pending' !== $order['status'] ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'Referrer-Policy: no-referrer' );

		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>' . esc_html__( 'Redirecting to PayU…', 'payu-india-gateway' ) . '</title></head><body>';
		echo '<form id="zestcart-payu" method="post" action="' . esc_url( $gateway->form_action() ) . '">';

		foreach ( $gateway->form_fields( $order ) as $name => $value ) {
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}

		echo '<p>' . esc_html__( 'Taking you to PayU to pay…', 'payu-india-gateway' ) . '</p><button type="submit">' . esc_html__( 'Continue to PayU', 'payu-india-gateway' ) . '</button></form>';
		wp_print_inline_script_tag( 'document.getElementById("zestcart-payu").submit();' );
		echo '</body></html>';
		exit;
	}
}
