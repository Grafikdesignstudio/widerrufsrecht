/**
 * Premium Product Types Admin JavaScript
 */
(function($) {
    'use strict';

    // Premium Product Types Management
    window.WiderrufsrechtPremiumTypes = {
        
        init: function() {
            this.bindEvents();
            this.updateProductTypeDisplay();
            this.initializeTypeSelector();
            this.loadExemptionStats();
        },

        bindEvents: function() {
            // Product type selection change
            $(document).on('change', '#product-type', this.handleProductTypeChange.bind(this));
            
            // Tab visibility management
            $(document).on('click', '.wc-tabs a', this.handleTabClick.bind(this));
            
            // Premium type info toggle
            $(document).on('click', '.premium-type-info-toggle', this.toggleTypeInfo.bind(this));
            
            // Save exempt reason
            $(document).on('blur', '#_withdrawal_exempt_reason', this.saveExemptReason.bind(this));
        },

        handleProductTypeChange: function(e) {
            const selectedType = $(e.target).val();
            const isPremiumExempt = this.isPremiumExemptType(selectedType);
            
            // Show/hide withdrawal exempt tab
            this.toggleWithdrawalExemptTab(isPremiumExempt);
            
            // Update product type display
            this.updateProductTypeDisplay();
            
            // Ensure pricing fields remain visible for premium types
            if (isPremiumExempt) {
                this.ensurePricingFieldsVisible();
            }
            
            // Note: Confirmation dialog removed per user request
            
            // Add visual feedback
            $('#product-type').addClass('product-type-selected');
            setTimeout(function() {
                $('#product-type').removeClass('product-type-selected');
            }, 300);
        },

        handleTabClick: function(e) {
            const target = $(e.target).attr('href');
            
            if (target === '#withdrawal_exempt_data') {
                // Load exemption data when tab is opened
                this.loadExemptionData();
            }
        },

        toggleWithdrawalExemptTab: function(show) {
            const tab = $('.withdrawal_exempt_options');
            const panel = $('#withdrawal_exempt_data');
            
            if (show) {
                tab.show().addClass('show_if_widerruf_exempt');
                panel.show();
                
                // Auto-activate tab for premium exempt types
                if (!tab.hasClass('active')) {
                    tab.find('a').trigger('click');
                }
            } else {
                tab.hide().removeClass('active');
                panel.hide();
            }
        },

        updateProductTypeDisplay: function() {
            const selectedType = $('#product-type').val();
            const typeData = this.getTypeData(selectedType);
            
            if (typeData) {
                // Update product type selector with color
                this.styleProductTypeSelector(selectedType, typeData);
                
                // Update exemption panel
                this.updateExemptionPanel(selectedType, typeData);
            }
        },

        styleProductTypeSelector: function(type, typeData) {
            const selector = $('#product-type');
            const option = selector.find(`option[value="${type}"]`);
            
            // Remove previous styling classes
            selector.removeClass(function(index, className) {
                return (className.match(/(^|\s)product-type-\S+/g) || []).join(' ');
            });
            
            // Add new styling class
            if (this.isPremiumExemptType(type)) {
                selector.addClass(`product-type-${type.replace('widerruf_', '')}`);
                
                // Add premium indicator if not exists
                if (!selector.next('.premium-type-indicator').length) {
                    selector.after(`
                        <span class="premium-type-indicator">
                            Widerrufsausnahme
                        </span>
                    `);
                }
            } else {
                // Remove premium indicator
                selector.next('.premium-type-indicator').remove();
            }
        },

        updateExemptionPanel: function(type, typeData) {
            const panel = $('#withdrawal_exempt_data');
            const infoContainer = panel.find('.widerruf-exempt-info');
            
            if (this.isPremiumExemptType(type) && typeData) {
                // Update info display
                const html = this.generateExemptInfoHTML(typeData);
                infoContainer.html(html);
                
                // Show additional fields
                panel.find('.options_group').show();
            }
        },

        generateExemptInfoHTML: function(typeData) {
            return `
                <h3>${typeData.label}</h3>
                
                <div class="exempt-legal-basis">
                    <strong>Rechtliche Grundlage:</strong> ${typeData.eu_article}
                </div>
                
                <div class="exempt-description">
                    ${typeData.description}
                </div>
                
                <div class="exempt-examples">
                    <strong>Typische Beispiele:</strong>
                    <ul>
                        ${typeData.examples.map(example => `<li>${example}</li>`).join('')}
                    </ul>
                </div>
                
                <div class="exempt-notice">
                    <p><strong>⚠️ Wichtiger Hinweis:</strong> Produkte dieses Typs sind automatisch vom 
                    Widerrufsrecht ausgenommen. Kunden werden entsprechend informiert und sehen keinen 
                    Widerruf-Button.</p>
                </div>
            `;
        },

        // showExemptTypeConfirmation function removed per user request

        ensurePricingFieldsVisible: function() {
            // Force pricing fields to be visible for premium exempt types
            // WooCommerce hides these for certain product types, but we want them visible
            
            // Show general pricing options
            $('.options_group.pricing').show();
            $('._regular_price_field').show();
            $('._sale_price_field').show();
            $('._price_field').show();
            
            // Show pricing tab
            $('.general_tab').show();
            
            // Ensure general tab is active if no other tab is selected
            if (!$('.wc-tabs .active').length) {
                $('.general_tab a').trigger('click');
            }
            
            // Force display of all general product data fields
            $('#general_product_data .options_group').show();
            
            // Show inventory fields as well (often hidden with custom types)
            $('.inventory_options').show();
            $('._manage_stock_field').show();
            $('._stock_field').show();
            $('._stock_status_field').show();
            
            // Console log for debugging
            console.log('Pricing fields ensured visible for premium product type');
        },

        initializeTypeSelector: function() {
            // Mark initial load to prevent confirmation dialog
            $('#product-type').addClass('initial-load');
            
            // Trigger initial display update
            this.updateProductTypeDisplay();
            
            // Check if current product is premium type and ensure pricing fields are visible
            const currentType = $('#product-type').val();
            if (this.isPremiumExemptType(currentType)) {
                this.ensurePricingFieldsVisible();
            }
            
            // Remove initial load flag after short delay
            setTimeout(function() {
                $('#product-type').removeClass('initial-load');
            }, 500);
        },

        loadExemptionData: function() {
            const productId = $('#post_ID').val();
            
            if (!productId) return;
            
            // Show loading state
            $('#withdrawal_exempt_data').addClass('loading-premium-types');
            
            $.ajax({
                url: widerrufsrechtPremiumTypes.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'widerrufsrecht_get_exemption_data',
                    product_id: productId,
                    nonce: widerrufsrechtPremiumTypes.nonce
                },
                success: function(response) {
                    if (response.success) {
                        this.displayExemptionData(response.data);
                    }
                }.bind(this),
                complete: function() {
                    $('#withdrawal_exempt_data').removeClass('loading-premium-types');
                }
            });
        },

        displayExemptionData: function(data) {
            // Update exemption history, statistics, etc.
            const panel = $('#withdrawal_exempt_data');
            
            if (data.history && data.history.length > 0) {
                const historyHTML = `
                    <div class="exemption-history">
                        <h4>📋 Änderungsverlauf</h4>
                        <ul>
                            ${data.history.map(entry => `
                                <li>
                                    <strong>${entry.date}:</strong> 
                                    ${entry.type} - ${entry.reason || 'Keine Begründung'}
                                    <em>von ${entry.user}</em>
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                `;
                
                panel.find('.options_group').append(historyHTML);
            }
        },

        saveExemptReason: function(e) {
            const reason = $(e.target).val();
            const productId = $('#post_ID').val();
            
            if (!reason || !productId) return;
            
            // Auto-save exempt reason
            $.ajax({
                url: widerrufsrechtPremiumTypes.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'widerrufsrecht_save_exempt_reason',
                    product_id: productId,
                    reason: reason,
                    nonce: widerrufsrechtPremiumTypes.nonce
                },
                success: function(response) {
                    if (response.success) {
                        this.showSaveConfirmation();
                    }
                }.bind(this)
            });
        },

        showSaveConfirmation: function() {
            const indicator = $('<span class="save-indicator">✓ Gespeichert</span>');
            $('#_withdrawal_exempt_reason').after(indicator);
            
            setTimeout(function() {
                indicator.fadeOut(function() {
                    $(this).remove();
                });
            }, 2000);
        },

        loadExemptionStats: function() {
            // Load statistics for admin dashboard
            $.ajax({
                url: widerrufsrechtPremiumTypes.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'widerrufsrecht_get_exemption_stats',
                    nonce: widerrufsrechtPremiumTypes.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        this.displayExemptionStats(response.data);
                    }
                }.bind(this)
            });
        },

        displayExemptionStats: function(stats) {
            // Create or update stats dashboard
            let statsContainer = $('.premium-types-stats');
            
            if (!statsContainer.length) {
                statsContainer = $('<div class="premium-types-stats"></div>');
                $('#withdrawal_exempt_data .options_group').prepend(statsContainer);
            }
            
            const statsHTML = Object.keys(stats).map(type => {
                const data = stats[type];
                return `
                    <div class="stat-card" style="border-left: 4px solid ${data.color}">
                        <div class="stat-header">
                            <div class="stat-icon" style="background-color: ${data.color}20">
                                
                            </div>
                            <h4 class="stat-title">${data.label}</h4>
                        </div>
                        <div class="stat-count">${data.count}</div>
                        <div class="stat-description">
                            ${data.count === 1 ? 'Produkt' : 'Produkte'} in dieser Kategorie
                        </div>
                    </div>
                `;
            }).join('');
            
            statsContainer.html(statsHTML);
        },

        toggleTypeInfo: function(e) {
            e.preventDefault();
            const target = $($(e.target).attr('href'));
            target.slideToggle();
        },

        isPremiumExemptType: function(type) {
            return type && type.startsWith('widerruf_') && 
                   widerrufsrechtPremiumTypes.types.hasOwnProperty(type);
        },

        getTypeData: function(type) {
            return widerrufsrechtPremiumTypes.types[type] || null;
        },

        // Utility function for color manipulation
        hexToRgba: function(hex, alpha) {
            const r = parseInt(hex.slice(1, 3), 16);
            const g = parseInt(hex.slice(3, 5), 16);
            const b = parseInt(hex.slice(5, 7), 16);
            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        if (typeof widerrufsrechtPremiumTypes !== 'undefined') {
            window.WiderrufsrechtPremiumTypes.init();
        }
    });

    // Handle WooCommerce product data panel showing/hiding
    $(document).on('woocommerce_variations_loaded woocommerce_variations_added', function() {
        if (window.WiderrufsrechtPremiumTypes) {
            window.WiderrufsrechtPremiumTypes.updateProductTypeDisplay();
        }
    });

})(jQuery);