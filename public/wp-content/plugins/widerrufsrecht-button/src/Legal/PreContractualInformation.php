<?php

namespace DKT\Widerrufsrecht\Legal;

class PreContractualInformation
{
    /**
     * Get pre-contractual information according to Art. 6 EU Consumer Rights Directive
     *
     * @param WC_Product $product
     * @return array
     */
    public static function getPreContractualInformation($product)
    {
        return [
            'main_characteristics' => self::getMainCharacteristics($product),
            'trader_identity' => self::getTraderIdentity(),
            'total_price' => self::getTotalPrice($product),
            'delivery_arrangements' => self::getDeliveryArrangements($product),
            'payment_arrangements' => self::getPaymentArrangements(),
            'withdrawal_right' => self::getWithdrawalRightInfo($product),
            'contract_duration' => self::getContractDuration($product),
            'functionality_digital' => self::getDigitalContentFunctionality($product),
            'compatibility_digital' => self::getDigitalContentCompatibility($product),
            'complaint_handling' => self::getComplaintHandling(),
            'after_sales_service' => self::getAfterSalesService()
        ];
    }

    /**
     * Get main characteristics of goods or services (Art. 6(1)(a))
     */
    private static function getMainCharacteristics($product)
    {
        $characteristics = [];
        
        // Grundlegende Produktinformationen
        $characteristics['name'] = $product->get_name();
        $characteristics['description'] = $product->get_description();
        $characteristics['short_description'] = $product->get_short_description();
        
        // Produktspezifische Eigenschaften
        if ($product->has_dimensions()) {
            $characteristics['dimensions'] = [
                'length' => $product->get_length(),
                'width' => $product->get_width(),
                'height' => $product->get_height(),
                'weight' => $product->get_weight()
            ];
        }
        
        // Produktattribute
        $attributes = $product->get_attributes();
        foreach ($attributes as $attribute) {
            if ($attribute->get_visible()) {
                $characteristics['attributes'][$attribute->get_name()] = $attribute->get_options();
            }
        }
        
        // Kategorien
        $categories = get_the_terms($product->get_id(), 'product_cat');
        if ($categories && !is_wp_error($categories)) {
            $characteristics['categories'] = array_map(function($cat) {
                return $cat->name;
            }, $categories);
        }
        
        return $characteristics;
    }

    /**
     * Get trader identity and address (Art. 6(1)(b))
     */
    private static function getTraderIdentity()
    {
        $shop_name = get_bloginfo('name');
        $admin_email = get_option('admin_email');
        
        // WooCommerce Store-Informationen
        $store_address = [
            'company' => get_option('woocommerce_store_name', $shop_name),
            'address_1' => get_option('woocommerce_store_address'),
            'address_2' => get_option('woocommerce_store_address_2'),
            'city' => get_option('woocommerce_store_city'),
            'postcode' => get_option('woocommerce_store_postcode'),
            'country' => get_option('woocommerce_default_country'),
            'phone' => get_option('woocommerce_store_phone'),
            'email' => $admin_email
        ];
        
        return [
            'shop_name' => $shop_name,
            'legal_name' => get_option('woocommerce_store_name', $shop_name),
            'address' => $store_address,
            'contact' => [
                'email' => $admin_email,
                'phone' => get_option('woocommerce_store_phone'),
                'website' => home_url()
            ],
            'registration_number' => get_option('widerrufsrecht_company_registration', ''),
            'vat_number' => get_option('widerrufsrecht_vat_number', '')
        ];
    }

