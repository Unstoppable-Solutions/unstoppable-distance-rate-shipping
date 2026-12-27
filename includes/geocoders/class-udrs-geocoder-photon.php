<?php
/**
 * Photon Geocoder Class
 *
 * Handles geocoding using Komoot's Photon service (OpenStreetMap-based).
 * Free to use, no API key required. More permissive than Nominatim.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Geocoder Photon Class.
 */
class UDRS_Geocoder_Photon {

    /**
     * Photon API URL.
     *
     * @var string
     */
    const API_URL = 'https://photon.komoot.io/api/';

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
        $cache_key = UDRS_Cache::geocode_key( $address . '_photon' );
        $cached = UDRS_Cache::get( $cache_key, 'geocode' );

        if ( false !== $cached ) {
            return $cached;
        }

        // Build request URL.
        $url = add_query_arg(
            array(
                'q'     => $address,
                'limit' => 1,
            ),
            self::API_URL
        );

        UDRS_Logger::log_api_request( 'Photon', self::API_URL, array( 'address' => $address ) );

        // Make request.
        $response = wp_remote_get( $url, array(
            'timeout'    => 15,
            'user-agent' => sprintf(
                'UnstoppableDistanceRateShipping/%s (WordPress/%s; %s)',
                UDRS_VERSION,
                get_bloginfo( 'version' ),
                home_url()
            ),
            'headers'    => array(
                'Accept' => 'application/json',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'Photon', $response->get_error_message(), false );
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            UDRS_Logger::log_api_response( 'Photon', 'HTTP ' . $status_code, false );
            return new WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'Photon API returned status code: %d', 'unstoppable-distance-rate-shipping' ),
                    $status_code
                )
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( empty( $data ) || ! isset( $data['features'] ) || empty( $data['features'] ) ) {
            UDRS_Logger::log_api_response( 'Photon', 'No results found', false );
            return new WP_Error(
                'no_results',
                __( 'No geocoding results found for this address.', 'unstoppable-distance-rate-shipping' )
            );
        }

        $feature = $data['features'][0];

        if ( ! isset( $feature['geometry']['coordinates'] ) ) {
            return new WP_Error(
                'invalid_response',
                __( 'Invalid response from Photon API.', 'unstoppable-distance-rate-shipping' )
            );
        }

        // Photon returns [lng, lat] format.
        $coordinates = array(
            'lat'             => floatval( $feature['geometry']['coordinates'][1] ),
            'lng'             => floatval( $feature['geometry']['coordinates'][0] ),
            'formatted'       => self::build_formatted_address( $feature['properties'] ),
            'provider'        => 'photon',
            'address_details' => isset( $feature['properties'] ) ? $feature['properties'] : array(),
        );

        UDRS_Logger::log_api_response( 'Photon', $coordinates, true );

        // Cache the result.
        UDRS_Cache::set( $cache_key, $coordinates, 'geocode' );

        return $coordinates;
    }

    /**
     * Build formatted address from Photon properties.
     *
     * @param array $properties Photon feature properties.
     * @return string Formatted address.
     */
    private static function build_formatted_address( $properties ) {
        $parts = array();

        if ( ! empty( $properties['housenumber'] ) && ! empty( $properties['street'] ) ) {
            $parts[] = $properties['housenumber'] . ' ' . $properties['street'];
        } elseif ( ! empty( $properties['street'] ) ) {
            $parts[] = $properties['street'];
        } elseif ( ! empty( $properties['name'] ) ) {
            $parts[] = $properties['name'];
        }

        if ( ! empty( $properties['city'] ) ) {
            $parts[] = $properties['city'];
        } elseif ( ! empty( $properties['town'] ) ) {
            $parts[] = $properties['town'];
        } elseif ( ! empty( $properties['village'] ) ) {
            $parts[] = $properties['village'];
        }

        if ( ! empty( $properties['state'] ) ) {
            $parts[] = $properties['state'];
        }

        if ( ! empty( $properties['postcode'] ) ) {
            $parts[] = $properties['postcode'];
        }

        if ( ! empty( $properties['country'] ) ) {
            $parts[] = $properties['country'];
        }

        return ! empty( $parts ) ? implode( ', ', $parts ) : '';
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
            'provider'  => 'photon',
        );
    }
}
