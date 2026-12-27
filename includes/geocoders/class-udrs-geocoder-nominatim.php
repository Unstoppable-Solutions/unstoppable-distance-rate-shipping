<?php
/**
 * Nominatim Geocoder Class
 *
 * Handles geocoding using OpenStreetMap's Nominatim service.
 * Free to use, no API key required.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Geocoder Nominatim Class.
 */
class UDRS_Geocoder_Nominatim {

    /**
     * Nominatim API URL.
     *
     * @var string
     */
    const API_URL = 'https://nominatim.openstreetmap.org/search';

    /**
     * Rate limit delay in microseconds (1 request per second as per Nominatim usage policy).
     *
     * @var int
     */
    const RATE_LIMIT_DELAY = 1000000;

    /**
     * Last request time.
     *
     * @var float
     */
    private static $last_request_time = 0;

    /**
     * Geocode an address to coordinates.
     *
     * @param string $address Full address string.
     * @return array|WP_Error Array with lat/lng or WP_Error on failure.
     */
    public static function geocode( $address ) {
        if ( empty( $address ) ) {
            return new WP_Error( 'empty_address', __( 'Address cannot be empty.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Check cache first.
        $cache_key = UDRS_Cache::geocode_key( $address );
        $cached = UDRS_Cache::get( $cache_key, 'geocode' );

        if ( false !== $cached ) {
            return $cached;
        }

        // Respect rate limits.
        self::respect_rate_limit();

        // Build request URL.
        $url = add_query_arg(
            array(
                'q'              => $address,
                'format'         => 'json',
                'limit'          => 1,
                'addressdetails' => 1,
            ),
            self::API_URL
        );

        UDRS_Logger::log_api_request( 'Nominatim', self::API_URL, array( 'address' => $address ) );

        // Get site info for User-Agent.
        $site_url   = home_url();
        $site_name  = get_bloginfo( 'name' );
        $admin_email = get_option( 'admin_email', '' );

        // Build a compliant User-Agent (Nominatim requires identification).
        $user_agent = sprintf(
            'UnstoppableDistanceRateShipping/%s (WordPress/%s; %s; %s)',
            UDRS_VERSION,
            get_bloginfo( 'version' ),
            $site_url,
            $admin_email
        );

        // Make request with proper headers (required by Nominatim usage policy).
        $response = wp_remote_get( $url, array(
            'timeout'    => 15,
            'user-agent' => $user_agent,
            'headers'    => array(
                'Accept'  => 'application/json',
                'Referer' => $site_url,
            ),
        ) );

        self::$last_request_time = microtime( true );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'Nominatim', $response->get_error_message(), false );
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            UDRS_Logger::log_api_response( 'Nominatim', 'HTTP ' . $status_code, false );
            return new WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'Nominatim API returned status code: %d', 'unstoppable-distance-rate-shipping' ),
                    $status_code
                )
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data ) || ! is_array( $data ) ) {
            UDRS_Logger::log_api_response( 'Nominatim', 'No results found', false );
            return new WP_Error(
                'no_results',
                __( 'No geocoding results found for this address.', 'unstoppable-distance-rate-shipping' )
            );
        }

        $result = $data[0];

        if ( ! isset( $result['lat'] ) || ! isset( $result['lon'] ) ) {
            return new WP_Error(
                'invalid_response',
                __( 'Invalid response from Nominatim API.', 'unstoppable-distance-rate-shipping' )
            );
        }

        $coordinates = array(
            'lat'             => floatval( $result['lat'] ),
            'lng'             => floatval( $result['lon'] ),
            'formatted'       => isset( $result['display_name'] ) ? $result['display_name'] : $address,
            'provider'        => 'nominatim',
            'address_details' => isset( $result['address'] ) ? $result['address'] : array(),
        );

        UDRS_Logger::log_api_response( 'Nominatim', $coordinates, true );

        // Cache the result.
        UDRS_Cache::set( $cache_key, $coordinates, 'geocode' );

        return $coordinates;
    }

    /**
     * Geocode a partial address (e.g., just ZIP code).
     *
     * @param array $address_parts Array with city, state, postcode, country.
     * @return array|WP_Error Coordinates or error.
     */
    public static function geocode_partial( $address_parts ) {
        $parts = array();

        if ( ! empty( $address_parts['postcode'] ) ) {
            $parts[] = $address_parts['postcode'];
        }

        if ( ! empty( $address_parts['city'] ) ) {
            $parts[] = $address_parts['city'];
        }

        if ( ! empty( $address_parts['state'] ) ) {
            $parts[] = $address_parts['state'];
        }

        if ( ! empty( $address_parts['country'] ) ) {
            // Convert country code to full name if possible.
            if ( strlen( $address_parts['country'] ) === 2 && function_exists( 'WC' ) ) {
                $countries = WC()->countries->get_countries();
                if ( isset( $countries[ $address_parts['country'] ] ) ) {
                    $parts[] = $countries[ $address_parts['country'] ];
                } else {
                    $parts[] = $address_parts['country'];
                }
            } else {
                $parts[] = $address_parts['country'];
            }
        }

        if ( empty( $parts ) ) {
            return new WP_Error( 'empty_address', __( 'No address parts provided.', 'unstoppable-distance-rate-shipping' ) );
        }

        return self::geocode( implode( ', ', $parts ) );
    }

    /**
     * Respect Nominatim rate limits.
     * Wait if we've made a request too recently.
     */
    private static function respect_rate_limit() {
        if ( self::$last_request_time > 0 ) {
            $elapsed = ( microtime( true ) - self::$last_request_time ) * 1000000;
            if ( $elapsed < self::RATE_LIMIT_DELAY ) {
                usleep( (int) ( self::RATE_LIMIT_DELAY - $elapsed ) );
            }
        }
    }

    /**
     * Verify an address by geocoding and returning formatted version.
     *
     * @param string $address Address to verify.
     * @return array|WP_Error Verification result or error.
     */
    public static function verify( $address ) {
        $result = self::geocode( $address );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'valid'     => true,
            'lat'       => $result['lat'],
            'lng'       => $result['lng'],
            'formatted' => $result['formatted'],
            'provider'  => 'nominatim',
        );
    }
}