    /**
     * Get total price including taxes and additional charges (Art. 6(1)(c))
     */
    private static function getTotalPrice($product)
    {
        $price_info = [
            'base_price' => $product->get_price(),
            'regular_price' => $product->get_regular_price(),
            'sale_price' => $product->get_sale_price(),
            'price_html' => $product->get_price_html(),
            'currency' => get_woocommerce_currency(),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'tax_included' => function_exists('wc_prices_include_tax') ? wc_prices_include_tax() : false,
            'tax_display_mode' => get_option('woocommerce_tax_display_shop')
        ];
        
        // Zusätzliche Kosten
        $additional_costs = [];
        
        // Versandkosten (wenn verfügbar)
        if ($product->needs_shipping()) {
            $shipping_methods = WC()->shipping->get_shipping_methods();
            if (!empty($shipping_methods)) {
                $additional_costs['shipping'] = __('Versandkosten werden an der Kasse berechnet', 'widerrufsrecht-button');
            }
        }
        
        // Steuerinformationen
        if (function_exists('wc_tax_enabled') && wc_tax_enabled() && class_exists('WC_Tax')) {
            $tax_rates = \WC_Tax::get_rates($product->get_tax_class());
            $price_info['tax_rates'] = $tax_rates;
        }
        
        $price_info['additional_costs'] = $additional_costs;
        
        return $price_info;
    }

    /**
     * Get delivery arrangements and costs (Art. 6(1)(d))
     */
    private static function getDeliveryArrangements($product)
    {
        $delivery = [];
        
        if ($product->needs_shipping()) {
            // Lieferzeit
            $delivery['processing_time'] = get_post_meta($product->get_id(), '_processing_time', true) ?: 
                                         get_option('woocommerce_default_processing_time', '1-3 Werktage');
            
            // Verfügbare Versandmethoden
            $shipping_methods = [];
            
            if (class_exists('WC_Shipping_Zones')) {
                $shipping_zones = \WC_Shipping_Zones::get_zones();
                
                foreach ($shipping_zones as $zone_data) {
                    if (class_exists('WC_Shipping_Zone')) {
                        $zone = new \WC_Shipping_Zone($zone_data['id']);
                        foreach ($zone->get_shipping_methods(true) as $method) {
                            $shipping_methods[] = [
                                'id' => $method->id,
                                'title' => $method->get_title(),
                                'description' => $method->get_description(),
                                'cost' => $method->get_option('cost', 'Variable')
                            ];
                        }
                    }
                }
            }
            
            $delivery['shipping_methods'] = $shipping_methods;
            
            // Lieferadresse Beschränkungen
            $delivery['shipping_restrictions'] = self::getShippingRestrictions($product);
        } else {
            // Digitale Produkte oder Downloads
            $delivery['type'] = 'digital';
            $delivery['delivery_method'] = __('Sofortiger Download nach Zahlungseingang', 'widerrufsrecht-button');
            $delivery['processing_time'] = __('Sofort verfügbar', 'widerrufsrecht-button');
        }
        
        return $delivery;
    }

    /**
     * Get payment arrangements (Art. 6(1)(e))
     */
    private static function getPaymentArrangements()
    {
        $payment_methods = [];
        
        if (function_exists('WC') && WC()->payment_gateways) {
            $payment_gateways = WC()->payment_gateways->get_available_payment_gateways();
            
            foreach ($payment_gateways as $gateway) {
                if ($gateway->enabled === 'yes') {
                    $payment_methods[] = [
                        'id' => $gateway->id,
                        'title' => $gateway->get_title(),
                        'description' => $gateway->get_description(),
                        'icon' => $gateway->get_icon(),
                        'supports' => $gateway->supports
                    ];
                }
            }
        }
        
        return [
            'available_methods' => $payment_methods,
            'payment_terms' => get_option('widerrufsrecht_payment_terms', 
                                        __('Zahlung vor Lieferung', 'widerrufsrecht-button')),
            'due_date' => get_option('widerrufsrecht_payment_due', 
                                   __('Sofort bei Bestellung', 'widerrufsrecht-button'))
        ];
    }

