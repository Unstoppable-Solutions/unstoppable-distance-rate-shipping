<?php
/**
 * Shipping Method Class
 *
 * WooCommerce shipping method implementation for distance-based rates.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Shipping Method Class.
 */
class UDRS_Shipping_Method extends WC_Shipping_Method {

    /**
     * Distance service instance.
     *
     * @var UDRS_Distance_Service
     */
    private $distance_service;

    /**
     * Origin coordinates cache.
     *
     * @var array|null
     */
    private $origin_coords = null;

    /**
     * Constructor.
     *
     * @param int $instance_id Shipping method instance ID.
     */
    public function __construct( $instance_id = 0 ) {
        $this->id                 = 'udrs_distance_rate';
        $this->instance_id        = absint( $instance_id );
        $this->method_title       = __( 'Unstoppable Distance Rate', 'unstoppable-distance-rate-shipping' );
        $this->method_description = __( 'Calculate shipping cost based on distance from your store to the customer.', 'unstoppable-distance-rate-shipping' );
        $this->supports           = array(
            'shipping-zones',
            'instance-settings',
            'instance-settings-modal',
        );

        $this->init();

        add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    /**
     * Initialize settings.
     */
    public function init() {
        $this->init_form_fields();
        $this->init_settings();

        $this->title              = $this->get_option( 'title' );
        $this->tax_status         = $this->get_option( 'tax_status' );
        $this->enabled            = $this->get_option( 'enabled' );
    }

    /**
     * Define settings fields.
     */
    public function init_form_fields() {
        $this->instance_form_fields = array(
            'title' => array(
                'title'       => __( 'Method Title', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'description' => __( 'Title shown to customers at checkout.', 'unstoppable-distance-rate-shipping' ),
                'default'     => __( 'Distance Rate Shipping', 'unstoppable-distance-rate-shipping' ),
                'desc_tip'    => true,
            ),
            'tax_status' => array(
                'title'   => __( 'Tax Status', 'unstoppable-distance-rate-shipping' ),
                'type'    => 'select',
                'default' => 'taxable',
                'options' => array(
                    'taxable' => __( 'Taxable', 'unstoppable-distance-rate-shipping' ),
                    'none'    => __( 'Not Taxable', 'unstoppable-distance-rate-shipping' ),
                ),
            ),

            // Origin Settings.
            'origin_section' => array(
                'title'       => __( 'Origin Address', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'title',
                'description' => __( 'The address you ship from. Distance will be calculated from here.', 'unstoppable-distance-rate-shipping' ),
            ),
            'origin_address_1' => array(
                'title'       => __( 'Street Address', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'description' => __( 'Street address of your shipping location.', 'unstoppable-distance-rate-shipping' ),
                'default'     => '',
                'desc_tip'    => true,
            ),
            'origin_city' => array(
                'title'       => __( 'City', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'default'     => '',
            ),
            'origin_state' => array(
                'title'       => __( 'State / Province', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'default'     => '',
            ),
            'origin_postcode' => array(
                'title'       => __( 'Postal Code', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'default'     => '',
            ),
            'origin_country' => array(
                'title'       => __( 'Country', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'select',
                'default'     => WC()->countries->get_base_country(),
                'options'     => WC()->countries->get_countries(),
            ),

            // Provider Settings.
            'provider_section' => array(
                'title'       => __( 'Distance Provider', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'title',
                'description' => __( 'Choose how to calculate distances.', 'unstoppable-distance-rate-shipping' ),
            ),
            'provider' => array(
                'title'       => __( 'Provider', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'select',
                'default'     => 'osrm',
                'options'     => array(
                    'osrm'   => __( 'OSRM (Free - No API Key)', 'unstoppable-distance-rate-shipping' ),
                    'google' => __( 'Google Maps (Requires API Key)', 'unstoppable-distance-rate-shipping' ),
                ),
                'description' => __( 'OSRM is recommended for most users - it\'s free and requires no setup.', 'unstoppable-distance-rate-shipping' ),
            ),
            'google_api_key' => array(
                'title'       => __( 'Google API Key', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'text',
                'description' => __( 'Required only if using Google Maps provider.', 'unstoppable-distance-rate-shipping' ),
                'default'     => '',
                'desc_tip'    => true,
            ),
            'unit' => array(
                'title'   => __( 'Distance Unit', 'unstoppable-distance-rate-shipping' ),
                'type'    => 'select',
                'default' => 'miles',
                'options' => array(
                    'miles' => __( 'Miles', 'unstoppable-distance-rate-shipping' ),
                    'km'    => __( 'Kilometers', 'unstoppable-distance-rate-shipping' ),
                ),
            ),
            'haversine_fallback' => array(
                'title'       => __( 'Haversine Fallback', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'checkbox',
                'label'       => __( 'Use straight-line distance if routing fails', 'unstoppable-distance-rate-shipping' ),
                'default'     => 'yes',
                'description' => __( 'If the routing API fails, calculate straight-line distance as a fallback.', 'unstoppable-distance-rate-shipping' ),
            ),

            // Pricing Settings.
            'pricing_section' => array(
                'title'       => __( 'Pricing', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'title',
                'description' => __( 'Configure how shipping costs are calculated.', 'unstoppable-distance-rate-shipping' ),
            ),
            'pricing_mode' => array(
                'title'   => __( 'Pricing Mode', 'unstoppable-distance-rate-shipping' ),
                'type'    => 'select',
                'default' => 'per_unit',
                'options' => array(
                    'flat'     => __( 'Flat Rate', 'unstoppable-distance-rate-shipping' ),
                    'per_unit' => __( 'Base + Per Mile/Km', 'unstoppable-distance-rate-shipping' ),
                    'tiered'   => __( 'Tiered Distance Table', 'unstoppable-distance-rate-shipping' ),
                ),
            ),
            'flat_rate' => array(
                'title'       => __( 'Flat Rate', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '10',
                'description' => __( 'Fixed shipping cost regardless of distance.', 'unstoppable-distance-rate-shipping' ),
            ),
            'base_cost' => array(
                'title'       => __( 'Base Cost', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '5',
                'description' => __( 'Starting cost before distance is added. Example: $5.00', 'unstoppable-distance-rate-shipping' ),
            ),
            'per_unit_cost' => array(
                'title'       => __( 'Cost Per Mile/Km', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '1',
                'description' => __( 'Cost per distance unit. Example: $1.00 per mile', 'unstoppable-distance-rate-shipping' ),
            ),
            'tiered_rates' => array(
                'title'       => __( 'Tiered Rates', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'textarea',
                'default'     => "0-5:6\n5-10:9\n10-25:14",
                'description' => __( 'One tier per line. Format: min-max:cost. Example: 0-5:6 means 0-5 miles costs $6', 'unstoppable-distance-rate-shipping' ),
                'css'         => 'height: 100px;',
            ),

            // Constraints.
            'constraints_section' => array(
                'title'       => __( 'Rules & Constraints', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'title',
                'description' => __( 'Set limits and special conditions.', 'unstoppable-distance-rate-shipping' ),
            ),
            'min_distance' => array(
                'title'       => __( 'Minimum Distance', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'number',
                'default'     => '',
                'description' => __( 'Minimum distance required. Leave empty for no minimum.', 'unstoppable-distance-rate-shipping' ),
                'custom_attributes' => array(
                    'step' => '0.1',
                    'min'  => '0',
                ),
            ),
            'max_distance' => array(
                'title'       => __( 'Maximum Distance', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'number',
                'default'     => '',
                'description' => __( 'Maximum delivery distance. Leave empty for no limit.', 'unstoppable-distance-rate-shipping' ),
                'custom_attributes' => array(
                    'step' => '0.1',
                    'min'  => '0',
                ),
            ),
            'over_max_behavior' => array(
                'title'   => __( 'If Over Max Distance', 'unstoppable-distance-rate-shipping' ),
                'type'    => 'select',
                'default' => 'hide',
                'options' => array(
                    'hide'     => __( 'Hide this shipping method', 'unstoppable-distance-rate-shipping' ),
                    'fallback' => __( 'Show fallback cost', 'unstoppable-distance-rate-shipping' ),
                ),
            ),
            'fallback_cost' => array(
                'title'       => __( 'Fallback Cost', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '25',
                'description' => __( 'Cost to show when over max distance (if fallback is enabled).', 'unstoppable-distance-rate-shipping' ),
            ),
            'max_cost' => array(
                'title'       => __( 'Maximum Cost Cap', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '',
                'description' => __( 'Cap the maximum shipping cost. Leave empty for no cap.', 'unstoppable-distance-rate-shipping' ),
            ),
            'free_shipping_threshold' => array(
                'title'       => __( 'Free Shipping Threshold', 'unstoppable-distance-rate-shipping' ),
                'type'        => 'price',
                'default'     => '',
                'description' => __( 'Cart subtotal for free shipping. Leave empty to disable.', 'unstoppable-distance-rate-shipping' ),
            ),
        );
    }

    /**
     * Check if this method is available.
     *
     * @param array $package Shipping package.
     * @return bool True if available.
     */
    public function is_available( $package ) {
        $is_available = $this->is_enabled();

        if ( $is_available ) {
            // Check if we have enough destination info.
            $validation = UDRS_Distance_Service::validate_address( $package['destination'] );
            if ( is_wp_error( $validation ) ) {
                $is_available = false;
            }
        }

        return apply_filters( 'woocommerce_shipping_' . $this->id . '_is_available', $is_available, $package, $this );
    }

    /**
     * Calculate shipping rate.
     *
     * @param array $package Shipping package.
     */
    public function calculate_shipping( $package = array() ) {
        // Build destination address.
        $destination_address = UDRS_Distance_Service::build_address( $package['destination'] );

        if ( empty( $destination_address ) ) {
            UDRS_Logger::log( 'Insufficient destination address', 'warning' );
            return;
        }

        // Build origin address.
        $origin_address = $this->get_origin_address();

        if ( empty( $origin_address ) ) {
            UDRS_Logger::log( 'Origin address not configured', 'error' );
            return;
        }

        // Initialize distance service.
        $service = new UDRS_Distance_Service( array(
            'provider'           => $this->get_option( 'provider', 'osrm' ),
            'google_api_key'     => $this->get_option( 'google_api_key', '' ),
            'haversine_fallback' => 'yes' === $this->get_option( 'haversine_fallback', 'yes' ),
            'unit'               => $this->get_option( 'unit', 'miles' ),
        ) );

        // Calculate distance.
        $result = $service->calculate( $origin_address, $destination_address );

        if ( is_wp_error( $result ) ) {
            UDRS_Logger::log( 'Distance calculation failed: ' . $result->get_error_message(), 'error' );
            return;
        }

        $distance = $result['distance'];
        $unit = $result['unit'];

        // Check distance constraints.
        $min_distance = floatval( $this->get_option( 'min_distance', 0 ) );
        $max_distance = floatval( $this->get_option( 'max_distance', 0 ) );

        if ( $min_distance > 0 && $distance < $min_distance ) {
            UDRS_Logger::log( sprintf( 'Distance %.2f is below minimum %.2f', $distance, $min_distance ), 'info' );
            return;
        }

        if ( $max_distance > 0 && $distance > $max_distance ) {
            $behavior = $this->get_option( 'over_max_behavior', 'hide' );

            if ( 'hide' === $behavior ) {
                UDRS_Logger::log( sprintf( 'Distance %.2f exceeds maximum %.2f - hiding method', $distance, $max_distance ), 'info' );
                return;
            }

            // Use fallback cost.
            $cost = floatval( $this->get_option( 'fallback_cost', 25 ) );
            UDRS_Logger::log( sprintf( 'Distance %.2f exceeds maximum %.2f - using fallback cost %.2f', $distance, $max_distance, $cost ), 'info' );
        } else {
            // Calculate cost based on pricing mode.
            $cost = $this->calculate_cost( $distance, $package );
        }

        if ( false === $cost ) {
            return;
        }

        // Check free shipping threshold.
        $free_threshold = floatval( $this->get_option( 'free_shipping_threshold', 0 ) );
        if ( $free_threshold > 0 ) {
            $cart_subtotal = $package['cart_subtotal'] ?? WC()->cart->get_subtotal();
            if ( $cart_subtotal >= $free_threshold ) {
                $cost = 0;
                UDRS_Logger::log( sprintf( 'Free shipping applied - cart %.2f >= threshold %.2f', $cart_subtotal, $free_threshold ), 'info' );
            }
        }

        // Apply maximum cost cap.
        $max_cost = floatval( $this->get_option( 'max_cost', 0 ) );
        if ( $max_cost > 0 && $cost > $max_cost ) {
            UDRS_Logger::log( sprintf( 'Cost capped from %.2f to %.2f', $cost, $max_cost ), 'info' );
            $cost = $max_cost;
        }

        // Build rate label.
        $label = $this->title;
        $label .= sprintf( ' (%.1f %s)', $distance, $unit );

        // Add rate.
        $this->add_rate( array(
            'id'        => $this->get_rate_id(),
            'label'     => $label,
            'cost'      => $cost,
            'package'   => $package,
            'meta_data' => array(
                'distance'      => $distance,
                'unit'          => $unit,
                'provider'      => $result['provider'],
            ),
        ) );

        UDRS_Logger::log_calculation( $distance, $unit, $cost, array(
            'pricing_mode' => $this->get_option( 'pricing_mode' ),
            'provider'     => $result['provider'],
        ) );
    }

    /**
     * Calculate cost based on pricing mode.
     *
     * @param float $distance Distance value.
     * @param array $package  Shipping package.
     * @return float|false Cost or false if not available.
     */
    private function calculate_cost( $distance, $package ) {
        $pricing_mode = $this->get_option( 'pricing_mode', 'per_unit' );

        switch ( $pricing_mode ) {
            case 'flat':
                return floatval( $this->get_option( 'flat_rate', 10 ) );

            case 'per_unit':
                $base = floatval( $this->get_option( 'base_cost', 5 ) );
                $per_unit = floatval( $this->get_option( 'per_unit_cost', 1 ) );
                return $base + ( $distance * $per_unit );

            case 'tiered':
                return $this->calculate_tiered_cost( $distance );

            default:
                return floatval( $this->get_option( 'flat_rate', 10 ) );
        }
    }

    /**
     * Calculate cost using tiered rates.
     *
     * @param float $distance Distance value.
     * @return float|false Cost or false if no matching tier.
     */
    private function calculate_tiered_cost( $distance ) {
        $tiered_rates = $this->get_option( 'tiered_rates', '' );
        $tiers = $this->parse_tiered_rates( $tiered_rates );

        if ( empty( $tiers ) ) {
            UDRS_Logger::log( 'No valid tiered rates configured', 'warning' );
            return floatval( $this->get_option( 'flat_rate', 10 ) );
        }

        foreach ( $tiers as $tier ) {
            if ( $distance >= $tier['min'] && ( 0 === $tier['max'] || $distance <= $tier['max'] ) ) {
                UDRS_Logger::log( sprintf(
                    'Matched tier: %.1f-%.1f = $%.2f',
                    $tier['min'],
                    $tier['max'],
                    $tier['cost']
                ), 'debug' );
                return $tier['cost'];
            }
        }

        // No matching tier.
        UDRS_Logger::log( sprintf( 'No matching tier for distance %.2f', $distance ), 'warning' );
        return false;
    }

    /**
     * Parse tiered rates string into array.
     *
     * @param string $rates_string Tiered rates string.
     * @return array Parsed tiers.
     */
    private function parse_tiered_rates( $rates_string ) {
        $tiers = array();
        $lines = explode( "\n", $rates_string );

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }

            // Format: min-max:cost or min+:cost for unlimited max.
            if ( preg_match( '/^([\d.]+)-([\d.]*):?([\d.]+)?$/', $line, $matches ) ) {
                $tiers[] = array(
                    'min'  => floatval( $matches[1] ),
                    'max'  => ! empty( $matches[2] ) ? floatval( $matches[2] ) : 0,
                    'cost' => isset( $matches[3] ) ? floatval( $matches[3] ) : 0,
                );
            } elseif ( preg_match( '/^([\d.]+)\+:?([\d.]+)?$/', $line, $matches ) ) {
                // Format: min+:cost for unlimited.
                $tiers[] = array(
                    'min'  => floatval( $matches[1] ),
                    'max'  => 0,
                    'cost' => isset( $matches[2] ) ? floatval( $matches[2] ) : 0,
                );
            }
        }

        // Sort by min distance.
        usort( $tiers, function( $a, $b ) {
            return $a['min'] <=> $b['min'];
        } );

        return $tiers;
    }

    /**
     * Get origin address string.
     *
     * @return string Origin address.
     */
    private function get_origin_address() {
        return UDRS_Distance_Service::build_address( array(
            'address_1' => $this->get_option( 'origin_address_1', '' ),
            'city'      => $this->get_option( 'origin_city', '' ),
            'state'     => $this->get_option( 'origin_state', '' ),
            'postcode'  => $this->get_option( 'origin_postcode', '' ),
            'country'   => $this->get_option( 'origin_country', '' ),
        ) );
    }

    /**
     * Get all settings for testing/debugging.
     *
     * @return array Settings array.
     */
    public function get_all_settings() {
        return array(
            'title'                   => $this->get_option( 'title' ),
            'origin_address_1'        => $this->get_option( 'origin_address_1' ),
            'origin_city'             => $this->get_option( 'origin_city' ),
            'origin_state'            => $this->get_option( 'origin_state' ),
            'origin_postcode'         => $this->get_option( 'origin_postcode' ),
            'origin_country'          => $this->get_option( 'origin_country' ),
            'provider'                => $this->get_option( 'provider' ),
            'unit'                    => $this->get_option( 'unit' ),
            'pricing_mode'            => $this->get_option( 'pricing_mode' ),
            'flat_rate'               => $this->get_option( 'flat_rate' ),
            'base_cost'               => $this->get_option( 'base_cost' ),
            'per_unit_cost'           => $this->get_option( 'per_unit_cost' ),
            'tiered_rates'            => $this->get_option( 'tiered_rates' ),
            'min_distance'            => $this->get_option( 'min_distance' ),
            'max_distance'            => $this->get_option( 'max_distance' ),
            'over_max_behavior'       => $this->get_option( 'over_max_behavior' ),
            'fallback_cost'           => $this->get_option( 'fallback_cost' ),
            'max_cost'                => $this->get_option( 'max_cost' ),
            'free_shipping_threshold' => $this->get_option( 'free_shipping_threshold' ),
        );
    }
}
