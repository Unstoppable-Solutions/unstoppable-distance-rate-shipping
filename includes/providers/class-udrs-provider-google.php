<?php
/**
 * Google Distance Matrix Provider Class
 *
 * Handles distance calculation using Google Distance Matrix API.
 * Requires a valid API key.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Provider Google Class.
 */
class UDRS_Provider_Google {

    /**
     * Google Distance Matrix API URL.
     *
     * @var string
     */
    const API_URL = 'https://maps.googleapis.com/maps/api/distancematrix/json';

    /**
     * Calculate distance between two points.
     *
     * @param float  $origin_lat      Origin latitude.
     * @param float  $origin_lng      Origin longitude.
     * @param float  $destination_lat Destination latitude.
     * @param float  $destination_lng Destination longitude.
     * @param string $api_key         Google API key.
     * @return array|WP_Error Distance result or error.
     */
    public static function calculate( $origin_lat, $origin_lng, $destination_lat, $destination_lng, $api_key = '' ) {
        // Get API key from parameter or settings.
        if ( empty( $api_key ) ) {
            $api_key = get_option( 'udrs_google_api_key', '' );
        }

        if ( empty( $api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Google API key is required.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Validate coordinates.
        if ( ! self::validate_coordinates( $origin_lat, $origin_lng ) ) {
            return new WP_Error( 'invalid_origin', __( 'Invalid origin coordinates.', 'unstoppable-distance-rate-shipping' ) );
        }

        if ( ! self::validate_coordinates( $destination_lat, $destination_lng ) ) {
            return new WP_Error( 'invalid_destination', __( 'Invalid destination coordinates.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Check cache first.
        $cache_key = UDRS_Cache::distance_key( $origin_lat, $origin_lng, $destination_lat, $destination_lng, 'google' );
        $cached = UDRS_Cache::get( $cache_key, 'distance' );

        if ( false !== $cached ) {
            return $cached;
        }

        // Build request URL.
        $url = add_query_arg(
            array(
                'origins'      => $origin_lat . ',' . $origin_lng,
                'destinations' => $destination_lat . ',' . $destination_lng,
                'mode'         => 'driving',
                'key'          => $api_key,
            ),
            self::API_URL
        );

        UDRS_Logger::log_api_request( 'Google Distance Matrix', self::API_URL, array(
            'origin'      => array( 'lat' => $origin_lat, 'lng' => $origin_lng ),
            'destination' => array( 'lat' => $destination_lat, 'lng' => $destination_lng ),
        ) );

        $response = wp_remote_get( $url, array(
            'timeout' => 15,
        ) );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'Google Distance Matrix', $response->get_error_message(), false );
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            UDRS_Logger::log_api_response( 'Google Distance Matrix', 'HTTP ' . $status_code, false );
            return new WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'Google Distance Matrix API returned status code: %d', 'unstoppable-distance-rate-shipping' ),
                    $status_code
                )
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! isset( $data['status'] ) ) {
            return new WP_Error( 'invalid_response', __( 'Invalid response from Google API.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Handle API-level errors.
        if ( 'OK' !== $data['status'] ) {
            $error_message = isset( $data['error_message'] ) ? $data['error_message'] : $data['status'];
            UDRS_Logger::log_api_response( 'Google Distance Matrix', $error_message, false );

            return new WP_Error(
                'google_api_error',
                sprintf(
                    /* translators: %s: Error message */
                    __( 'Google API error: %s', 'unstoppable-distance-rate-shipping' ),
                    $error_message
                )
            );
        }

        // Check for element-level errors.
        if ( empty( $data['rows'] ) || empty( $data['rows'][0]['elements'] ) ) {
            return new WP_Error( 'no_results', __( 'No distance results found.', 'unstoppable-distance-rate-shipping' ) );
        }

        $element = $data['rows'][0]['elements'][0];

        if ( 'OK' !== $element['status'] ) {
            $error = $element['status'];
            UDRS_Logger::log_api_response( 'Google Distance Matrix', 'Element error: ' . $error, false );
            return new WP_Error( 'route_error', sprintf( __( 'Route error: %s', 'unstoppable-distance-rate-shipping' ), $error ) );
        }

        // Google returns distance in meters and duration in seconds.
        $distance_meters = floatval( $element['distance']['value'] );
        $duration_seconds = floatval( $element['duration']['value'] );

        $result = array(
            'distance_meters'  => $distance_meters,
            'distance_km'      => $distance_meters / 1000,
            'distance_miles'   => $distance_meters / 1609.344,
            'duration_seconds' => $duration_seconds,
            'duration_minutes' => $duration_seconds / 60,
            'distance_text'    => $element['distance']['text'],
            'duration_text'    => $element['duration']['text'],
            'provider'         => 'google',
        );

        UDRS_Logger::log_api_response( 'Google Distance Matrix', $result, true );

        // Cache the result.
        UDRS_Cache::set( $cache_key, $result, 'distance' );

        return $result;
    }

    /**
     * Calculate using addresses (will geocode first).
     *
     * @param string $origin_address      Origin address.
     * @param string $destination_address Destination address.
     * @param string $api_key             Google API key.
     * @return array|WP_Error Distance result or error.
     */
    public static function calculate_by_address( $origin_address, $destination_address, $api_key = '' ) {
        if ( empty( $api_key ) ) {
            $api_key = get_option( 'udrs_google_api_key', '' );
        }

        if ( empty( $api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Google API key is required.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Build request URL with addresses.
        $url = add_query_arg(
            array(
                'origins'      => $origin_address,
                'destinations' => $destination_address,
                'mode'         => 'driving',
                'key'          => $api_key,
            ),
            self::API_URL
        );

        UDRS_Logger::log_api_request( 'Google Distance Matrix', self::API_URL, array(
            'origin'      => $origin_address,
            'destination' => $destination_address,
        ) );

        $response = wp_remote_get( $url, array(
            'timeout' => 15,
        ) );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'Google Distance Matrix', $response->get_error_message(), false );
            return $response;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! isset( $data['status'] ) || 'OK' !== $data['status'] ) {
            $error = isset( $data['error_message'] ) ? $data['error_message'] : ( $data['status'] ?? 'Unknown error' );
            return new WP_Error( 'google_api_error', $error );
        }

        if ( empty( $data['rows'] ) || empty( $data['rows'][0]['elements'] ) ) {
            return new WP_Error( 'no_results', __( 'No distance results found.', 'unstoppable-distance-rate-shipping' ) );
        }

        $element = $data['rows'][0]['elements'][0];

        if ( 'OK' !== $element['status'] ) {
            return new WP_Error( 'route_error', $element['status'] );
        }

        return array(
            'distance_meters'  => floatval( $element['distance']['value'] ),
            'distance_km'      => floatval( $element['distance']['value'] ) / 1000,
            'distance_miles'   => floatval( $element['distance']['value'] ) / 1609.344,
            'duration_seconds' => floatval( $element['duration']['value'] ),
            'duration_minutes' => floatval( $element['duration']['value'] ) / 60,
            'distance_text'    => $element['distance']['text'],
            'duration_text'    => $element['duration']['text'],
            'provider'         => 'google',
        );
    }

    /**
     * Validate coordinates.
     *
     * @param float $lat Latitude.
     * @param float $lng Longitude.
     * @return bool True if valid.
     */
    private static function validate_coordinates( $lat, $lng ) {
        return is_numeric( $lat ) && is_numeric( $lng )
            && $lat >= -90 && $lat <= 90
            && $lng >= -180 && $lng <= 180;
    }

    /**
     * Test API key validity.
     *
     * @param string $api_key API key to test.
     * @return array|WP_Error Test result or error.
     */
    public static function test_api_key( $api_key ) {
        if ( empty( $api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'API key is required.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Test with known coordinates (NYC to Boston).
        $result = self::calculate( 40.7128, -74.0060, 42.3601, -71.0589, $api_key );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'valid'   => true,
            'message' => sprintf(
                /* translators: %s: Distance */
                __( 'Google API key is valid. Test route: %s', 'unstoppable-distance-rate-shipping' ),
                $result['distance_text']
            ),
        );
    }
}
