<?php
/**
 * Logger Class
 *
 * Handles logging for debugging purposes.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Logger Class.
 */
class UDRS_Logger {

    /**
     * Log source identifier.
     *
     * @var string
     */
    const LOG_SOURCE = 'udrs-distance-rate';

    /**
     * Maximum log entries to keep.
     *
     * @var int
     */
    const MAX_ENTRIES = 100;

    /**
     * Log a message.
     *
     * @param string $message Message to log.
     * @param string $level   Log level (debug, info, warning, error).
     * @param array  $context Additional context data.
     */
    public static function log( $message, $level = 'info', $context = array() ) {
        // Check if debug mode is enabled.
        if ( ! self::is_debug_enabled() ) {
            return;
        }

        // Use WooCommerce logger if available.
        if ( function_exists( 'wc_get_logger' ) ) {
            $logger = wc_get_logger();

            $full_message = $message;
            if ( ! empty( $context ) ) {
                $full_message .= ' | Context: ' . wp_json_encode( $context );
            }

            $logger->log( $level, $full_message, array( 'source' => self::LOG_SOURCE ) );
        }

        // Also store in options for admin display.
        self::store_log_entry( $message, $level, $context );
    }

    /**
     * Store log entry in options for admin display.
     *
     * @param string $message Message.
     * @param string $level   Level.
     * @param array  $context Context.
     */
    private static function store_log_entry( $message, $level, $context ) {
        $entries = get_option( 'udrs_log_entries', array() );

        if ( ! is_array( $entries ) ) {
            $entries = array();
        }

        // Add new entry at the beginning.
        array_unshift( $entries, array(
            'time'    => current_time( 'mysql' ),
            'level'   => $level,
            'message' => $message,
            'context' => $context,
        ) );

        // Keep only the last MAX_ENTRIES.
        $entries = array_slice( $entries, 0, self::MAX_ENTRIES );

        update_option( 'udrs_log_entries', $entries, false );
    }

    /**
     * Get recent log entries.
     *
     * @param int $count Number of entries to retrieve.
     * @return array Log entries.
     */
    public static function get_entries( $count = 20 ) {
        $entries = get_option( 'udrs_log_entries', array() );

        if ( ! is_array( $entries ) ) {
            return array();
        }

        return array_slice( $entries, 0, $count );
    }

    /**
     * Clear all log entries.
     *
     * @return bool True if cleared.
     */
    public static function clear() {
        return delete_option( 'udrs_log_entries' );
    }

    /**
     * Check if debug mode is enabled.
     *
     * @return bool True if debug is enabled.
     */
    public static function is_debug_enabled() {
        return 'yes' === get_option( 'udrs_debug_mode', 'no' );
    }

    /**
     * Log API request.
     *
     * @param string $provider Provider name.
     * @param string $url      Request URL (without sensitive data).
     * @param array  $params   Request parameters (sanitized).
     */
    public static function log_api_request( $provider, $url, $params = array() ) {
        // Remove sensitive data like API keys.
        $safe_params = $params;
        if ( isset( $safe_params['key'] ) ) {
            $safe_params['key'] = '***REDACTED***';
        }

        self::log(
            sprintf( 'API Request to %s', $provider ),
            'debug',
            array(
                'url'    => $url,
                'params' => $safe_params,
            )
        );
    }

    /**
     * Log API response.
     *
     * @param string $provider Provider name.
     * @param mixed  $response Response data.
     * @param bool   $success  Whether request was successful.
     */
    public static function log_api_response( $provider, $response, $success = true ) {
        $level = $success ? 'debug' : 'error';

        self::log(
            sprintf( 'API Response from %s: %s', $provider, $success ? 'Success' : 'Failed' ),
            $level,
            array( 'response' => $response )
        );
    }

    /**
     * Log distance calculation.
     *
     * @param float  $distance      Distance value.
     * @param string $unit          Distance unit.
     * @param float  $cost          Calculated cost.
     * @param array  $cost_breakdown Cost breakdown details.
     */
    public static function log_calculation( $distance, $unit, $cost, $cost_breakdown = array() ) {
        self::log(
            sprintf( 'Distance Calculation: %.2f %s = $%.2f', $distance, $unit, $cost ),
            'info',
            $cost_breakdown
        );
    }

    /**
     * Get log level badge HTML.
     *
     * @param string $level Log level.
     * @return string HTML badge.
     */
    public static function get_level_badge( $level ) {
        $colors = array(
            'debug'   => '#6c757d',
            'info'    => '#0d6efd',
            'warning' => '#ffc107',
            'error'   => '#dc3545',
        );

        $color = isset( $colors[ $level ] ) ? $colors[ $level ] : '#6c757d';
        $text_color = 'warning' === $level ? '#000' : '#fff';

        return sprintf(
            '<span style="background: %s; color: %s; padding: 2px 8px; border-radius: 3px; font-size: 11px; text-transform: uppercase;">%s</span>',
            esc_attr( $color ),
            esc_attr( $text_color ),
            esc_html( $level )
        );
    }
}