    /**
     * Get withdrawal right information (Art. 6(1)(k))
     */
    private static function getWithdrawalRightInfo($product)
    {
        $withdrawal_info = [
            'has_right' => true,
            'period' => '14 Tage',
            'period_start' => __('ab Erhalt der Ware', 'widerrufsrecht-button'),
            'instruction_url' => home_url('/widerruf/'),
            'form_url' => home_url('/widerruf/formular/')
        ];
        
        // Prüfe Widerrufsausschlüsse - wir können nur Order-basierte Exceptions prüfen
        // Für Produktseiten ohne Order verwenden wir nur Produkt-Meta
        $withdrawal_info['exclusion_reason'] = [];
        
        // Prüfe Produkt-Meta für bekannte Ausschlüsse
        $product_exceptions = [];
        if ($product->get_meta('_withdrawal_exception_custom_made') === 'yes') {
            $product_exceptions[] = __('Nach Kundenspezifikation angefertigt', 'widerrufsrecht-button');
        }
        if ($product->get_meta('_withdrawal_exception_perishable') === 'yes') {
            $product_exceptions[] = __('Schnell verderbliche Ware', 'widerrufsrecht-button');
        }
        if ($product->get_meta('_withdrawal_exception_sealed_hygiene') === 'yes') {
            $product_exceptions[] = __('Versiegelte Hygieneartikel', 'widerrufsrecht-button');
        }
        if ($product->get_meta('_withdrawal_exception_sealed_media') === 'yes') {
            $product_exceptions[] = __('Versiegelte Audio/Video/Software', 'widerrufsrecht-button');
        }
        if ($product->get_meta('_withdrawal_exception_periodical') === 'yes') {
            $product_exceptions[] = __('Zeitung/Zeitschrift', 'widerrufsrecht-button');
        }
        
        if (!empty($product_exceptions)) {
            $withdrawal_info['has_right'] = false;
            $withdrawal_info['exclusion_reason'] = $product_exceptions;
        }
        
        // Digitale Inhalte - besondere Regelungen
        if ($product->is_virtual() || $product->is_downloadable()) {
            $withdrawal_info['digital_content_notice'] = __(
                'Bei digitalen Inhalten erlischt das Widerrufsrecht mit Beginn der Ausführung des Vertrags, ' .
                'sofern Sie ausdrücklich zugestimmt haben und bestätigt haben, dass Sie Ihr Widerrufsrecht verlieren.',
                'widerrufsrecht-button'
            );
        }
        
        return $withdrawal_info;
    }

    /**
     * Get contract duration information (Art. 6(1)(n))
     */
    private static function getContractDuration($product)
    {
        // Standard: Einmaliger Kauf
        $duration = [
            'type' => 'one_time',
            'description' => __('Einmaliger Kauf', 'widerrufsrecht-button')
        ];
        
        // Prüfe ob es sich um ein Abonnement handelt
        if (class_exists('WC_Subscriptions_Product') && method_exists('WC_Subscriptions_Product', 'is_subscription') && WC_Subscriptions_Product::is_subscription($product)) {
            $duration = [
                'type' => 'subscription',
                'period' => WC_Subscriptions_Product::get_period($product),
                'interval' => WC_Subscriptions_Product::get_interval($product),
                'length' => WC_Subscriptions_Product::get_length($product),
                'description' => sprintf(
                    __('Abonnement: %s alle %d %s', 'widerrufsrecht-button'),
                    $product->get_price_html(),
                    WC_Subscriptions_Product::get_interval($product),
                    WC_Subscriptions_Product::get_period($product)
                )
            ];
            
            // Kündigungsfristen
            $duration['cancellation_period'] = get_option('widerrufsrecht_subscription_cancellation', 
                                                        __('Monatlich kündbar', 'widerrufsrecht-button'));
        }
        
        return $duration;
    }

