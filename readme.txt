=== ZestCart PayU India ===
Contributors: zestcart
Tags: zestcart, payments, payment gateway, india, payu
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.0.1
Requires Plugins: zestcart
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take payments in India with PayU: UPI, cards, net banking, wallets and EMI, on PayU’s secure payment page.

== Description ==

A free add-on for [ZestCart](https://zestcart.io). Take payments in India with PayU: UPI, cards, net banking, wallets and EMI, on PayU’s secure payment page. Card details are entered on PayU India’s side, never on your store.



Settings are in **ZestCart → Settings → Payments → PayU India**. Setup steps are on [zestcart.io](https://zestcart.io/docs/payments/more-providers/).

== External services ==

This add-on connects your store to **PayU India (PayU Payments Pvt. Ltd.)**, the payment provider you choose to use. It does nothing until you enter your PayU India account details and switch the payment method on in Settings → Payments.

* **When a shopper pays:** the store sends the order number, amount, currency, and the shopper’s name, email address and phone number to PayU India to create the payment, then sends the shopper to PayU India’s payment page. Payment details are entered there.
* **To confirm a payment:** when the shopper returns, and when PayU India sends a payment notification to the store’s webhook address, the store asks PayU India for the payment’s status. A notification alone never marks an order paid.
* **Refunds:** when you refund an order from the order screen, the store asks PayU India to send the money back.

Hosts contacted: secure.payu.in, info.payu.in and test.payu.in.

PayU India’s terms: https://payu.in/terms-of-use
PayU India’s privacy policy: https://payu.in/privacy-policy

== Installation ==

1. Install and activate ZestCart.
2. Install this add-on and activate it.
3. Go to ZestCart → Settings → Payments → PayU India, enter your account details, and switch it on.

== Changelog ==

= 1.0.1 =
* When a PayU payment fails or the shopper cancels on PayU's page, they're now sent back to pay again (with another method if they like) instead of a "we're confirming your payment" page for a payment that isn't coming. The order gets a note with PayU's status.

= 1.0.0 =
* First release.
