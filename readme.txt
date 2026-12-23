=== Stackless Lite for WooCommerce ===
Contributors: gauravtiwari
Tags: woocommerce, stripe, paypal, wishlist, back in stock
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 9.9
WC tested up to: 11.4
Stable tag: 2.7.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

33 free WooCommerce modules: Stripe, PayPal, Paddle, Razorpay, Mollie, Square and nine more payment providers, wishlists, saved carts and more.

== Description ==

Most WooCommerce stores collect a small plugin for every little job: one for the wishlist, one for back-in-stock emails, one for min/max quantities, one for the "Only 3 left" label. Stackless Lite puts those jobs, and payment gateways for 15 providers, into one plugin that runs on core WooCommerce alone.

Switch on only what you use from Stackless → Dashboard. Disabled modules do not start their features.

Every module that touches the cart or checkout works with the Cart and Checkout blocks and with the classic checkout. HPOS is supported.

= Catalog =

* **Free Price Text:** "Free" (or your text) instead of a zero price on product pages, shop grids, the cart and checkout.
* **Custom Add to Cart Text:** button text per product type, for free and sold-out products, and per product or variation.
* **Sold Count:** an "X sold" badge once a product passes a threshold, with an optional count multiplier.
* **Stock Urgency Labels:** "Only 3 left" style labels with separate low and very-low thresholds.
* **Min/Max Quantity:** minimum, maximum and step quantities store-wide, per product and per variation, enforced on the block and classic cart.
* **Hide Price Until Login:** hide prices and buying from guests, store-wide, by category or per product.
* **External Product Extras:** link rel and target, price hiding and click counts for External/Affiliate products, which can never be added to the cart.
* **Product Details Table:** a specifications table with presets for physical goods, downloads, books, software and services that feeds product schema.

= Store tools =

* **Wishlist:** guest and account wishlists that merge on sign-in, with buttons on product pages and shop grids, a wishlist page, a My Account tab, share links and move to cart.
* **Back-in-stock Alerts:** a confirmed "Notify me" form on out-of-stock products and variations, and one email when stock returns.
* **Saved Carts & Order Again:** customers save their cart under a name, restore it later and reorder from any past order.
* **Service Products:** no shipping, plus after-payment instructions and an optional booking or intake link.
* **WooCommerce Optimizer:** WooCommerce assets only on store pages, no cart and checkout prefetch, deferred store scripts and leaner sessions and logs.

= Checkout and sales =

* **Checkout Enhancements:** consent checkboxes with stored proof, a shorter checkout for free and digital orders, a "Get it for free" button, your own checkout wording and a trust block under the payment methods.
* **Extra Enhancements:** payment methods and an after-purchase link per product, ?coupon= links that wait for a cart, internal test emails that skip accounts and integrations, and a checkout guard against throwaway emails and card testing.
* **Buy Links:** shareable links that fill the cart and open checkout, with coupons, multiple products and tamper-proof signatures, plus an optional Buy now button.
* **Pay What You Like:** buyers choose what to pay, at or above a minimum, with a suggested amount, quick amounts and an optional maximum. The amount is checked on the server.

= Payments =

