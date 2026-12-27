<?php
/**
 * AJAX Handler Class
 *
 * Handles all AJAX requests for the plugin.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS AJAX Class.
 */
class UDRS_Ajax {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'wp_ajax_udrs_test_calculation', array( $this, 'test_calculation' ) );
        add_action( 'wp_ajax_udrs_test_provider', array( $this, 'test_provider' ) );
        add_action( 'wp_ajax_udrs_clear_cache', array( $this, 'clear_cache' ) );
        add_action( 'wp_ajax_udrs_clear_logs', array( $this, 'clear_logs' ) );
        add_action( 'wp_ajax_udrs_verify_address', array( $this, 'verify_address' ) );
    }

    /**
     * Verify request (nonce and capabilities).
     */
    private function verify_request() {
        if ( ! check_ajax_referer( 'udrs_admin_nonce', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'unstoppable-distance-rate-shipping' ) ) );
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permission denied.', 'unstoppable-distance-rate-shipping' ) ) );
        }
    }

    /**
     * Test distance calculation.
     */
    public function test_calculation() {
        $this->verify_request();

        // Get and sanitize input.
        $origin = array(
            'address_1' => isset( $_POST['origin_address'] ) ? sanitize_text_field( wp_unslash( $_POST['origin_address'] ) ) : '',
            'city'      => isset( $_POST['origin_city'] ) ? sanitize_text_field( wp_unslash( $_POST['origin_city'] ) ) : '',
            'state'     => isset( $_POST['origin_state'] ) ? sanitize_text_field( wp_unslash( $_POST['origin_state'] ) ) : '',
            'postcode'  => isset( $_POST['origin_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['origin_postcode'] ) ) : '',
            'country'   => isset( $_POST['origin_country'] ) ? sanitize_text_field( wp_unslash( $_POST['origin_country'] ) ) : '',
        );

        $destination = array(
            'address_1' => isset( $_POST['dest_address'] ) ? sanitize_text_field( wp_unslash( $_POST['dest_address'] ) ) : '',
            'city'      => isset( $_POST['dest_city'] ) ? sanitize_text_field( wp_unslash( $_POST['dest_city'] ) ) : '',
            'state'     => isset( $_POST['dest_state'] ) ? sanitize_text_field( wp_unslash( $_POST['dest_state'] ) ) : '',
            'postcode'  => isset( $_POST['dest_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['dest_postcode'] ) ) : '',
            'country'   => isset( $_POST['dest_country'] ) ? sanitize_text_field( wp_unslash( $_POST['dest_country'] ) ) : '',
        );

        $provider = isset( $_POST['provider'] ) ? sanitize_key( $_POST['provider'] ) : 'osrm';
        $unit = isset( $_POST['unit'] ) ? sanitize_key( $_POST['unit'] ) : 'miles';

        // Validate origin address.
        $origin_valid = UDRS_Distance_Service::validate_address( $origin );
        if ( is_wp_error( $origin_valid ) ) {
            wp_send_json_error( array(
                'message' => sprintf(
                    /* translators: %s: Error message */
                    __( 'Origin address error: %s', 'unstoppable-distance-rate-shipping' ),
                    $origin_valid->get_error_message()
                ),
            ) );
        }

        // Validate destination address.
        $dest_valid = UDRS_Distance_Service::validate_address( $destination );
        if ( is_wp_error( $dest_valid ) ) {
            wp_send_json_error( array(
                'message' => sprintf(
                    /* translators: %s: Error message */
                    __( 'Destination address error: %s', 'unstoppable-distance-rate-shipping' ),
                    $dest_valid->get_error_message()
                ),
            ) );
        }

        // Build addresses.
        $origin_address = UDRS_Distance_Service::build_address( $origin );
        $dest_address = UDRS_Distance_Service::build_address( $destination );

        // Get Google API key if using Google.
        $google_api_key = '';
        if ( 'google' === $provider ) {
            $google_api_key = get_option( 'udrs_google_api_key', '' );
            if ( empty( $google_api_key ) ) {
                wp_send_json_error( array(
                    'message' => __( 'Google API key is required. Please configure it in Settings.', 'unstoppable-distance-rate-shipping' ),
                ) );
            }
        }

        // Create distance service.
        $service = new UDRS_Distance_Service( array(
            'provider'           => $provider,
            'google_api_key'     => $google_api_key,
            'haversine_fallback' => true,
            'unit'               => $unit,
        ) );

        // Calculate distance.
        $result = $service->calculate( $origin_address, $dest_address );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array(
                'message' => $result->get_error_message(),
            ) );
        }

        // Format response.
        $response = array(
            'success'  => true,
            'distance' => array(
                'value'  => round( $result['distance'], 2 ),
                'unit'   => $result['unit'],
                'km'     => round( $result['distance_km'], 2 ),
                'miles'  => round( $result['distance_miles'], 2 ),
            ),
            'duration' => array(
                'minutes' => round( $result['duration_minutes'], 0 ),
                'text'    => sprintf(
                    /* translators: %d: Number of minutes */
                    _n( '%d minute', '%d minutes', round( $result['duration_minutes'] ), 'unstoppable-distance-rate-shipping' ),
                    round( $result['duration_minutes'] )
                ),
            ),
            'provider' => $result['provider'],
            'origin' => array(
                'address'   => $origin_address,
                'formatted' => isset( $result['origin']['formatted'] ) ? $result['origin']['formatted'] : $origin_address,
                'lat'       => isset( $result['origin']['lat'] ) ? $result['origin']['lat'] : null,
                'lng'       => isset( $result['origin']['lng'] ) ? $result['origin']['lng'] : null,
            ),
            'destination' => array(
                'address'   => $dest_address,
                'formatted' => isset( $result['destination']['formatted'] ) ? $result['destination']['formatted'] : $dest_address,
                'lat'       => isset( $result['destination']['lat'] ) ? $result['destination']['lat'] : null,
                'lng'       => isset( $result['destination']['lng'] ) ? $result['destination']['lng'] : null,
            ),
        );

        // Add note if using Haversine.
        if ( 'haversine' === $result['provider'] ) {
            $response['warning'] = __( 'Using straight-line distance. Road distance may vary.', 'unstoppable-distance-rate-shipping' );
        }

        wp_send_json_success( $response );
    }

    /**
     * Test provider connection.
     */
    public function test_provider() {
        $this->verify_request();

        $provider = isset( $_POST['provider'] ) ? sanitize_key( $_POST['provider'] ) : 'osrm';
        $api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';

        $result = UDRS_Distance_Service::test_provider( $provider, $api_key );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array(
                'message' => $result->get_error_message(),
            ) );
        }

        wp_send_json_success( $result );
    }

    /**
     * Clear cache.
     */
    public function clear_cache() {
        $this->verify_request();

        $count = UDRS_Cache::clear_all();

        wp_send_json_success( array(
            'message' => sprintf(
                /* translators: %d: Number of entries */
                _n(
                    '%d cache entry cleared.',
                    '%d cache entries cleared.',
                    $count,
                    'unstoppable-distance-rate-shipping'
                ),
                $count
            ),
        ) );
    }

    /**
     * Clear logs.
     */
    public function clear_logs() {
        $this->verify_request();

        UDRS_Logger::clear();

        wp_send_json_success( array(
            'message' => __( 'Logs cleared successfully.', 'unstoppable-distance-rate-shipping' ),
        ) );
    }

    /**
     * Verify an address.
     */
    public function verify_address() {
        $this->verify_request();

        $address = array(
            'address_1' => isset( $_POST['address_1'] ) ? sanitize_text_field( wp_unslash( $_POST['address_1'] ) ) : '',
            'city'      => isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '',
            'state'     => isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : '',
            'postcode'  => isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '',
            'country'   => isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '',
        );

        $address_string = UDRS_Distance_Service::build_address( $address );

        if ( empty( $address_string ) ) {
            wp_send_json_error( array(
                'message' => __( 'Please enter an address.', 'unstoppable-distance-rate-shipping' ),
            ) );
        }

        // Try to geocode.
        $result = UDRS_Geocoder_Nominatim::verify( $address_string );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array(
                'message' => $result->get_error_message(),
            ) );
        }

        wp_send_json_success( array(
            'valid'     => true,
            'formatted' => $result['formatted'],
            'lat'       => $result['lat'],
            'lng'       => $result['lng'],
        ) );
    }
}
