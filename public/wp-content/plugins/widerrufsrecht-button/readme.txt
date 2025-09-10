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

* **Full Withdrawal Form**: Complete accessible withdrawal form with contact information, order verification, and file uploads
* **File Upload Support**: Allow customers to attach images, PDFs, and other relevant documents to their withdrawal requests
* **Multiple Button Placements**: Thank you page, My Account orders, single order view, and email integration
* **Tabbed Admin Interface**: Organized settings across General, Placements, Emails, Form Settings, Privacy, Logs, and License tabs
* **Order Verification**: Automatic pre-filling of customer information based on order details with secure nonce verification
* **Rate Limiting**: Built-in protection against spam submissions with configurable limits
* **Immediate Acknowledgement Emails**: Automatic HTML/plain text emails sent to customers upon withdrawal with attachment support
* **REST API Integration**: Full REST API support with nonce security for withdrawal submissions
* **Comprehensive Logging**: Track all withdrawal requests with email delivery status and attachment information
* **Admin Log List and CSV Export**: Advanced admin interface for viewing, filtering, and exporting withdrawal logs
* **Email Notifications**: Automatic notifications for both admin and customers with customizable templates
* **WP-CLI Support**: Test and manage withdrawal requests via command line
* **Internationalization**: German and English locale support with automatic text defaults
* **Accessibility**: Full accessibility compliance with semantic HTML, ARIA attributes, and keyboard navigation
* **Security**: Nonce-protected URLs, REST endpoints, file upload validation, and IP-based rate limiting
* **Privacy Compliance**: Built-in privacy information tab detailing data collection and storage practices
* **License System Ready**: Built-in license validation framework for pro features

= Usage =

**Shortcodes**
- Use `[withdrawal_form]` to display the full withdrawal form with file upload capabilities
- Use `[withdrawal_button]` to display the legacy modal-style button anywhere in your content

**Automatic Placement**
Configure automatic button placement in WooCommerce → Widerrufsrecht Button settings:
- Thank you pages after order completion
- My Account orders list with action buttons
- Single order view in My Account
- Customer email notifications (Processing, Completed, On-Hold, Invoice)

**Withdrawal Form Flow**
1. Customer accesses withdrawal form via shortcode `[withdrawal_form]` or placement links
2. Form automatically pre-fills order information if accessed with order context
3. Customer enters contact information and withdrawal reason
4. Optional file uploads for supporting documents (images, PDFs)
5. Form validation ensures all required fields are completed
6. Submission via secure AJAX with rate limiting protection
7. Success message displays with unique request ID and timestamp
8. Immediate acknowledgement email sent to customer with attachments
9. Admin notification email sent with complete submission details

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

**File Upload Configuration**
Configure file upload settings in Form Settings tab:
- Maximum number of files per request (default: 5)
- Maximum file size in MB (default: 10MB)
- Allowed file types: Images (JPG, PNG, GIF) and PDF documents
- Automatic image preview generation
- Secure file validation and sanitization

**Admin Interface**
The plugin provides a comprehensive tabbed admin interface:
- **General**: Basic button and confirmation settings
- **Placements**: Configure where withdrawal options appear
- **Emails**: Email templates and SMTP settings
- **Form Settings**: File upload limits and allowed types
- **Privacy**: Data collection and storage information
- **Logs**: View all withdrawal requests and email status
- **License**: Pro version license key management

**Withdrawal Logs Admin**
Access comprehensive withdrawal logs via WooCommerce → Withdrawal Logs:
- **Paginated List View**: 20 entries per page with sortable columns (ID, Date/Time, Name, Email, Order ID, Channel, IP, Attachments, Email Status)
- **Advanced Filtering**: Filter by date range, channel, email sent status, and search by name/email/order ID
- **Secure Detail Views**: Click "View" to see complete withdrawal details including attachment links
- **CSV Export**: Export filtered log data with all submission details in CSV format
- **Persistent Filters**: Filters are maintained across page navigation and detail views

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

= How do I customize the form and button appearance? =

The withdrawal form uses CSS classes starting with `withdrawal-form-` for styling. The button uses `widerrufsrecht-button` class. You can add custom CSS to your theme to style them according to your needs.

= How do I set up the withdrawal form? =

1. Go to WooCommerce → Widerrufsrecht Button → Form Settings
2. Configure file upload limits and allowed types
3. Create a page and add the `[withdrawal_form]` shortcode
4. Optionally enable automatic placement on thank you pages and My Account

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
* Customer name and email address
* Order ID (if applicable)
* Withdrawal reason (optional)
* Uploaded files and attachments (if provided)
* IP address for rate limiting and security
* Submission timestamp
* Request channel (form, button, API)

All data is stored in the WordPress database and uploaded files are stored in the WordPress media library. This information is used solely for processing withdrawal requests in compliance with consumer protection laws and is retained according to your site's data retention policies.