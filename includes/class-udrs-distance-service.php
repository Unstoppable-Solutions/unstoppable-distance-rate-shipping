<?php
/**
 * Distance Service Class
 *
 * Coordinates geocoding and distance calculation between providers.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Distance Service Class.
 */
class UDRS_Distance_Service {

    /**
     * Provider setting.
     *
     * @var string
     */
    private $provider = 'osrm';

    /**
     * Google API key.
     *
     * @var string
     */
    private $google_api_key = '';

    /**
     * Use Haversine fallback.
     *
     * @var bool
     */
    private $use_haversine_fallback = true;

    /**
     * Distance unit (miles or km).
     *
     * @var string
     */
    private $unit = 'miles';

    /**
     * Constructor.
     *
     * @param array $settings Settings array.
     */
    public function __construct( $settings = array() ) {
        $this->provider = isset( $settings['provider'] ) ? $settings['provider'] : 'osrm';
        $this->google_api_key = isset( $settings['google_api_key'] ) ? $settings['google_api_key'] : get_option( 'udrs_google_api_key', '' );
        $this->use_haversine_fallback = isset( $settings['haversine_fallback'] ) ? (bool) $settings['haversine_fallback'] : true;
        $this->unit = isset( $settings['unit'] ) ? $settings['unit'] : 'miles';
    }

    /**
     * Calculate distance between two addresses.
     *
     * @param string $origin_address      Origin address.
     * @param string $destination_address Destination address.
     * @return array|WP_Error Result array or error.
     */
    public function calculate( $origin_address, $destination_address ) {
        UDRS_Logger::log( sprintf(
            'Calculating distance: %s → %s (Provider: %s)',
            $origin_address,
            $destination_address,
            $this->provider
        ), 'info' );

        // Step 1: Geocode origin.
        $origin_coords = $this->geocode( $origin_address );
        if ( is_wp_error( $origin_coords ) ) {
            return $origin_coords;
        }

        // Step 2: Geocode destination.
        $dest_coords = $this->geocode( $destination_address );
        if ( is_wp_error( $dest_coords ) ) {
            return $dest_coords;
        }

        // Step 3: Calculate distance.
        $distance = $this->get_distance(
            $origin_coords['lat'],
            $origin_coords['lng'],
            $dest_coords['lat'],
            $dest_coords['lng']
        );

        if ( is_wp_error( $distance ) ) {
            // Try Haversine fallback if enabled.
            if ( $this->use_haversine_fallback ) {
                UDRS_Logger::log( 'Using Haversine fallback due to provider error', 'warning' );
                $distance = UDRS_Provider_OSRM::calculate_haversine(
                    $origin_coords['lat'],
                    $origin_coords['lng'],
                    $dest_coords['lat'],
                    $dest_coords['lng']
                );
            } else {
                return $distance;
            }
        }

        // Add formatted output based on unit preference.
        $distance['distance'] = $this->unit === 'km' ? $distance['distance_km'] : $distance['distance_miles'];
        $distance['unit'] = $this->unit;
        $distance['origin'] = $origin_coords;
        $distance['destination'] = $dest_coords;

        return $distance;
    }

    /**
     * Calculate distance from coordinates.
     *
     * @param float $origin_lat      Origin latitude.
     * @param float $origin_lng      Origin longitude.
     * @param float $destination_lat Destination latitude.
     * @param float $destination_lng Destination longitude.
     * @return array|WP_Error Result array or error.
     */
    public function calculate_from_coords( $origin_lat, $origin_lng, $destination_lat, $destination_lng ) {
        $distance = $this->get_distance( $origin_lat, $origin_lng, $destination_lat, $destination_lng );

        if ( is_wp_error( $distance ) && $this->use_haversine_fallback ) {
            $distance = UDRS_Provider_OSRM::calculate_haversine(
                $origin_lat,
                $origin_lng,
                $destination_lat,
                $destination_lng
            );
        }

        if ( is_wp_error( $distance ) ) {
            return $distance;
        }

        $distance['distance'] = $this->unit === 'km' ? $distance['distance_km'] : $distance['distance_miles'];
        $distance['unit'] = $this->unit;

        return $distance;
    }

    /**
     * Geocode an address.
     *
     * @param string $address Address to geocode.
     * @return array|WP_Error Coordinates or error.
     */
    public function geocode( $address ) {
        if ( 'google' === $this->provider && ! empty( $this->google_api_key ) ) {
            return UDRS_Geocoder_Google::geocode( $address, $this->google_api_key );
        }

        // Try Nominatim first.
        $result = UDRS_Geocoder_Nominatim::geocode( $address );

        // If Nominatim fails (e.g., 403 error), try Photon as fallback.
        if ( is_wp_error( $result ) ) {
            UDRS_Logger::log( 'Nominatim failed, trying Photon fallback: ' . $result->get_error_message(), 'warning' );
            $result = UDRS_Geocoder_Photon::geocode( $address );
        }

        return $result;
    }