* **Stripe:** cards, Apple Pay, Google Pay, Link and local payment methods, with refunds from the order screen, plus Stripe Managed Payments with Stripe as merchant of record for digital products.
* **PayPal:** PayPal Smart Buttons and Pay Later at checkout, card fields, Fastlane, Apple Pay and Google Pay, with refunds.
* **Polar:** Polar as a merchant of record, with hosted checkout and sales tax and VAT handled for you.
* **Paddle:** Paddle Billing as a merchant of record, with a checkout that handles sales tax and VAT for you.
* **Dodo Payments:** Dodo Payments as a merchant of record, with hosted checkout and sales tax, VAT and GST handled for you.
* **Creem:** Creem as a merchant of record for software and digital products, with hosted checkout and sales tax and VAT handled for you, in US dollars or euros.
* **Razorpay:** UPI, cards, netbanking and wallets through Razorpay Checkout, with refunds both ways.
* **Mollie:** cards, iDEAL, Bancontact, PayPal, Apple Pay and every other method on your Mollie account, on Mollie's hosted checkout, with refunds both ways.
* **Square:** cards, Apple Pay and Google Pay with Square's own payment form, in your Square location's currency, with refunds both ways.
* **Revolut:** cards, Revolut Pay and the other methods in your Revolut Merchant account on Revolut's hosted checkout, with cards saved for subscription renewals and refunds both ways.
* **Braintree:** cards with 3-D Secure in Braintree's fields on your checkout, saved cards, refunds and voids, and a merchant account per currency.
* **Airwallex (beta):** cards, wallets and the local methods switched on in your Airwallex account, on Airwallex's hosted payment page, with refunds both ways. Beta because Airwallex's Checkout Session API is in beta.
* **Paystack:** cards, bank transfer, USSD, mobile money and Apple Pay on Paystack's hosted checkout, for stores in Nigeria, Ghana, South Africa, Kenya and Côte d'Ivoire.
* **Flutterwave:** cards, bank transfer, mobile money and USSD on Flutterwave's hosted checkout, with refunds both ways.
* **Mercado Pago:** Checkout Pro for stores in Argentina, Brazil, Chile, Colombia, Mexico, Peru and Uruguay, with cards, Pix, boleto, OXXO and local methods in the account's currency.
* **Payment Gateway Tools:** take payments with more than one Polar, Paddle, Dodo Payments or Creem account.

The email for failed live payments in Extra Enhancements watches these gateways.

= Need more? =

Stackless (the full plugin) adds subscriptions with automatic renewals and saved payment methods, a WooCommerce Subscriptions importer, software licensing, multi-currency, invoices and quotes, order bumps, post-purchase offers, abandoned checkout emails, gift cards, wholesale pricing, product add-ons, delivery slots and more. The Dashboard lists those modules with a short description of each; nothing in Lite is locked, time-limited or reduced.

= Privacy =

Stackless Lite sends no usage data and has no tracking.
To offer updates it asks gauravtiwari.org about the latest Stackless Lite release about twice a day, with the standard WordPress request that every update check makes.
Back-in-stock alerts and wishlists store the email addresses and products customers give them in your own database.

== External services ==

The payment modules connect to the payment provider you switch on, and only that one. Nothing is sent until you add your API keys and a customer pays with that provider.

= Stripe =

When a customer pays with Stripe, the checkout loads Stripe.js from js.stripe.com so card details go straight to Stripe and never reach your server. Your site sends the order amount, currency, order ID, and the customer's name and email to the Stripe API (api.stripe.com) to create the payment, and Stripe sends payment events back to your site's webhook. With Stripe Managed Payments, the buyer pays on a page of your store that embeds Stripe Checkout (js.stripe.com); Stripe is the seller of record and receives the order's line items, amounts and the customer's email. Stripe's [Services Agreement](https://stripe.com/legal/ssa) and [Privacy Policy](https://stripe.com/privacy) apply.

= PayPal =

When a customer pays with PayPal, the checkout loads the PayPal JavaScript SDK from www.paypal.com and your site creates and captures the order through the PayPal API (api-m.paypal.com, or the sandbox in test mode), sending the order amount, currency, a description of the purchase and the order ID. PayPal card fields and Fastlane load from www.paypal.com, so card details go to PayPal and never reach your server; card payments also send the billing address for verification, and Fastlane looks up the buyer's email with PayPal. Apple Pay through PayPal loads Apple Pay JS from applepay.cdn-apple.com and Google Pay loads from pay.google.com; both receive the total and currency for the payment sheet. PayPal sends payment events back to your site's webhook. PayPal's [User Agreement](https://www.paypal.com/us/legalhub/useragreement-full) and [Privacy Statement](https://www.paypal.com/us/legalhub/privacy-full) apply.

