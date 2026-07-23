# Kinexmedia_Checkout-osc

**One Step Checkout for Magento 2** — merges shipping and payment into a single, configurable checkout page. Built and tested against the latest Magento 2 (Open Source / Adobe Commerce) release line.

[![Magento](https://img.shields.io/badge/Magento-2.4.x-orange.svg)](https://experienceleague.adobe.com/en/docs/commerce-operations/release/notes/overview)
[![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-Proprietary-blue.svg)](#license)

---

## Overview

`Kinexmedia_Checkout` (module code `Kinexmedia_Checkout`) replaces Magento's default two-step checkout flow with a single-page checkout experience, while staying fully compatible with core checkout APIs, payment methods, and shipping carriers — no core file overrides required.

## Features

- **One Step Checkout** — shipping address, shipping method, payment, and order review on a single page.
- **Ajax shipping & rate updates** — totals and shipping methods refresh live as the address is completed, no full page reload.
- **Inline cart editing** — update quantities or remove items directly from the order summary sidebar during checkout.
- **Guest checkout toggle** — enable/disable guest checkout independently of the store-wide setting.
- **Discount code field** — show/hide the coupon code input on the checkout page.
- **Newsletter opt-in** — optional subscription checkbox, processed on order placement.
- **Order comments** — optional customer comment box, saved to the quote and carried onto the order.
- **Payment method allow-list** — restrict checkout to a comma-separated list of payment method codes (e.g. `checkmo,banktransfer,cashondelivery`), layered on top of the standard Stores → Sales → Payment Methods configuration.
- **Configurable address fields** — show/hide individual address fields (company, telephone, region, etc.).
- **Floating labels & inline validation** — modernized form styling and payment error handling out of the box.
- CSRF-protected AJAX controllers for cart updates and checkout data (form-key validated).

All behavior is driven by `di.xml` plugins and a `checkout_index_index.xml` layout/JS-layout merge — the module does not override any Magento core templates or blocks.

## Requirements

| Dependency | Version |
|---|---|
| Magento Open Source / Adobe Commerce | 2.4.x (latest) |
| PHP | 8.1+ |
| `Magento_Checkout` | required (module sequence) |
| `Magento_SalesRule` | required (module sequence) |

## Installation

### Via Composer (recommended)

```bash
composer require kinexmedia/module-checkout
bin/magento module:enable Kinexmedia_Checkout
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f
bin/magento cache:flush
```

### Manual installation

1. Download or clone this repository.
2. Copy the module into your Magento installation:
   ```bash
   mkdir -p app/code/Kinexmedia
   cp -r Kinexmedia_Checkout-osc/app/code/Kinexmedia/Checkout app/code/Kinexmedia/Checkout
   ```
3. Enable the module:
   ```bash
   bin/magento module:enable Kinexmedia_Checkout
   bin/magento setup:upgrade
   bin/magento setup:di:compile
   bin/magento setup:static-content:deploy -f
   bin/magento cache:flush
   ```

## Configuration

In the Admin Panel, go to **Stores → Configuration → Kinexmedia → Kinexmedia Checkout → Checkout Settings**.

| Setting | Description | Default |
|---|---|---|
| Enable Kinexmedia Checkout | Turns the merged one-step checkout on/off. When disabled, storefront reverts to default two-step checkout. | Yes |
| Allow Guest Checkout | Enables guest checkout on the OSC page. | Yes |
| Enable Ajax Shipping/Rate Updates | Live shipping/totals updates without a full page reload. | Yes |
| Enable Inline Cart Editing | Qty changes/removal from the order summary sidebar. | Yes |
| Show Discount Code Field | Displays the coupon code input. | Yes |
| Show Newsletter Subscription Checkbox | Displays a newsletter opt-in checkbox. | No |
| Show Order Comments Box | Displays a free-text order comment box. | Yes |
| Restrict Payment Methods | Limits checkout to the codes below. | No |
| Allowed Payment Method Codes | Comma-separated, lowercase payment method codes. | `checkmo,banktransfer,cashondelivery` |

Address field visibility (first/last name, company, street, city, region, postcode, country, telephone) is controlled via `etc/config.xml` defaults and can be overridden per scope through `config.xml` or the Magento configuration system if exposed further.

## Uninstallation

```bash
bin/magento module:disable Kinexmedia_Checkout
composer remove kinexmedia/module-checkout
bin/magento setup:upgrade
bin/magento cache:flush
```

## Module Structure

```
app/code/Kinexmedia/Checkout/
├── Controller/
│   ├── Ajax/SaveData.php          # Persists newsletter opt-in & order comment (CSRF-protected)
│   └── Cart/Update.php            # Inline cart qty update / remove (CSRF-protected)
├── Model/CheckoutConfigProvider.php
├── Observer/
│   ├── ProcessNewsletter.php
│   └── SaveOrderComment.php
├── Plugin/
│   ├── Checkout/
│   │   ├── CheckoutIndexPlugin.php
│   │   ├── DefaultConfigProviderPlugin.php
│   │   ├── GuestCheckoutPlugin.php
│   │   └── LayoutProcessorPlugin.php
│   └── Quote/PaymentMethodManagementPlugin.php
├── etc/
│   ├── acl.xml
│   ├── adminhtml/system.xml
│   ├── config.xml
│   ├── db_schema.xml
│   ├── events.xml
│   ├── frontend/di.xml
│   ├── frontend/routes.xml
│   └── module.xml
└── view/frontend/
    ├── layout/checkout_index_index.xml
    ├── requirejs-config.js
    └── web/ (css, js mixins/views/models, knockout templates)
```

## Support

Please open an [issue](../../issues) for bugs or feature requests.

## License

Proprietary — © Kinexmedia. All rights reserved unless otherwise licensed.
