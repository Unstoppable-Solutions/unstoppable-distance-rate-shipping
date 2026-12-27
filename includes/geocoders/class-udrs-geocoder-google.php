<?php
/**
 * Google Geocoder Class
 *
 * Handles geocoding using Google Maps Geocoding API.
 * Requires a valid API key.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Geocoder Google Class.
 */
class UDRS_Geocoder_Google {

    /**
     * Google Geocoding API URL.
     *
     * @var string
     */
    const API_URL = 'https://maps.googleapis.com/maps/api/geocode/json';

    /**
     * Geocode an address to coordinates.
     *
     * @param string $address Full address string.
     * @param string $api_key Google API key.
     * @return array|WP_Error Array with lat/lng or WP_Error on failure.
     */
    public static function geocode( $address, $api_key = '' ) {
        if ( empty( $address ) ) {
            return new WP_Error( 'empty_address', __( 'Address cannot be empty.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Get API key from parameter or settings.
        if ( empty( $api_key ) ) {
            $api_key = get_option( 'udrs_google_api_key', '' );
        }

        if ( empty( $api_key ) ) {
            return new WP_Error( 'no_api_key', __( 'Google API key is required.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Check cache first.
        $cache_key = UDRS_Cache::geocode_key( $address . '_google' );
        $cached = UDRS_Cache::get( $cache_key, 'geocode' );

        if ( false !== $cached ) {
            return $cached;
        }

        // Build request URL.
        $url = add_query_arg(
            array(
                'address' => $address,
                'key'     => $api_key,
            ),
            self::API_URL
        );

        UDRS_Logger::log_api_request( 'Google Geocoding', self::API_URL, array( 'address' => $address ) );

        $response = wp_remote_get( $url, array(
            'timeout' => 10,
        ) );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'Google Geocoding', $response->get_error_message(), false );
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            UDRS_Logger::log_api_response( 'Google Geocoding', 'HTTP ' . $status_code, false );
            return new WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'Google Geocoding API returned status code: %d', 'unstoppable-distance-rate-shipping' ),
                    $status_code
                )
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! isset( $data['status'] ) ) {
            return new WP_Error( 'invalid_response', __( 'Invalid response from Google API.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Handle API errors.
        if ( 'OK' !== $data['status'] ) {
            $error_message = isset( $data['error_message'] ) ? $data['error_message'] : $data['status'];
            UDRS_Logger::log_api_response( 'Google Geocoding', $error_message, false );

            return new WP_Error(
                'google_api_error',
                sprintf(
                    /* translators: %s: Error message */
                    __( 'Google API error: %s', 'unstoppable-distance-rate-shipping' ),
                    $error_message
                )
            );
        }

        if ( empty( $data['results'] ) ) {
            UDRS_Logger::log_api_response( 'Google Geocoding', 'No results found', false );
            return new WP_Error(
                'no_results',
                __( 'No geocoding results found for this address.', 'unstoppable-distance-rate-shipping' )
            );
        }

        $result = $data['results'][0];
        $location = $result['geometry']['location'];

        $coordinates = array(
            'lat'       => floatval( $location['lat'] ),
            'lng'       => floatval( $location['lng'] ),
            'formatted' => isset( $result['formatted_address'] ) ? $result['formatted_address'] : $address,
            'provider'  => 'google',
            'place_id'  => isset( $result['place_id'] ) ? $result['place_id'] : '',
        );

        UDRS_Logger::log_api_response( 'Google Geocoding', $coordinates, true );

        // Cache the result.
        UDRS_Cache::set( $cache_key, $coordinates, 'geocode' );

        return $coordinates;
    }

    /**
     * Geocode a partial address.
     *
     * @param array  $address_parts Array with address parts.
     * @param string $api_key       Google API key.
     * @return array|WP_Error Coordinates or error.
     */
    public static function geocode_partial( $address_parts, $api_key = '' ) {
        $parts = array();

        if ( ! empty( $address_parts['address_1'] ) ) {
            $parts[] = $address_parts['address_1'];
        }

        if ( ! empty( $address_parts['city'] ) ) {
            $parts[] = $address_parts['city'];
        }

        if ( ! empty( $address_parts['state'] ) ) {
            $parts[] = $address_parts['state'];
        }

        if ( ! empty( $address_parts['postcode'] ) ) {
            $parts[] = $address_parts['postcode'];
        }

        if ( ! empty( $address_parts['country'] ) ) {
            $parts[] = $address_parts['country'];
        }

        if ( empty( $parts ) ) {
            return new WP_Error( 'empty_address', __( 'No address parts provided.', 'unstoppable-distance-rate-shipping' ) );
        }

        return self::geocode( implode( ', ', $parts ), $api_key );
    }

    /**
     * Verify an address.
     *
     * @param string $address Address to verify.
     * @param string $api_key Google API key.
     * @return array|WP_Error Verification result or error.
     */
    public static function verify( $address, $api_key = '' ) {
        $result = self::geocode( $address, $api_key );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'valid'     => true,
            'lat'       => $result['lat'],
            'lng'       => $result['lng'],
            'formatted' => $result['formatted'],
            'provider'  => 'google',
        );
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

        // Use a known address for testing.
        $test_address = '1600 Amphitheatre Parkway, Mountain View, CA';
        $result = self::geocode( $test_address, $api_key );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'valid'   => true,
            'message' => __( 'Google API key is valid and working.', 'unstoppable-distance-rate-shipping' ),
        );
    }
}