    /**
     * Get digital content functionality (Art. 6(1)(r))
     */
    private static function getDigitalContentFunctionality($product)
    {
        if (!$product->is_virtual() && !$product->is_downloadable()) {
            return null;
        }
        
        $functionality = [
            'type' => 'digital_content',
            'download_limit' => $product->get_download_limit(),
            'download_expiry' => $product->get_download_expiry(),
            'file_formats' => []
        ];
        
        // Download-Dateien analysieren
        $downloads = $product->get_downloads();
        foreach ($downloads as $download) {
            $file_info = pathinfo($download->get_file());
            $functionality['file_formats'][] = $file_info['extension'] ?? '';
        }
        
        $functionality['file_formats'] = array_unique(array_filter($functionality['file_formats']));
        
        // Software-spezifische Informationen
        if (has_term('software', 'product_cat', $product->get_id())) {
            $functionality['software_requirements'] = get_post_meta($product->get_id(), '_software_requirements', true);
            $functionality['system_requirements'] = get_post_meta($product->get_id(), '_system_requirements', true);
        }
        
        return $functionality;
    }

    /**
     * Get digital content compatibility (Art. 6(1)(s))
     */
    private static function getDigitalContentCompatibility($product)
    {
        if (!$product->is_virtual() && !$product->is_downloadable()) {
            return null;
        }
        
        return [
            'operating_systems' => get_post_meta($product->get_id(), '_compatible_os', true) ?: 
                                 ['Windows', 'macOS', 'Linux'],
            'browsers' => get_post_meta($product->get_id(), '_compatible_browsers', true) ?: 
                        ['Chrome', 'Firefox', 'Safari', 'Edge'],
            'devices' => get_post_meta($product->get_id(), '_compatible_devices', true) ?: 
                       ['Desktop', 'Tablet', 'Smartphone'],
            'technical_requirements' => get_post_meta($product->get_id(), '_technical_requirements', true),
            'drm_restrictions' => get_post_meta($product->get_id(), '_drm_restrictions', true)
        ];
    }

    /**
     * Get complaint handling information
     */
    private static function getComplaintHandling()
    {
        return [
            'contact_email' => get_option('widerrufsrecht_complaints_email', get_option('admin_email')),
            'contact_phone' => get_option('widerrufsrecht_complaints_phone', get_option('woocommerce_store_phone')),
            'response_time' => get_option('widerrufsrecht_response_time', __('48 Stunden', 'widerrufsrecht-button')),
            'escalation_procedure' => get_option('widerrufsrecht_escalation_procedure', ''),
            'ombudsman' => get_option('widerrufsrecht_ombudsman_info', ''),
            'online_dispute_resolution' => 'https://ec.europa.eu/consumers/odr/'
        ];
    }

    /**
     * Get after-sales service information
     */
    private static function getAfterSalesService()
    {
        return [
            'warranty_period' => get_option('widerrufsrecht_warranty_period', __('2 Jahre gesetzliche Gewährleistung', 'widerrufsrecht-button')),
            'support_contact' => get_option('widerrufsrecht_support_email', get_option('admin_email')),
            'support_hours' => get_option('widerrufsrecht_support_hours', __('Mo-Fr 9-17 Uhr', 'widerrufsrecht-button')),
            'service_languages' => get_option('widerrufsrecht_service_languages', ['Deutsch']),
            'maintenance_updates' => get_option('widerrufsrecht_maintenance_info', '')
        ];
    }

    /**
     * Get shipping restrictions for product
     */
    private static function getShippingRestrictions($product)
    {
        $restrictions = [];
        
        // Produktspezifische Versandbeschränkungen
        $shipping_class = $product->get_shipping_class();
        if ($shipping_class) {
            $restrictions['shipping_class'] = $shipping_class;
        }
        
        // Gefahrgut oder Sonderversand
        if (get_post_meta($product->get_id(), '_dangerous_goods', true)) {
            $restrictions['dangerous_goods'] = true;
            $restrictions['special_shipping'] = __('Gefahrgutversand erforderlich', 'widerrufsrecht-button');
        }
        
        // Größen-/Gewichtsbeschränkungen
        if ($product->has_dimensions()) {
            $restrictions['size_restrictions'] = [
                'max_length' => get_option('woocommerce_max_shipping_length'),
                'max_width' => get_option('woocommerce_max_shipping_width'),
                'max_height' => get_option('woocommerce_max_shipping_height'),
                'max_weight' => get_option('woocommerce_max_shipping_weight')
            ];
        }
        
        return $restrictions;
    }