    /**
     * Get distance using configured provider.
     *
     * @param float $origin_lat      Origin latitude.
     * @param float $origin_lng      Origin longitude.
     * @param float $dest_lat        Destination latitude.
     * @param float $dest_lng        Destination longitude.
     * @return array|WP_Error Distance result or error.
     */
    private function get_distance( $origin_lat, $origin_lng, $dest_lat, $dest_lng ) {
        if ( 'google' === $this->provider && ! empty( $this->google_api_key ) ) {
            return UDRS_Provider_Google::calculate(
                $origin_lat,
                $origin_lng,
                $dest_lat,
                $dest_lng,
                $this->google_api_key
            );
        }

        // Default to OSRM.
        return UDRS_Provider_OSRM::calculate( $origin_lat, $origin_lng, $dest_lat, $dest_lng );
    }

    /**
     * Build full address string from parts.
     *
     * @param array $parts Address parts.
     * @return string Full address.
     */
    public static function build_address( $parts ) {
        $address_parts = array();

        if ( ! empty( $parts['address_1'] ) ) {
            $address_parts[] = $parts['address_1'];
        }

        if ( ! empty( $parts['address_2'] ) ) {
            $address_parts[] = $parts['address_2'];
        }

        if ( ! empty( $parts['city'] ) ) {
            $address_parts[] = $parts['city'];
        }

        if ( ! empty( $parts['state'] ) ) {
            $state = $parts['state'];
            // Try to get full state name.
            if ( ! empty( $parts['country'] ) && function_exists( 'WC' ) ) {
                $states = WC()->countries->get_states( $parts['country'] );
                if ( isset( $states[ $state ] ) ) {
                    $state = $states[ $state ];
                }
            }
            $address_parts[] = $state;
        }

        if ( ! empty( $parts['postcode'] ) ) {
            $address_parts[] = $parts['postcode'];
        }

        if ( ! empty( $parts['country'] ) ) {
            $country = $parts['country'];
            // Try to get full country name.
            if ( function_exists( 'WC' ) ) {
                $countries = WC()->countries->get_countries();
                if ( isset( $countries[ $country ] ) ) {
                    $country = $countries[ $country ];
                }
            }
            $address_parts[] = $country;
        }

        return implode( ', ', array_filter( $address_parts ) );
    }

    /**
     * Validate if address has minimum required fields.
     *
     * @param array $parts Address parts.
     * @return bool|WP_Error True if valid, WP_Error if not.
     */
    public static function validate_address( $parts ) {
        // At minimum, we need a country and either city, state, or postcode.
        if ( empty( $parts['country'] ) ) {
            return new WP_Error(
                'missing_country',
                __( 'Country is required for distance calculation.', 'unstoppable-distance-rate-shipping' )
            );
        }

        $has_location = ! empty( $parts['city'] )
            || ! empty( $parts['state'] )
            || ! empty( $parts['postcode'] );

        if ( ! $has_location ) {
            return new WP_Error(
                'insufficient_address',
                __( 'Please provide city, state, or postal code.', 'unstoppable-distance-rate-shipping' )
            );
        }

        return true;
    }

    /**
     * Get available providers.
     *
     * @return array Provider list.
     */
    public static function get_providers() {
        return array(
            'osrm' => array(
                'name'        => __( 'OSRM (Free)', 'unstoppable-distance-rate-shipping' ),
                'description' => __( 'Open Source Routing Machine - Free, no API key required.', 'unstoppable-distance-rate-shipping' ),
                'requires_key' => false,
            ),
            'google' => array(
                'name'        => __( 'Google Maps', 'unstoppable-distance-rate-shipping' ),
                'description' => __( 'Google Distance Matrix API - Requires API key.', 'unstoppable-distance-rate-shipping' ),
                'requires_key' => true,
            ),
        );
    }

    /**
     * Test provider connection.
     *
     * @param string $provider   Provider name.
     * @param string $api_key    API key (for Google).
     * @return array|WP_Error Test result or error.
     */
    public static function test_provider( $provider, $api_key = '' ) {
        if ( 'google' === $provider ) {
            return UDRS_Provider_Google::test_api_key( $api_key );
        }

        return UDRS_Provider_OSRM::test_connection();
    }

    /**
     * Convert distance between units.
     *
     * @param float  $distance Distance value.
     * @param string $from     Source unit (miles/km).
     * @param string $to       Target unit (miles/km).
     * @return float Converted distance.
     */
    public static function convert_distance( $distance, $from, $to ) {
        if ( $from === $to ) {
            return $distance;
        }

        if ( 'miles' === $from && 'km' === $to ) {
            return $distance * 1.60934;
        }

        if ( 'km' === $from && 'miles' === $to ) {
            return $distance / 1.60934;
        }

        return $distance;
    }
}
