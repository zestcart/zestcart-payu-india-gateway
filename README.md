<p align="center"><a href="https://zestcart.io/product/payu-india/?utm_source=github&utm_medium=logo&utm_campaign=payu-india-gateway"><img src="https://zestcart.io/wp-content/uploads/2026/12/payu-india-gateway-300x300.png" width="96" height="96" alt="ZestCart PayU India"></a></p>

<h1 align="center">ZestCart PayU India</h1>

<p align="center"><b>Take payments in India with PayU: UPI, cards, net banking, wallets and EMI, on PayU’s secure page.</b></p>

<p align="center"><img src="https://img.shields.io/badge/version-1.0.1-ffcc00" alt="Version 1.0.1"> <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4" alt="PHP 8.1+"> <img src="https://img.shields.io/badge/WordPress-6.7%2B-21759b" alt="WordPress 6.7+"> <img src="https://img.shields.io/badge/licence-GPL--2.0--or--later-blue" alt="GPL-2.0-or-later"> <img src="https://img.shields.io/badge/price-free-2ea44f" alt="Free"></p>

<p align="center"><a href="https://zestcart.io/product/payu-india/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=payu-india-gateway">Product page</a> · <a href="https://zestcart.io/docs/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=payu-india-gateway">Docs</a> · <a href="https://zestcart.io/add-ons/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=payu-india-gateway">All add-ons</a> · <a href="https://zestcart.io/support/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=payu-india-gateway">Support</a></p>

> A free add-on for **[ZestCart](https://zestcart.io/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway)**, the free e-commerce plugin for WordPress with 0% transaction fees. Needs the [ZestCart plugin](https://github.com/zestcart/zestcart) (0.1 or newer) to be installed and active.

Take payments in India with PayU. Shoppers pay by UPI, card, net banking, wallet or EMI on PayU’s secure checkout page.

## What you get

- **UPI, cards, net banking, wallets and EMI.** Whatever is enabled on your PayU merchant account.
- **Hosted checkout.** Shoppers pay on PayU’s page; card details never touch your store.
- **Signed requests.** Every payment request is signed with your salt (SHA-512), as PayU requires.
- **Payments confirmed properly.** The store asks PayU’s verify API for the transaction and checks the amount before marking an order paid, so a forged return can’t.
- **Refunds from the order.** Full or partial refunds, straight from the order screen.
- **Test mode.** Point the gateway at PayU’s test environment with test keys.

## Screenshots

![Settings → Payments → PayU: environment, merchant key and salt, with the webhook URL.](https://zestcart.io/wp-content/themes/zestcart-io/assets/product-shots/gw-payu.webp?v=6b185658)

*Settings → Payments → PayU: environment, merchant key and salt, with the webhook URL.*

## How it works

1. Copy your merchant key and salt from the PayU dashboard (Developers → API keys).
1. Enter them in Settings → Payments → PayU and switch the gateway on.
1. Add the webhook URL to PayU, then run a test order in test mode.

[Read the guide in the docs →](https://zestcart.io/docs/payments/more-providers/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway)

## Install

1. Install and activate the [ZestCart](https://github.com/zestcart/zestcart) plugin.
2. Download **zestcart-payu-india-gateway.zip** from the [latest release](../../releases/latest) or from the [product page](https://zestcart.io/product/payu-india/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway).
3. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**, then **Activate**.

Or install it in one click from **ZestCart → Add-ons** inside your store.

**Requires:** WordPress 6.7+, PHP 8.1+, ZestCart 0.1+.

## Changelog

### 1.0.1

- When a PayU payment fails or the shopper cancels on PayU's page, they're now sent back to pay again (with another method if they like) instead of a "we're confirming your payment" page for a payment that isn't coming. The order gets a note with PayU's status.

### 1.0.0

- First release.

## Support

Questions or a bug? Open an [issue](../../issues) or ask on [zestcart.io/support](https://zestcart.io/support/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway). Guides for every feature are in the [ZestCart docs](https://zestcart.io/docs/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway).

## More from ZestCart

- [ZestCart](https://github.com/zestcart/zestcart): the free e-commerce plugin for WordPress
- [Free and paid add-ons](https://zestcart.io/add-ons/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway): payments, shipping, marketing, bookings, subscriptions and more
- [Themes](https://zestcart.io/themes/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway): store themes built for ZestCart
- [ZestCart One](https://zestcart.io/one/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway): a complete store and website on your own hosting, no WordPress needed

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE). © ZestCart, [zestcart.io](https://zestcart.io/?utm_source=github&utm_medium=readme&utm_campaign=payu-india-gateway).