= Polar =

When a customer pays with Polar, your site creates a checkout through the Polar API (api.polar.sh, or sandbox-api.polar.sh in test mode), sending the products, amount, currency, order ID and the customer's email, and sends the customer to Polar's hosted checkout. Polar sends payment events back to your site's webhook. Polar's [Terms of Service](https://polar.sh/legal/terms) and [Privacy Policy](https://polar.sh/legal/privacy) apply.

= Paddle =

When a customer pays with Paddle, the pay page loads Paddle.js from cdn.paddle.com and your site creates a transaction through the Paddle API (api.paddle.com, or sandbox-api.paddle.com in test mode), sending the products, amount, currency, order ID and the customer's email. Paddle sends payment events back to your site's webhook. Paddle's [Terms](https://www.paddle.com/legal/terms) and [Privacy Policy](https://www.paddle.com/legal/privacy) apply.

= Dodo Payments =

When a customer pays with Dodo Payments, your site creates a checkout through the Dodo Payments API (live.dodopayments.com, or test.dodopayments.com in test mode), sending the products, amount, currency, order ID and the customer's name and email, and sends the customer to Dodo's hosted checkout. Dodo Payments sends payment events back to your site's webhook. Dodo Payments' [Terms of Use](https://dodopayments.com/legal/terms-of-use) and [Privacy Policy](https://dodopayments.com/legal/privacy-policy) apply.

= Creem =

When a customer pays with Creem, your site creates a product and a checkout through the Creem API (api.creem.io, or test-api.creem.io in test mode), sending the product name, price, currency, order ID, subscription schedule and the customer's email, and sends the customer to Creem's hosted checkout. Creem sends payment, subscription and refund events back to your site's webhook. Creem's [Terms of Service](https://www.creem.io/terms) and [Privacy Policy](https://www.creem.io/privacy) apply.

= Razorpay =

When a customer pays with Razorpay, the order's payment page loads Razorpay Checkout from checkout.razorpay.com, where the buyer enters payment details with Razorpay, never on your store. Your site creates the order through the Razorpay API (api.razorpay.com), sending the amount, currency, order ID and your site's host name. Razorpay sends payment and refund events back to your site's webhook. Razorpay's [Terms and Conditions](https://razorpay.com/terms/) and [Privacy Policy](https://razorpay.com/privacy-policy/) apply.

= Mollie =

When a customer pays with Mollie, your site creates a payment through the Mollie API (api.mollie.com), sending the amount, currency, a description with the order number, the order ID, your site's host name, the return and webhook URLs, and the billing name, email and address, and sends the customer to Mollie's hosted checkout on www.mollie.com. Your site reads each payment back from the Mollie API before it changes an order. Mollie's [User Agreement](https://www.mollie.com/legal/user-agreement) and [Privacy Statement](https://www.mollie.com/legal/privacy) apply.

= Square =

When a customer pays with Square, the checkout loads Square's Web Payments SDK from web.squarecdn.com (sandbox.web.squarecdn.com in sandbox mode), so card details go from the browser to Square and never reach your server. Your site creates the payment through the Square API (connect.squareup.com, or connect.squareupsandbox.com in sandbox mode), sending the amount, currency, order ID, a note with the order number, and the buyer's email and billing address, and for a saved card a Square customer (name and email). Square sends payment and refund events back to your site's webhook. Square's [General Terms of Service](https://squareup.com/us/en/legal/general/ua) and [Privacy Notice](https://squareup.com/us/en/legal/general/privacy) apply.

= Paystack =

When a customer pays with Paystack, your site starts a transaction through the Paystack API (api.paystack.co), sending the amount, currency, order ID and number, and the customer's email and name, and sends the customer to Paystack's hosted checkout. Paystack sends payment, refund and dispute events back to your site's webhook. Paystack's [Terms of Service](https://paystack.com/terms) and [Merchant Privacy Policy](https://paystack.com/privacy/merchant) apply.

= Flutterwave =

When a customer pays with Flutterwave, your site creates a payment link through the Flutterwave API (api.flutterwave.com), sending the amount, currency, order ID and number, and the customer's email, name and phone, and sends the customer to Flutterwave's hosted checkout. Flutterwave sends payment and refund events back to your site's webhook. Flutterwave's [Terms and Conditions](https://flutterwave.com/us/terms) and [Privacy Notice](https://flutterwave.com/us/privacy-notice) apply.

= Mercado Pago =

When a customer pays with Mercado Pago, your site creates a Checkout Pro preference through the Mercado Pago API (api.mercadopago.com), sending the order total, currency, order ID and number, and the customer's email and name, and sends the customer to Mercado Pago's checkout. Your site also reads the account's country from the API when you save the access token. Mercado Pago sends payment notifications back to your site's webhook. Mercado Pago's terms and privacy policy for your account's country apply, for example in [Argentina](https://www.mercadopago.com.ar/ayuda/terminos-y-politicas_194) ([privacy](https://www.mercadopago.com.ar/privacidad)), [Brazil](https://www.mercadopago.com.br/ajuda/termos-e-politicas_194) ([privacy](https://www.mercadopago.com.br/privacidade)) and [Mexico](https://www.mercadopago.com.mx/ayuda/terminos-y-politicas_194) ([privacy](https://www.mercadopago.com.mx/privacidad)).

= Revolut =

When a customer pays with Revolut, your site creates an order through the Revolut Merchant API (merchant.revolut.com, or sandbox-merchant.revolut.com in test mode), sending the amount, currency, order ID and number, your site's name, item names and quantities, the customer's name and email, the shipping address, and the return address. The customer pays on checkout.revolut.com, or, to save a card, in Revolut's window loaded from the API host, which also receives the billing address. Card details go straight to Revolut and never reach your server. Revolut sends payment, refund and dispute events back to your site's webhook. Revolut's [Business Acquiring Terms](https://www.revolut.com/legal/business-acquiring/) and [Privacy Notice](https://www.revolut.com/legal/privacy/) apply.

= Airwallex (beta) =

When a customer pays with Airwallex, your site creates a Checkout Session through the Airwallex API (api.airwallex.com, or api.sandbox.airwallex.com in test mode), sending the amount, currency, order number and reference, the customer's name, email and country, the return addresses, and the plugin's version, and sends the customer to Airwallex's hosted checkout on airwallex.com. For saved cards and refunds it also sends the saved card's IDs and the refund reason. Card details go straight to Airwallex and never reach your server. Airwallex sends payment, refund and dispute events back to your site's webhook. Checkout Session is an API Airwallex labels beta. Airwallex's [Terms](https://www.airwallex.com/terms/sign-up-terms) and [Privacy Policy](https://www.airwallex.com/terms/privacy-policy) apply.

= Braintree =

When a customer pays with Braintree, the checkout loads Braintree's SDK from js.braintreegateway.com and its card fields from assets.braintreegateway.com, so card details go straight to Braintree and never reach your server. For 3-D Secure the browser sends Braintree the amount and the customer's name, email and billing address, and Braintree shows the bank's check. Your site creates the payment through the Braintree API (payments.braintree-api.com and api.braintreegateway.com, or their sandbox hosts), sending the amount, currency, an order reference, the customer's email, the billing name and address, for saved cards a Braintree customer (name and email), refund amounts, and the plugin's version. The order reference carries a hashed marker of your site. Braintree's SDK also sends browser and usage data to Braintree and www.paypal.com, and 3-D Secure contacts CardinalCommerce and the card's issuer. If you turn on Fraud tools, the checkout also loads PayPal's device scripts from c.paypal.com and b.stats.paypal.com and passes their device data to Braintree. Braintree sends dispute and settlement events back to your site's webhook. Braintree's [agreements and policies](https://www.braintreepayments.com/legal) and PayPal's [Privacy Statement](https://www.paypal.com/us/legalhub/privacy-full) apply.

= Links =

* [Product page and free download](https://gauravtiwari.org/product/stackless-lite-for-woocommerce/)
* [Documentation](https://gauravtiwari.org/docs/stackless-for-woocommerce/)
* [Source code on GitHub](https://github.com/wpgaurav/stackless-lite-for-woocommerce)
* [Stackless for WooCommerce](https://gauravtiwari.org/product/stackless-for-woocommerce/), the full plugin

== Source code and libraries ==

The admin toasts in `assets/js/toast.js` bundle [Notch Toast](https://github.com/Devsethi3/notch-toast) 0.2.0 and [Motion](https://motion.dev/) 14.7.1, both MIT licensed (see `assets/js/toast.LICENSE.txt`). React comes from WordPress. `assets/js/toast.js` is the readable build and `toast.min.js` its minified copy; the source (`tools/build/toast/entry.js`) and the build script (`tools/build/toast.mjs`) are in the [GitHub repository](https://github.com/wpgaurav/stackless-lite-for-woocommerce).

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the ZIP from Plugins → Add New → Upload Plugin, or upload the `stackless-lite` folder to `/wp-content/plugins/`.
3. Activate Stackless Lite for WooCommerce.
4. Open Stackless → Dashboard and switch on the modules you need.
5. Configure each module under Stackless → Settings.

== Frequently Asked Questions ==

= Is anything in Lite locked or time-limited? =

No. Every Lite module is complete and free forever. The Dashboard also describes the modules that only Stackless has, but those are descriptions with a link, not disabled features.

= How do I upgrade to Stackless? =

Buy Stackless from gauravtiwari.org, then upload and activate it from Plugins → Add New → Upload Plugin. You don't need to deactivate Lite first: Stackless switches Lite off on activation and shows "Stackless replaced Stackless Lite; your settings and data carried over". You can then delete Stackless Lite.

= Do I lose my settings, wishlists or saved carts when I upgrade? =

No. Stackless and Stackless Lite use the same option names, product meta, database tables, hooks and REST routes. Everything you set up in Lite (module switches, settings, wishlists, saved carts, back-in-stock subscribers, quantity limits and other product settings) is read by Stackless unchanged.

= Can I go back from Stackless to Lite? =

Yes. Deactivate Stackless, then activate Lite. Lite keeps working with its own modules and leaves everything else Stackless stored (subscriptions, licenses, invoices and their settings) untouched in the database, so switching back to Stackless later picks it up again.

= Can both plugins be active at the same time? =

No, and you don't need that: Stackless contains every Lite module. While Stackless is active, Lite stays idle and Stackless deactivates it.

= Does deleting Lite delete my data? =

No. Data is kept unless you define `STACKLESS_REMOVE_ALL_DATA` as true in wp-config.php before deleting the plugin, and even then nothing is removed while Stackless is installed, because it uses the same data.

= Does it work with the Cart and Checkout blocks? =

Yes. Every module that touches the cart or checkout supports the Cart and Checkout blocks and the classic checkout.

= How does Lite update? =

Through the normal WordPress update screens, from gauravtiwari.org. No license key or account is needed.

== Changelog ==

= 2.7.6 =
* Fix: a module's page in My Account opens as soon as the module is on, and after you change the page's address. Before, customers could get a 404 until someone opened a Stackless screen. This affected Saved carts and Wishlist. A store that has the 404 is repaired by this update.

= 2.7.5 =
* Fix: with pay on delivery, a service product shows its instructions and booking link once the order is paid or completed. Before, customers saw them as soon as the order was placed. The "Before payment" note now shows without saving the settings first.
* Fix: after Restore cart, the Cart block says the cart is back and names any product that was left out. Removing a saved cart, or a save that fails, keeps the customer on the Saved carts tab.
* Fix: the Cart and Checkout blocks show a product's own free price text, not only the store's.
* Improved: hints and long labels line up on the product screen, affiliate buttons have space below them, and the settings for sold count, custom Add to cart text and free price text are clearer.

= 2.7.4 =
* Fix: the shorter checkout no longer erases a signed-in customer's saved address. When the Checkout block hid address fields on an order, those fields were emptied in the customer's account too: often the state, or the whole address with "Hide fields" on. They now keep what was saved. Addresses that were already erased don't come back, so those customers need to enter them again.
* Fix: "Checkout consents" has space above it on the thank-you page and in My Account, and the gap above First name is gone when the country field is hidden.

= 2.7.1 =
* Fix: text typed at the Checkout block no longer disappears while a custom price updates the cart.

= 2.7.0 =
* Improve email previews, show unsaved changes and handle missing placeholders.
* Allow business buyers to enter billing details on digital orders and improve checkout display.
* Support WooCommerce 11.4.

= 2.7.0-beta.1 =
* Test WooCommerce 11.4 support, including checkout fields and shared email previews.

= 2.7.0-alpha.3 =
* Switch between HTML and plain text previews, choose the sample email and see unsaved edits.
* Hide the store name along with the logo when branding is off and handle missing email placeholders.

= 2.7.0-alpha.2 =
* Optionally ask only business buyers for a billing address on digital orders.
* Hide the Stripe Managed Payments tax note on free orders.

= 2.7.0-alpha.1 =
* Separate email editing access from general WooCommerce administration.

= 2.6.1 =
* Fixed: simultaneous Dashboard changes preserve both choices. A module that fails setup stays off and shows how to retry.

= 2.6.0 =
* New: the Dashboard's Stackless cards list White label, which puts an agency's name, icon and links in place of Stackless and tidies the WooCommerce admin on client sites. It's part of Stackless 2.6.0.

= 2.5.0 =
* New: Email templates for the Back in stock emails. Edit the confirmation and the "back in stock" email under Stackless → Emails, with placeholders, a live preview on desktop and phone, the plain-text copy and a test sent to yourself. The Layout tab keeps your WooCommerce email styling by default, or switches to the Stackless layout or plain text.
* Fixed: on a dark page PayPal's buttons sit on a white card, so PayPal's own text stays readable.

= 2.4.0 =
* New: German, Spanish, French and Italian translations, including the block editor strings.
* Improved: the Stackless cards on the Dashboard use the same names, short descriptions, groups and card layout as Stackless, and each module's details page has one Upgrade button and a Documentation link. Product feeds is listed too.
* New: PayPal disputes. An inquiry, claim or chargeback shows on the order with its reason, amount and response deadline, with Refund customer and Accept dispute while PayPal waits for you. A staging copy never accepts.
* New: Back-in-stock alerts removes unconfirmed sign-ups after seven days and emailed, failed or unsubscribed alerts after 30. Confirmed alerts waiting for stock are kept.
* Improved: every Stackless screen shares one header with a Documentation link beside the title and one highlighted action, and empty lists show one card instead of empty tables and filters.
* Improved: on a phone no Stackless screen scrolls sideways, and Settings folds its module list into one row above the form.
* Fixed: Stripe confirms a webhook only after its result is saved, so Stripe retries anything that wasn't recorded.
* Fixed: after an update, browsers and caching proxies could keep serving the previous version's styles and scripts. Each file link now changes whenever its file does.

= 2.3.0 =
* Improved: product editor help. Each section has a "?" button that opens a short explanation and its documentation links, in place of rows of links.
* Improved: the Buy link box in the product sidebar has a "Copy buy link" button and folds its options under "Customize link"; on drafts it explains that links work once the product is published.
* Improved: Polar billing on the product editor follows the product's own schedule instead of a separate, unsaved choice, and the Polar product IDs sit in a collapsed "Payment provider" section.
* Improved: the Details tab starts as digital or software for virtual and downloadable products, and quantity limit and free price text fields line up with the rest of the editor.

= 2.2.1 =
* Fixed: subscription coupons that only discount the first payment now work with Polar and Dodo Payments. The difference is sent as a one-time discount on the first charge, limited to that product and one use, so renewals return to the full price. Signup fees are still refused, since both providers bill one price every cycle.

= 2.1.2 =
* Fixed: the Lite updater checks the downloaded ZIP against its published SHA-256 even if the release feed is temporarily unavailable. It can use a previously fetched checksum and pauses the update if it has no valid checksum.

= 2.1.1 =
* Fixed: Google Pay and Apple Pay through Square on block checkout show the current order total after a coupon, shipping or quantity change. A wallet payment for any other total, or from a checkout page opened before this update, is refused, and nothing is charged.
* Fixed: when Square doesn't answer a payment request, that payment may still go through, so the order is now held until Square shows the result. While it is held, nothing else can pay for that purchase: no other card, saved card or wallet, no other payment method, no changed cart or new order from the same cart, and no pay link. The buyer is told that payment may still go through and not to pay again, and later attempts charge nothing. In 2.1.0 this covered only a different saved card on the same order.
* Fixed: a held order settles from the Square payment webhook, from checks of Square that start a few minutes later, when the buyer tries again, or from "Check Square for the held payment" under Order actions. If Square shows no payment after about 30 minutes, the hold is released and the order can be paid. "Release the Square hold" under Order actions frees it sooner. Held orders aren't canceled as unpaid.
* Fixed: two tabs or windows placing the same first order at once are charged once. The second is told the cart was just paid.
* Fixed: a held Square payment no longer keeps the buyer's email or billing address on the order. Data that 2.1.0 kept this way is removed when the order settles and by the WooCommerce personal data eraser.

= 2.1.0 =
* New: Revolut gateway, with Revolut's hosted checkout, refunds both ways and a signed webhook.
* New: Airwallex gateway (beta), with hosted checkout for cards and local methods, refunds and disputes. Airwallex's Checkout Session API is itself in beta.
* New: Braintree gateway, with card fields and 3-D Secure on your checkout, refunds, voids and disputes.
* Fixed: Square takes new cards on classic checkout again. The card was never tokenized there, so checkout asked for card details the buyer had already entered.
* Fixed: Square shows one card form and one set of wallet listeners, and a declined card no longer leaves pay-for-order or Add payment method blocked.
* Fixed: paying with Google Pay or Apple Pay through Square charges the wallet. With a saved card selected, that card was charged instead.
* Fixed: a Google Pay or Apple Pay result that returns after the buyer picked another method on block checkout charges nothing, and a repeated click no longer pays twice.
* Fixed: after Square declines a saved card at checkout, another saved card can be used. If the result of a saved-card payment is unknown, that order refuses a different Square card until the result is known.
* Fixed: Place order with a typed card charges that card, never a wallet token left from an earlier attempt.
* Fixed: Square's settings no longer cause a fatal error when another plugin loads payment gateways early.

= 2.0.4 =
* Fixed: one-time checkout with Creem no longer sends a billing field that Creem rejects, and a product archived in Creem no longer blocks checkout.
* Fixed: paying again for an order no longer starts a second Creem payment when the first went through or can't be checked.
* Fixed: a Creem payment from a replaced checkout is noted on the order to refund, and holds the order while it is unpaid.
* Fixed: a subscription started by a duplicate Creem checkout no longer takes the place of the customer's subscription. Subscriptions already linked wrongly this way need a manual check.
* Fixed: an expired event from Creem no longer ends a subscription Creem still bills, and an older event can't undo a newer one.
* Fixed: the return from Creem and the check for an existing webhook are more reliable.
* Fixed: paying again for an order no longer starts a second Paddle payment when the first went through or can't be checked. An open payment is canceled in Paddle before a new one replaces it.
* Fixed: a Paddle payment an order wasn't waiting for is noted on the order to refund, and holds the order while it is unpaid.
* Fixed: when an earlier payment can't be checked, the order gets a note, and "Allow a new Paddle payment" under Order actions lets you release it after checking it in Paddle.
* Fixed: a fully refunded Paddle payment can't complete an order when the buyer returns to the store.
* Fixed: a subscription started by a duplicate Paddle payment no longer takes the place of the customer's subscription, and canceling the duplicate in Paddle no longer cancels it. Subscriptions already linked wrongly or canceled this way need a manual check.

= 2.0.1 =
* Fixed: with PayPal card fields on, PayPal's own card button comes back when PayPal doesn't offer card fields to the account, currency or buyer.
* Fixed: Mercado Pago on the Checkout block is offered only in the connected account's currency.

= 2.0.0 =
* New: Creem, Razorpay, Mollie, Square, Paystack, Flutterwave and Mercado Pago gateways, in the Checkout block and the classic checkout.
* New: Creem as a merchant of record for software and digital products, with hosted checkout. On a public HTTPS site, saving an API key creates the webhook, and Payment Gateway Tools can run one copy per Creem store.
* New: Razorpay Checkout for UPI, cards, netbanking and wallets, with refunds both ways and a signed webhook.
* New: Mollie's hosted checkout with every method on your Mollie account, an optional method picker, refunds both ways and chargeback notes.
* New: Square's card form with buyer verification, Google Pay and Apple Pay, and refunds both ways. Saving the settings fills in your main location and its currency and creates a signed webhook.
* New: Paystack, Flutterwave and Mercado Pago take one-time payments on each provider's hosted checkout, with refunds from the order screen and provider-side refunds recorded on the order. Mercado Pago holds boleto, OXXO and other cash payments until they clear.
* New: Stripe Managed Payments, a second Stripe gateway with Stripe as merchant of record for digital products. Stripe handles sales tax, VAT and disputes, and buyers pay in Stripe Checkout embedded in a page of your store.
* New: PayPal card fields with 3D Secure, on by default for new PayPal setups; stores that set PayPal up before 2.0 turn them on in the PayPal settings.
* New: Fastlane by PayPal for guest buyers in the US, and Apple Pay and Google Pay through PayPal. Stackless serves Apple's domain association file for you.
* Improved: saving the Stripe settings adds any missing events to an existing Stripe webhook.
* Improved: the email for failed live payments watches only live calls on providers whose test and live modes share one API host, so test-mode failures don't email you.
* New for developers: `stackless_buy_link_url` builds a signed Buy Link from other plugins, and each new gateway fires a `stackless_{gateway}_gateway_webhook` action.

= 1.9.1 =
* Fixed: on stores without a persistent object cache, each Stackless setting left at its default no longer costs a database query on every page. Stackless loads them all in one query.

= 1.8.0 =
* New: short confirmations on Stackless admin screens, such as "Settings saved." and switching a module on or off, show as a toast that drops from the admin bar. Errors and longer messages stay on the page.

= 1.7.1 =
* New: Stripe, PayPal, Polar, Paddle and Dodo Payments gateways and Payment Gateway Tools are now part of Stackless Lite.
* New: each payment gateway's settings have buttons that open the provider's API key page for live and test mode. Saving Stripe, PayPal or Paddle keys on a live HTTPS site creates the webhook and saves its signing secret or ID for you.
* New: activating Stackless switches off Stackless Lite, keeps all of its settings and data, and turns on Stackless updates.
* Fixed: when a payment webhook and the customer's return arrived at the same moment, an order could be completed twice and send duplicate emails.
* Fixed: PayPal never captures a second payment for an order another tab already paid.
* Fixed: a Paddle payment that used a Paddle discount code no longer counts as paying the full order, and the Paddle checkout no longer shows a discount field.
* Fixed: Hide Price Until Login no longer lets Store API price filters reveal hidden prices.
* Fixed: a Buy link or a Saved Carts "Replace" that cannot add anything keeps the shopper's cart.
* Fixed: a shared wishlist shows who saved it again.
* Changed: passes WordPress Plugin Check.

= 1.7.0 =
* First public release.
