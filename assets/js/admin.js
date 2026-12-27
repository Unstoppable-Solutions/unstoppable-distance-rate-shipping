/**
 * Unstoppable Distance Rate Shipping - Admin JavaScript
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

(function($) {
    'use strict';

    /**
     * UDRS Admin Handler
     */
    var UDRSAdmin = {

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            // Test Google API
            $('#udrs-test-google-api').on('click', this.testGoogleAPI);

            // Clear cache
            $('#udrs-clear-cache').on('click', this.clearCache);

            // Clear logs
            $('#udrs-clear-logs').on('click', this.clearLogs);

            // Run test calculation
            $('#udrs-run-test').on('click', this.runTestCalculation);

            // Provider change
            $('#test_provider').on('change', this.onProviderChange);
        },

        /**
         * Test Google API key
         */
        testGoogleAPI: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var $result = $('#udrs-api-test-result');
            var apiKey = $('#udrs_google_api_key').val();

            if (!apiKey) {
                $result.removeClass('success').addClass('error').text(udrs_admin.i18n.test_failed + ': No API key');
                return;
            }

            $btn.prop('disabled', true);
            $result.removeClass('success error').text(udrs_admin.i18n.testing);

            $.ajax({
                url: udrs_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_test_provider',
                    nonce: udrs_admin.nonce,
                    provider: 'google',
                    api_key: apiKey
                },
                success: function(response) {
                    $btn.prop('disabled', false);
                    if (response.success) {
                        $result.removeClass('error').addClass('success').text(response.data.message);
                    } else {
                        $result.removeClass('success').addClass('error').text(response.data.message);
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    $result.removeClass('success').addClass('error').text(udrs_admin.i18n.test_failed);
                }
            });
        },

        /**
         * Clear cache
         */
        clearCache: function(e) {
            e.preventDefault();

            if (!confirm(udrs_admin.i18n.clear_cache)) {
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).text(udrs_admin.i18n.testing);

            $.ajax({
                url: udrs_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_clear_cache',
                    nonce: udrs_admin.nonce
                },
                success: function(response) {
                    $btn.prop('disabled', false).text('Clear Cache');
                    if (response.success) {
                        alert(response.data.message);
                        location.reload();
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).text('Clear Cache');
                    alert('An error occurred. Please try again.');
                }
            });
        },

        /**
         * Clear logs
         */
        clearLogs: function(e) {
            e.preventDefault();

            if (!confirm('Are you sure you want to clear all logs?')) {
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: udrs_admin.ajax_url,
                type: 'POST',
                data: {
                    action: 'udrs_clear_logs',
                    nonce: udrs_admin.nonce
                },
                success: function(response) {
                    $btn.prop('disabled', false);
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message);
                    }
                },
                error: function() {
                    $btn.prop('disabled', false);
                    alert('An error occurred. Please try again.');
                }
            });
        },

        /**
         * Run test calculation
         */
        runTestCalculation: function(e) {
            e.preventDefault();

            var $btn = $(this);
            var $results = $('#udrs-test-results');
            var $content = $('#udrs-test-results-content');

            // Gather form data
            var data = {
                action: 'udrs_test_calculation',
                nonce: udrs_admin.nonce,
                origin_address: $('#test_origin_address').val(),
                origin_city: $('#test_origin_city').val(),
                origin_state: $('#test_origin_state').val(),
                origin_postcode: $('#test_origin_postcode').val(),
                origin_country: $('#test_origin_country').val(),
                dest_address: $('#test_dest_address').val(),
                dest_city: $('#test_dest_city').val(),
                dest_state: $('#test_dest_state').val(),
                dest_postcode: $('#test_dest_postcode').val(),
                dest_country: $('#test_dest_country').val(),
                provider: $('#test_provider').val(),
                unit: $('#test_unit').val()
            };

            $btn.prop('disabled', true).find('.dashicons').removeClass('dashicons-controls-play').addClass('dashicons-update udrs-spinning');
            $results.hide();

            $.ajax({
                url: udrs_admin.ajax_url,
                type: 'POST',
                data: data,
                success: function(response) {
                    $btn.prop('disabled', false).find('.dashicons').removeClass('dashicons-update udrs-spinning').addClass('dashicons-controls-play');
                    
                    if (response.success) {
                        UDRSAdmin.displayTestResults(response.data, $content);
                        $results.slideDown();
                    } else {
                        $content.html('<div class="udrs-alert udrs-alert-error">' + response.data.message + '</div>');
                        $results.slideDown();
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).find('.dashicons').removeClass('dashicons-update udrs-spinning').addClass('dashicons-controls-play');
                    $content.html('<div class="udrs-alert udrs-alert-error">Connection error. Please try again.</div>');
                    $results.slideDown();
                }
            });
        },

        /**
         * Display test results
         */
        displayTestResults: function(data, $container) {
            var html = '<div class="udrs-result-grid">';

            // Distance
            html += '<div class="udrs-result-item">';
            html += '<label>Distance</label>';
            html += '<div class="value">' + data.distance.value + ' ' + data.distance.unit + '</div>';
            html += '</div>';

            // Duration
            html += '<div class="udrs-result-item">';
            html += '<label>Travel Time</label>';
            html += '<div class="value">' + data.duration.text + '</div>';
            html += '</div>';

            // Provider
            var providerClass = data.provider === 'haversine' ? 'warning' : 'success';
            html += '<div class="udrs-result-item">';
            html += '<label>Provider</label>';
            html += '<div class="value ' + providerClass + '">' + data.provider.toUpperCase() + '</div>';
            html += '</div>';

            // Both units
            html += '<div class="udrs-result-item">';
            html += '<label>Distance (Both Units)</label>';
            html += '<div class="value" style="font-size: 14px;">' + data.distance.miles + ' mi / ' + data.distance.km + ' km</div>';
            html += '</div>';

            html += '</div>';

            // Warning if using Haversine
            if (data.warning) {
                html += '<div class="udrs-alert udrs-alert-warning" style="margin-top: 15px;">';
                html += '<strong>Note:</strong> ' + data.warning;
                html += '</div>';
            }

            // Addresses
            html += '<div class="udrs-result-addresses">';
            html += '<h5>Resolved Addresses</h5>';
            
            html += '<p><strong>Origin:</strong> ' + data.origin.formatted + '</p>';
            if (data.origin.lat && data.origin.lng) {
                html += '<p style="font-size: 12px; color: #888;">Coordinates: ' + data.origin.lat.toFixed(6) + ', ' + data.origin.lng.toFixed(6) + '</p>';
            }

            html += '<p style="margin-top: 10px;"><strong>Destination:</strong> ' + data.destination.formatted + '</p>';
            if (data.destination.lat && data.destination.lng) {
                html += '<p style="font-size: 12px; color: #888;">Coordinates: ' + data.destination.lat.toFixed(6) + ', ' + data.destination.lng.toFixed(6) + '</p>';
            }

            html += '</div>';

            $container.html(html);
        },

        /**
         * Handle provider change
         */
        onProviderChange: function() {
            var provider = $(this).val();
            // Could show/hide Google API key field based on provider
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        UDRSAdmin.init();
    });

    // Add spinning animation for the update icon
    $('<style>')
        .prop('type', 'text/css')
        .html('.udrs-spinning { animation: udrs-spin 1s linear infinite; } @keyframes udrs-spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }')
        .appendTo('head');

})(jQuery);
