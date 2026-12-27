<?php
/**
 * Cache Handler Class
 *
 * Handles caching for geocoding and distance calculations.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Cache Class.
 */
class UDRS_Cache {

    /**
     * Default cache TTL in seconds (7 days).
     *
     * @var int
     */
    const DEFAULT_TTL = 604800;

    /**
     * Cache prefix.
     *
     * @var string
     */
    const PREFIX = 'udrs_';

    /**
     * Get cached value.
     *
     * @param string $key   Cache key.
     * @param string $group Cache group (geocode, distance).
     * @return mixed|false Cached value or false if not found.
     */
    public static function get( $key, $group = 'general' ) {
        $cache_key = self::build_key( $key, $group );
        $value = get_transient( $cache_key );

        if ( false !== $value ) {
            UDRS_Logger::log( sprintf( 'Cache HIT: %s', $cache_key ), 'debug' );
            return $value;
        }

        UDRS_Logger::log( sprintf( 'Cache MISS: %s', $cache_key ), 'debug' );
        return false;
    }

    /**
     * Set cached value.
     *
     * @param string $key   Cache key.
     * @param mixed  $value Value to cache.
     * @param string $group Cache group.
     * @param int    $ttl   Time to live in seconds. Default 7 days.
     * @return bool True if cached successfully.
     */
    public static function set( $key, $value, $group = 'general', $ttl = 0 ) {
        $cache_key = self::build_key( $key, $group );
        $ttl = $ttl > 0 ? $ttl : self::get_ttl();

        $result = set_transient( $cache_key, $value, $ttl );

        if ( $result ) {
            UDRS_Logger::log( sprintf( 'Cache SET: %s (TTL: %d seconds)', $cache_key, $ttl ), 'debug' );
        }

        return $result;
    }

    /**
     * Delete cached value.
     *
     * @param string $key   Cache key.
     * @param string $group Cache group.
     * @return bool True if deleted.
     */
    public static function delete( $key, $group = 'general' ) {
        $cache_key = self::build_key( $key, $group );
        return delete_transient( $cache_key );
    }

    /**
     * Clear all plugin cache.
     *
     * @return int Number of entries deleted.
     */
    public static function clear_all() {
        global $wpdb;

        $count = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . self::PREFIX . '%',
                '_transient_timeout_' . self::PREFIX . '%'
            )
        );

        UDRS_Logger::log( sprintf( 'Cache CLEARED: %d entries deleted', $count / 2 ), 'info' );

        return $count / 2;
    }

    /**
     * Clear geocode cache only.
     *
     * @return int Number of entries deleted.
     */
    public static function clear_geocode_cache() {
        global $wpdb;

        $count = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . self::PREFIX . 'geocode_%',
                '_transient_timeout_' . self::PREFIX . 'geocode_%'
            )
        );

        return $count / 2;
    }

    /**
     * Clear distance cache only.
     *
     * @return int Number of entries deleted.
     */
    public static function clear_distance_cache() {
        global $wpdb;

        $count = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                '_transient_' . self::PREFIX . 'distance_%',
                '_transient_timeout_' . self::PREFIX . 'distance_%'
            )
        );

        return $count / 2;
    }

    /**
     * Build cache key.
     *
     * @param string $key   Base key.
     * @param string $group Cache group.
     * @return string Full cache key.
     */
    private static function build_key( $key, $group ) {
        // Hash long keys to keep within transient name limits.
        $hashed_key = md5( $key );
        return self::PREFIX . sanitize_key( $group ) . '_' . $hashed_key;
    }

    /**
     * Generate geocode cache key from address.
     *
     * @param string $address Full address string.
     * @return string Cache key.
     */
    public static function geocode_key( $address ) {
        return 'geocode_' . md5( strtolower( trim( $address ) ) );
    }

    /**
     * Generate distance cache key from coordinates and provider.
     *
     * @param float  $origin_lat  Origin latitude.
     * @param float  $origin_lng  Origin longitude.
     * @param float  $dest_lat    Destination latitude.
     * @param float  $dest_lng    Destination longitude.
     * @param string $provider    Provider name.
     * @return string Cache key.
     */
    public static function distance_key( $origin_lat, $origin_lng, $dest_lat, $dest_lng, $provider = 'osrm' ) {
        $data = sprintf(
            '%f,%f|%f,%f|%s',
            round( $origin_lat, 6 ),
            round( $origin_lng, 6 ),
            round( $dest_lat, 6 ),
            round( $dest_lng, 6 ),
            $provider
        );
        return 'distance_' . md5( $data );
    }

    /**
     * Get cache TTL from settings.
     *
     * @return int TTL in seconds.
     */
    public static function get_ttl() {
        $ttl = get_option( 'udrs_cache_ttl', self::DEFAULT_TTL );
        return absint( $ttl ) > 0 ? absint( $ttl ) : self::DEFAULT_TTL;
    }

    /**
     * Get cache statistics.
     *
     * @return array Cache stats.
     */
    public static function get_stats() {
        global $wpdb;

        $geocode_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::PREFIX . 'geocode_%'
            )
        );

        $distance_count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::PREFIX . 'distance_%'
            )
        );

        return array(
            'geocode_entries'  => absint( $geocode_count ),
            'distance_entries' => absint( $distance_count ),
            'total_entries'    => absint( $geocode_count ) + absint( $distance_count ),
            'ttl_days'         => round( self::get_ttl() / DAY_IN_SECONDS, 1 ),
        );
    }
}
