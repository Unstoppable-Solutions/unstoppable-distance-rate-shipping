<?php
/**
 * OSRM Distance Provider Class
 *
 * Handles distance calculation using OSRM (Open Source Routing Machine).
 * Free to use, no API key required.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Provider OSRM Class.
 */
class UDRS_Provider_OSRM {

    /**
     * OSRM Public Demo Server URL.
     *
     * @var string
     */
    const API_URL = 'https://router.project-osrm.org/route/v1/driving/';

    /**
     * Calculate distance between two points.
     *
     * @param float $origin_lat      Origin latitude.
     * @param float $origin_lng      Origin longitude.
     * @param float $destination_lat Destination latitude.
     * @param float $destination_lng Destination longitude.
     * @return array|WP_Error Distance result or error.
     */
    public static function calculate( $origin_lat, $origin_lng, $destination_lat, $destination_lng ) {
        // Validate coordinates.
        if ( ! self::validate_coordinates( $origin_lat, $origin_lng ) ) {
            return new WP_Error( 'invalid_origin', __( 'Invalid origin coordinates.', 'unstoppable-distance-rate-shipping' ) );
        }

        if ( ! self::validate_coordinates( $destination_lat, $destination_lng ) ) {
            return new WP_Error( 'invalid_destination', __( 'Invalid destination coordinates.', 'unstoppable-distance-rate-shipping' ) );
        }

        // Check cache first.
        $cache_key = UDRS_Cache::distance_key( $origin_lat, $origin_lng, $destination_lat, $destination_lng, 'osrm' );
        $cached = UDRS_Cache::get( $cache_key, 'distance' );

        if ( false !== $cached ) {
            return $cached;
        }

        // Build OSRM API URL.
        // Format: /route/v1/driving/{lng},{lat};{lng},{lat}
        $url = self::API_URL . sprintf(
            '%f,%f;%f,%f',
            $origin_lng,
            $origin_lat,
            $destination_lng,
            $destination_lat
        );

        $url = add_query_arg( 'overview', 'false', $url );

        UDRS_Logger::log_api_request( 'OSRM', $url, array(
            'origin'      => array( 'lat' => $origin_lat, 'lng' => $origin_lng ),
            'destination' => array( 'lat' => $destination_lat, 'lng' => $destination_lng ),
        ) );

        // Build User-Agent.
        $user_agent = sprintf(
            'UnstoppableDistanceRateShipping/%s (WordPress/%s; %s)',
            UDRS_VERSION,
            get_bloginfo( 'version' ),
            home_url()
        );

        $response = wp_remote_get( $url, array(
            'timeout'    => 15,
            'user-agent' => $user_agent,
            'headers'    => array(
                'Accept'  => 'application/json',
                'Referer' => home_url(),
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            UDRS_Logger::log_api_response( 'OSRM', $response->get_error_message(), false );
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        if ( 200 !== $status_code ) {
            UDRS_Logger::log_api_response( 'OSRM', 'HTTP ' . $status_code, false );
            return new WP_Error(
                'api_error',
                sprintf(
                    /* translators: %d: HTTP status code */
                    __( 'OSRM API returned status code: %d', 'unstoppable-distance-rate-shipping' ),
                    $status_code
                )
            );
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! isset( $data['code'] ) || 'Ok' !== $data['code'] ) {
            $error = isset( $data['message'] ) ? $data['message'] : 'Unknown error';
            UDRS_Logger::log_api_response( 'OSRM', $error, false );
            return new WP_Error( 'osrm_error', $error );
        }

        if ( empty( $data['routes'] ) ) {
            UDRS_Logger::log_api_response( 'OSRM', 'No route found', false );
            return new WP_Error( 'no_route', __( 'No route found between the addresses.', 'unstoppable-distance-rate-shipping' ) );
        }

        $route = $data['routes'][0];

        // OSRM returns distance in meters and duration in seconds.
        $distance_meters = floatval( $route['distance'] );
        $duration_seconds = floatval( $route['duration'] );

        $result = array(
            'distance_meters' => $distance_meters,
            'distance_km'     => $distance_meters / 1000,
            'distance_miles'  => $distance_meters / 1609.344,
            'duration_seconds' => $duration_seconds,
            'duration_minutes' => $duration_seconds / 60,
            'provider'        => 'osrm',
        );

        UDRS_Logger::log_api_response( 'OSRM', $result, true );

        // Cache the result.
        UDRS_Cache::set( $cache_key, $result, 'distance' );

        return $result;
    }

    /**
     * Calculate straight-line (Haversine) distance as fallback.
     *
     * @param float $origin_lat      Origin latitude.
     * @param float $origin_lng      Origin longitude.
     * @param float $destination_lat Destination latitude.
     * @param float $destination_lng Destination longitude.
     * @return array Distance result.
     */
    public static function calculate_haversine( $origin_lat, $origin_lng, $destination_lat, $destination_lng ) {
        // Earth's radius in meters.
        $earth_radius = 6371000;

        // Convert to radians.
        $lat1 = deg2rad( $origin_lat );
        $lat2 = deg2rad( $destination_lat );
        $delta_lat = deg2rad( $destination_lat - $origin_lat );
        $delta_lng = deg2rad( $destination_lng - $origin_lng );

        // Haversine formula.
        $a = sin( $delta_lat / 2 ) * sin( $delta_lat / 2 ) +
             cos( $lat1 ) * cos( $lat2 ) *
             sin( $delta_lng / 2 ) * sin( $delta_lng / 2 );
        $c = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );

        $distance_meters = $earth_radius * $c;

        // Estimate duration (assuming average speed of 50 km/h for driving).
        $avg_speed_mps = 50 * 1000 / 3600; // 50 km/h in m/s.
        $duration_seconds = $distance_meters / $avg_speed_mps;

        $result = array(
            'distance_meters'  => $distance_meters,
            'distance_km'      => $distance_meters / 1000,
            'distance_miles'   => $distance_meters / 1609.344,
            'duration_seconds' => $duration_seconds,
            'duration_minutes' => $duration_seconds / 60,
            'provider'         => 'haversine',
            'note'             => __( 'Straight-line distance (not road distance)', 'unstoppable-distance-rate-shipping' ),
        );

        UDRS_Logger::log(
            sprintf( 'Haversine fallback used: %.2f km', $result['distance_km'] ),
            'info'
        );

        return $result;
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
     * Test OSRM connection.
     *
     * @return array|WP_Error Test result or error.
     */
    public static function test_connection() {
        // Test with a known route (NYC to Boston).
        $result = self::calculate( 40.7128, -74.0060, 42.3601, -71.0589 );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return array(
            'valid'   => true,
            'message' => sprintf(
                /* translators: %s: Distance in km */
                __( 'OSRM connection successful. Test route: %s km', 'unstoppable-distance-rate-shipping' ),
                number_format( $result['distance_km'], 1 )
            ),
        );
    }
}
