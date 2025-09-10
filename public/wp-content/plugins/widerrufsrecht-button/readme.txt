=== Widerrufsrecht Button ===
Contributors: dkt
Tags: woocommerce, withdrawal, widerruf, button, legal
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a withdrawal button for WooCommerce orders with REST API and logging capabilities.

== Description ==

The Widerrufsrecht Button plugin adds a customizable withdrawal (Widerruf) button to your WooCommerce store, allowing customers to easily submit withdrawal requests in compliance with German/EU consumer protection laws.

= Features =

* **Multiple Button Placements**: Thank you page, My Account orders, single order view, and email integration
* **Frontend Confirmation Flow**: JavaScript-powered modal with confirmation step before submission
* **Immediate Acknowledgement Emails**: Automatic HTML/plain text emails sent to customers upon withdrawal
* **REST API Integration**: Full REST API support with nonce security for withdrawal submissions
* **Comprehensive Logging**: Track all withdrawal requests with email delivery status
* **Email Notifications**: Automatic notifications for both admin and customers with customizable templates
* **WP-CLI Support**: Test and manage withdrawal requests via command line
* **Internationalization**: German and English locale support with automatic text defaults
* **Accessibility**: Keyboard-accessible modals with proper ARIA attributes
* **Security**: Nonce-protected URLs and REST endpoints for maximum security
* **License System Ready**: Built-in license validation framework for pro features

= Usage =

**Shortcode**
Use `[withdrawal_button]` to display the button anywhere in your content.

**Automatic Placement**
Configure automatic button placement in WooCommerce → Widerrufsrecht Button settings:
- Thank you pages after order completion
- My Account orders list with action buttons
- Single order view in My Account
- Customer email notifications (Processing, Completed, On-Hold, Invoice)

**Frontend Confirmation Flow**
1. Customer clicks withdrawal button
2. Form modal opens for name, email, and optional reason
3. Confirmation modal appears with customizable message
4. Upon confirmation, withdrawal is submitted via secure REST API
5. Success message displays with request ID and timestamp
6. Immediate acknowledgement email sent to customer

**REST API**
Submit withdrawal requests programmatically:
`POST /wp-json/widerruf/v1/request`
Requires `X-WP-Nonce` header with `widerruf_request` nonce.

**WP-CLI Commands**
- `wp widerruf test` - Test the REST API with mock data
- `wp widerruf log` - View withdrawal request log
- `wp widerruf clear-log` - Clear the request log

**Email Templates**
Customize acknowledgement emails with variable substitution:
- `{name}` - Customer name
- `{order_id}` - Order number  
- `{timestamp}` - Submission timestamp
- `{site_name}` - Website name
- `{site_url}` - Website URL

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/widerrufsrecht-button/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Configure settings under WooCommerce → Widerrufsrecht Button
4. Use the shortcode `[withdrawal_button]` or configure automatic placement

= Requirements =

* PHP 8.1 or higher
* WooCommerce plugin installed and activated
* WordPress 6.0 or higher

== Frequently Asked Questions ==

= How do I customize the button appearance? =

The button uses the CSS class `widerrufsrecht-button`. You can add custom CSS to your theme to style it according to your needs.

= Can I use this plugin without WooCommerce? =

No, this plugin requires WooCommerce to be installed and activated as it integrates with WooCommerce order and product functionality.

= Where are withdrawal requests stored? =

All withdrawal requests are stored in the WordPress database as an option and can be viewed through the admin interface or WP-CLI.

= Can I integrate this with my CRM or external system? =

Yes, you can use the REST API endpoint to submit and retrieve withdrawal requests programmatically.

== Screenshots ==

1. Settings page in WooCommerce admin
2. Withdrawal button on product page
3. Withdrawal request modal form
4. Confirmation message after submission

== Changelog ==

= 1.0.0 =
* Initial release
* Basic withdrawal button functionality
* REST API integration
* Email notifications
* WP-CLI commands
* Settings page
* Logging system

== Upgrade Notice ==

= 1.0.0 =
Initial release of the Widerrufsrecht Button plugin.

== Privacy Policy ==

This plugin stores customer withdrawal requests including:
* Customer name and email
* Order ID (if applicable)
* Withdrawal reason (optional)
* IP address
* Timestamp

This data is stored in the WordPress database and is used solely for processing withdrawal requests in compliance with legal requirements.