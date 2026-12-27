/**
 * Fulfillment Toggle JavaScript
 *
 * Handles pickup/delivery toggle on cart and checkout.
 */
(function($) {
    'use strict';

    var UDRS_Fulfillment = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $(document.body).on('change', 'input[name="udrs_fulfillment_method"]', this.onMethodChange.bind(this));

            // Update active class on load
            $(document).ready(function() {
                UDRS_Fulfillment.updateActiveClass();
            });

            // Re-init after checkout update
            $(document.body).on('updated_checkout', function() {
                UDRS_Fulfillment.updateActiveClass();
            });
        },

        onMethodChange: function(e) {
            var method = $(e.target).val();

            this.updateActiveClass();
            this.setMethod(method);
        },

        updateActiveClass: function() {
            $('.udrs-fulfillment-option').each(function() {
                var $option = $(this);
                var $input = $option.find('input[type="radio"]');

                if ($input.is(':checked')) {
                    $option.addClass('active');
                } else {
                    $option.removeClass('active');
                }
            });

            // Toggle body class for hiding/showing delivery date
            var selectedMethod = $('input[name="udrs_fulfillment_method"]:checked').val();
            if (selectedMethod === 'pickup') {
                $('body').addClass('udrs-pickup-selected');
            } else {
                $('body').removeClass('udrs-pickup-selected');
            }
        },

        setMethod: function(method) {
            var self = this;

            $.ajax({
                url: udrs_fulfillment.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_set_fulfillment_method',
                    nonce: udrs_fulfillment.nonce,
                    method: method
                },
                beforeSend: function() {
                    self.showLoading();
                },
                success: function(response) {
                    if (response.success) {
                        // Trigger checkout update
                        $(document.body).trigger('update_checkout');

                        // Also update cart if on cart page
                        if ($('.woocommerce-cart-form').length) {
                            $('[name="update_cart"]').prop('disabled', false).trigger('click');
                        }
                    }
                },
                error: function() {
                    console.error('UDRS: Failed to set fulfillment method');
                },
                complete: function() {
                    self.hideLoading();
                }
            });
        },

        showLoading: function() {
            $('.udrs-fulfillment-options').css('opacity', '0.5');
        },

        hideLoading: function() {
            $('.udrs-fulfillment-options').css('opacity', '1');
        }
    };

    $(document).ready(function() {
        UDRS_Fulfillment.init();
    });

})(jQuery);