    /**
     * Display pre-contractual information on product page
     */
    public static function displayOnProductPage($product)
    {
        $info = self::getPreContractualInformation($product);
        
        echo '<div class="pre-contractual-information">';
        echo '<h3>' . __('Vor-Vertrags-Informationen', 'widerrufsrecht-button') . '</h3>';
        
        // Wesentliche Eigenschaften
        if (!empty($info['main_characteristics']['description'])) {
            echo '<div class="main-characteristics">';
            echo '<h4>' . __('Wesentliche Eigenschaften', 'widerrufsrecht-button') . '</h4>';
            echo '<p>' . wp_kses_post($info['main_characteristics']['description']) . '</p>';
            echo '</div>';
        }
        
        // Preisinformationen
        echo '<div class="price-information">';
        echo '<h4>' . __('Preisinformationen', 'widerrufsrecht-button') . '</h4>';
        echo '<p>' . sprintf(__('Preis: %s', 'widerrufsrecht-button'), $info['total_price']['price_html']) . '</p>';
        if ($info['total_price']['tax_included']) {
            echo '<p class="tax-info">' . __('Alle Preise inkl. MwSt.', 'widerrufsrecht-button') . '</p>';
        }
        echo '</div>';
        
        // Lieferinformationen
        if (!empty($info['delivery_arrangements'])) {
            echo '<div class="delivery-information">';
            echo '<h4>' . __('Lieferung', 'widerrufsrecht-button') . '</h4>';
            echo '<p>' . sprintf(__('Lieferzeit: %s', 'widerrufsrecht-button'), $info['delivery_arrangements']['processing_time']) . '</p>';
            echo '</div>';
        }
        
        // Widerrufsrecht
        echo '<div class="withdrawal-information">';
        echo '<h4>' . __('Widerrufsrecht', 'widerrufsrecht-button') . '</h4>';
        if ($info['withdrawal_right']['has_right']) {
            echo '<p>' . sprintf(
                __('Sie haben ein %s Widerrufsrecht. <a href="%s">Weitere Informationen</a>', 'widerrufsrecht-button'),
                $info['withdrawal_right']['period'],
                $info['withdrawal_right']['instruction_url']
            ) . '</p>';
        } else {
            echo '<p class="no-withdrawal">' . __('Vom Widerrufsrecht ausgeschlossen', 'widerrufsrecht-button') . '</p>';
            if (!empty($info['withdrawal_right']['exclusion_reason'])) {
                echo '<p class="exclusion-reason">' . implode(', ', $info['withdrawal_right']['exclusion_reason']) . '</p>';
            }
        }
        echo '</div>';
        
        echo '</div>';
    }

    /**
     * Get structured data for pre-contractual information
     */
    public static function getStructuredData($product)
    {
        $info = self::getPreContractualInformation($product);
        
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $info['main_characteristics']['name'],
            'description' => $info['main_characteristics']['description'],
            'offers' => [
                '@type' => 'Offer',
                'price' => $info['total_price']['base_price'],
                'priceCurrency' => $info['total_price']['currency'],
                'availability' => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $info['trader_identity']['shop_name'],
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $info['trader_identity']['address']['address_1'],
                        'addressLocality' => $info['trader_identity']['address']['city'],
                        'postalCode' => $info['trader_identity']['address']['postcode'],
                        'addressCountry' => $info['trader_identity']['address']['country']
                    ]
                ]
            ]
        ];
    }
}