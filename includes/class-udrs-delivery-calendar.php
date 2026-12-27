<?php
/**
 * Delivery Calendar Class
 *
 * Adds delivery date picker to cart and checkout.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Delivery Calendar Class.
 */
class UDRS_Delivery_Calendar {

    /**
     * Constructor.
     */
    public function __construct() {
        // Only initialize if feature is enabled.
        if ( 'yes' !== get_option( 'udrs_enable_delivery_date', 'no' ) ) {
            return;
        }

        // Add date picker after shipping methods.
        add_action( 'woocommerce_review_order_after_shipping', array( $this, 'render_date_picker' ) );
        add_action( 'woocommerce_after_cart_totals', array( $this, 'render_date_picker_cart' ) );

        // Handle AJAX for setting delivery date.
        add_action( 'wp_ajax_udrs_set_delivery_date', array( $this, 'ajax_set_delivery_date' ) );
        add_action( 'wp_ajax_nopriv_udrs_set_delivery_date', array( $this, 'ajax_set_delivery_date' ) );
        add_action( 'wp_ajax_udrs_get_available_dates', array( $this, 'ajax_get_available_dates' ) );
        add_action( 'wp_ajax_nopriv_udrs_get_available_dates', array( $this, 'ajax_get_available_dates' ) );

        // Validate date on checkout.
        add_action( 'woocommerce_checkout_process', array( $this, 'validate_delivery_date' ) );

        // Save to order.
        add_action( 'woocommerce_checkout_create_order', array( $this, 'save_to_order' ), 10, 2 );

        // Enqueue scripts.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // Display on order details.
        add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'display_on_admin_order' ) );
        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_on_customer_order' ) );
        add_action( 'woocommerce_email_after_order_table', array( $this, 'display_in_email' ), 15, 4 );

        // Add column to orders list.
        add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_column' ) );
        add_action( 'manage_shop_order_posts_custom_column', array( $this, 'display_order_column' ), 10, 2 );

        // HPOS compatibility.
        add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_order_column' ) );
        add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'display_order_column_hpos' ), 10, 2 );
    }

    /**
     * Get delivery date from session.
     *
     * @return string|null Delivery date or null.
     */
    public function get_delivery_date() {
        if ( ! WC()->session ) {
            return null;
        }
        return WC()->session->get( 'udrs_delivery_date', null );
    }

    /**
     * Set delivery date in session.
     *
     * @param string $date Date in Y-m-d format.
     */
    public function set_delivery_date( $date ) {
        if ( WC()->session ) {
            WC()->session->set( 'udrs_delivery_date', sanitize_text_field( $date ) );
        }
    }

    /**
     * Get blocked weekdays (0 = Sunday, 6 = Saturday).
     *
     * @return array Array of blocked day numbers.
     */
    public function get_blocked_days() {
        $blocked = get_option( 'udrs_blocked_days', array() );
        if ( ! is_array( $blocked ) ) {
            $blocked = array_map( 'trim', explode( ',', $blocked ) );
        }
        return array_map( 'intval', $blocked );
    }

    /**
     * Get specific blocked dates.
     *
     * @return array Array of dates in Y-m-d format.
     */
    public function get_blocked_dates() {
        $blocked = get_option( 'udrs_blocked_dates', '' );
        if ( empty( $blocked ) ) {
            return array();
        }
        $dates = array_map( 'trim', explode( "\n", $blocked ) );
        return array_filter( $dates );
    }

    /**
     * Get minimum lead time in days.
     *
     * @return int Lead time days.
     */
    public function get_lead_time() {
        return absint( get_option( 'udrs_lead_time_days', 1 ) );
    }

    /**
     * Get maximum advance booking in days.
     *
     * @return int Max days ahead.
     */
    public function get_max_advance() {
        return absint( get_option( 'udrs_max_advance_days', 30 ) );
    }

    /**
     * Check if a date is available.
     *
     * @param string $date Date in Y-m-d format.
     * @return bool True if available.
     */
    public function is_date_available( $date ) {
        $timestamp = strtotime( $date );

        if ( ! $timestamp ) {
            return false;
        }

        // Check if in past.
        $today = strtotime( 'today' );
        if ( $timestamp < $today ) {
            return false;
        }

        // Check lead time.
        $min_date = strtotime( '+' . $this->get_lead_time() . ' days', $today );
        if ( $timestamp < $min_date ) {
            return false;
        }

        // Check max advance.
        $max_date = strtotime( '+' . $this->get_max_advance() . ' days', $today );
        if ( $timestamp > $max_date ) {
            return false;
        }

        // Check blocked weekdays.
        $day_of_week = (int) date( 'w', $timestamp );
        if ( in_array( $day_of_week, $this->get_blocked_days(), true ) ) {
            return false;
        }

        // Check specific blocked dates.
        if ( in_array( $date, $this->get_blocked_dates(), true ) ) {
            return false;
        }

        return true;
    }

    /**
     * Get first available date.
     *
     * @return string Date in Y-m-d format.
     */
    public function get_first_available_date() {
        $date = new DateTime();
        $date->modify( '+' . $this->get_lead_time() . ' days' );

        $max_attempts = 60;
        $attempts = 0;

        while ( ! $this->is_date_available( $date->format( 'Y-m-d' ) ) && $attempts < $max_attempts ) {
            $date->modify( '+1 day' );
            $attempts++;
        }

        return $date->format( 'Y-m-d' );
    }

    /**
     * Render date picker on checkout.
     */
    public function render_date_picker() {
        // Only show for delivery, not pickup.
        if ( class_exists( 'UDRS_Pickup_Delivery' ) ) {
            $pickup_delivery = new UDRS_Pickup_Delivery();
            if ( 'pickup' === $pickup_delivery->get_fulfillment_method() ) {
                return;
            }
        }

        $this->render_date_picker_html( 'checkout' );
    }

    /**
     * Render date picker on cart.
     */
    public function render_date_picker_cart() {
        // Only show for delivery, not pickup.
        if ( class_exists( 'UDRS_Pickup_Delivery' ) ) {
            $pickup_delivery = new UDRS_Pickup_Delivery();
            if ( 'pickup' === $pickup_delivery->get_fulfillment_method() ) {
                return;
            }
        }

        $this->render_date_picker_html( 'cart' );
    }

    /**
     * Render the date picker HTML.
     *
     * @param string $context 'cart' or 'checkout'.
     */
    private function render_date_picker_html( $context = 'checkout' ) {
        $selected_date = $this->get_delivery_date();
        $is_required = 'yes' === get_option( 'udrs_delivery_date_required', 'no' );
        $label = get_option( 'udrs_delivery_date_label', __( 'Select Delivery Date', 'unstoppable-distance-rate-shipping' ) );

        ?>
        <div class="udrs-delivery-date-wrapper" id="udrs-delivery-date-wrapper">
            <h3>
                <span class="udrs-calendar-icon">📅</span>
                <?php echo esc_html( $label ); ?>
                <?php if ( $is_required ) : ?>
                    <abbr class="required" title="<?php esc_attr_e( 'required', 'unstoppable-distance-rate-shipping' ); ?>">*</abbr>
                <?php endif; ?>
            </h3>

            <div class="udrs-calendar-container">
                <div class="udrs-calendar-nav">
                    <button type="button" class="udrs-cal-prev" aria-label="<?php esc_attr_e( 'Previous Month', 'unstoppable-distance-rate-shipping' ); ?>">‹</button>
                    <span class="udrs-cal-month-year"></span>
                    <button type="button" class="udrs-cal-next" aria-label="<?php esc_attr_e( 'Next Month', 'unstoppable-distance-rate-shipping' ); ?>">›</button>
                </div>

                <div class="udrs-calendar-grid">
                    <div class="udrs-cal-header">
                        <span><?php esc_html_e( 'Su', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'Mo', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'Tu', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'We', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'Th', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'Fr', 'unstoppable-distance-rate-shipping' ); ?></span>
                        <span><?php esc_html_e( 'Sa', 'unstoppable-distance-rate-shipping' ); ?></span>
                    </div>
                    <div class="udrs-cal-days"></div>
                </div>

                <input type="hidden"
                       name="udrs_delivery_date"
                       id="udrs_delivery_date"
                       value="<?php echo esc_attr( $selected_date ); ?>"
                       <?php echo $is_required ? 'required' : ''; ?>>

                <p class="udrs-selected-date">
                    <?php if ( $selected_date ) : ?>
                        <strong><?php esc_html_e( 'Selected:', 'unstoppable-distance-rate-shipping' ); ?></strong>
                        <span class="udrs-date-display"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $selected_date ) ) ); ?></span>
                    <?php else : ?>
                        <span class="udrs-date-display"><?php esc_html_e( 'Please select a delivery date', 'unstoppable-distance-rate-shipping' ); ?></span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler for setting delivery date.
     */
    public function ajax_set_delivery_date() {
        check_ajax_referer( 'udrs_calendar_nonce', 'nonce' );

        $date = isset( $_POST['date'] ) ? sanitize_text_field( $_POST['date'] ) : '';

        if ( empty( $date ) ) {
            wp_send_json_error( array( 'message' => __( 'No date provided.', 'unstoppable-distance-rate-shipping' ) ) );
        }

        if ( ! $this->is_date_available( $date ) ) {
            wp_send_json_error( array( 'message' => __( 'Selected date is not available.', 'unstoppable-distance-rate-shipping' ) ) );
        }

        $this->set_delivery_date( $date );

        wp_send_json_success( array(
            'date' => $date,
            'formatted' => date_i18n( get_option( 'date_format' ), strtotime( $date ) ),
            'message' => __( 'Delivery date set.', 'unstoppable-distance-rate-shipping' ),
        ) );
    }

    /**
     * AJAX handler for getting available dates.
     */
    public function ajax_get_available_dates() {
        check_ajax_referer( 'udrs_calendar_nonce', 'nonce' );

        $month = isset( $_POST['month'] ) ? absint( $_POST['month'] ) : (int) date( 'n' );
        $year = isset( $_POST['year'] ) ? absint( $_POST['year'] ) : (int) date( 'Y' );

        $available = array();
        $blocked = array();

        $days_in_month = cal_days_in_month( CAL_GREGORIAN, $month, $year );

        for ( $day = 1; $day <= $days_in_month; $day++ ) {
            $date = sprintf( '%04d-%02d-%02d', $year, $month, $day );
            if ( $this->is_date_available( $date ) ) {
                $available[] = $date;
            } else {
                $blocked[] = $date;
            }
        }

        wp_send_json_success( array(
            'available' => $available,
            'blocked'   => $blocked,
            'month'     => $month,
            'year'      => $year,
        ) );
    }

    /**
     * Validate delivery date on checkout.
     */
    public function validate_delivery_date() {
        // Skip validation for pickup.
        if ( class_exists( 'UDRS_Pickup_Delivery' ) ) {
            $pickup_delivery = new UDRS_Pickup_Delivery();
            if ( 'pickup' === $pickup_delivery->get_fulfillment_method() ) {
                return;
            }
        }

        $is_required = 'yes' === get_option( 'udrs_delivery_date_required', 'no' );
        $date = isset( $_POST['udrs_delivery_date'] ) ? sanitize_text_field( $_POST['udrs_delivery_date'] ) : '';

        if ( $is_required && empty( $date ) ) {
            wc_add_notice( __( 'Please select a delivery date.', 'unstoppable-distance-rate-shipping' ), 'error' );
            return;
        }

        if ( ! empty( $date ) && ! $this->is_date_available( $date ) ) {
            wc_add_notice( __( 'The selected delivery date is no longer available. Please choose another date.', 'unstoppable-distance-rate-shipping' ), 'error' );
        }
    }

    /**
     * Save delivery date to order.
     *
     * @param WC_Order $order Order object.
     * @param array    $data  Posted data.
     */
    public function save_to_order( $order, $data ) {
        // Get from POST or session.
        $date = isset( $_POST['udrs_delivery_date'] )
            ? sanitize_text_field( $_POST['udrs_delivery_date'] )
            : $this->get_delivery_date();

        if ( ! empty( $date ) ) {
            $order->update_meta_data( '_udrs_delivery_date', $date );
        }
    }

    /**
     * Enqueue frontend scripts.
     */
    public function enqueue_scripts() {
        if ( ! is_cart() && ! is_checkout() ) {
            return;
        }

        wp_enqueue_style(
            'udrs-calendar',
            UDRS_PLUGIN_URL . 'assets/css/calendar.css',
            array(),
            UDRS_VERSION
        );

        wp_enqueue_script(
            'udrs-calendar',
            UDRS_PLUGIN_URL . 'assets/js/calendar.js',
            array( 'jquery' ),
            UDRS_VERSION,
            true
        );

        wp_localize_script( 'udrs-calendar', 'udrs_calendar', array(
            'ajax_url'      => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'udrs_calendar_nonce' ),
            'blocked_days'  => $this->get_blocked_days(),
            'blocked_dates' => $this->get_blocked_dates(),
            'min_date'      => $this->get_first_available_date(),
            'max_date'      => date( 'Y-m-d', strtotime( '+' . $this->get_max_advance() . ' days' ) ),
            'lead_time'     => $this->get_lead_time(),
            'selected_date' => $this->get_delivery_date(),
            'date_format'   => get_option( 'date_format' ),
            'months'        => array(
                __( 'January', 'unstoppable-distance-rate-shipping' ),
                __( 'February', 'unstoppable-distance-rate-shipping' ),
                __( 'March', 'unstoppable-distance-rate-shipping' ),
                __( 'April', 'unstoppable-distance-rate-shipping' ),
                __( 'May', 'unstoppable-distance-rate-shipping' ),
                __( 'June', 'unstoppable-distance-rate-shipping' ),
                __( 'July', 'unstoppable-distance-rate-shipping' ),
                __( 'August', 'unstoppable-distance-rate-shipping' ),
                __( 'September', 'unstoppable-distance-rate-shipping' ),
                __( 'October', 'unstoppable-distance-rate-shipping' ),
                __( 'November', 'unstoppable-distance-rate-shipping' ),
                __( 'December', 'unstoppable-distance-rate-shipping' ),
            ),
            'i18n' => array(
                'selected' => __( 'Selected:', 'unstoppable-distance-rate-shipping' ),
                'please_select' => __( 'Please select a delivery date', 'unstoppable-distance-rate-shipping' ),
            ),
        ) );
    }

    /**
     * Display delivery date on admin order page.
     *
     * @param WC_Order $order Order object.
     */
    public function display_on_admin_order( $order ) {
        $date = $order->get_meta( '_udrs_delivery_date' );

        if ( ! $date ) {
            return;
        }

        ?>
        <p class="form-field form-field-wide">
            <strong><?php esc_html_e( 'Delivery Date:', 'unstoppable-distance-rate-shipping' ); ?></strong>
            <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?>
        </p>
        <?php
    }

    /**
     * Display delivery date on customer order details.
     *
     * @param WC_Order $order Order object.
     */
    public function display_on_customer_order( $order ) {
        $date = $order->get_meta( '_udrs_delivery_date' );

        if ( ! $date ) {
            return;
        }

        ?>
        <p><strong><?php esc_html_e( 'Delivery Date:', 'unstoppable-distance-rate-shipping' ); ?></strong>
        <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) ); ?></p>
        <?php
    }

    /**
     * Display delivery date in emails.
     *
     * @param WC_Order $order         Order object.
     * @param bool     $sent_to_admin Whether sent to admin.
     * @param bool     $plain_text    Whether plain text.
     * @param WC_Email $email         Email object.
     */
    public function display_in_email( $order, $sent_to_admin, $plain_text, $email = null ) {
        $date = $order->get_meta( '_udrs_delivery_date' );

        if ( ! $date ) {
            return;
        }

        $formatted_date = date_i18n( get_option( 'date_format' ), strtotime( $date ) );

        if ( $plain_text ) {
            echo "\n" . esc_html__( 'Delivery Date:', 'unstoppable-distance-rate-shipping' ) . ' ' . esc_html( $formatted_date ) . "\n";
        } else {
            ?>
            <p><strong><?php esc_html_e( 'Delivery Date:', 'unstoppable-distance-rate-shipping' ); ?></strong>
            <?php echo esc_html( $formatted_date ); ?></p>
            <?php
        }
    }

    /**
     * Add delivery date column to orders list.
     *
     * @param array $columns Columns array.
     * @return array Modified columns.
     */
    public function add_order_column( $columns ) {
        $new_columns = array();

        foreach ( $columns as $key => $value ) {
            $new_columns[ $key ] = $value;
            if ( 'order_date' === $key ) {
                $new_columns['udrs_delivery_date'] = __( 'Delivery Date', 'unstoppable-distance-rate-shipping' );
            }
        }

        return $new_columns;
    }

    /**
     * Display delivery date column value (legacy).
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function display_order_column( $column, $post_id ) {
        if ( 'udrs_delivery_date' !== $column ) {
            return;
        }

        $order = wc_get_order( $post_id );
        if ( ! $order ) {
            return;
        }

        $this->output_column_value( $order );
    }

    /**
     * Display delivery date column value (HPOS).
     *
     * @param string   $column Column name.
     * @param WC_Order $order  Order object.
     */
    public function display_order_column_hpos( $column, $order ) {
        if ( 'udrs_delivery_date' !== $column ) {
            return;
        }

        $this->output_column_value( $order );
    }

    /**
     * Output column value.
     *
     * @param WC_Order $order Order object.
     */
    private function output_column_value( $order ) {
        $date = $order->get_meta( '_udrs_delivery_date' );

        if ( $date ) {
            echo '<span class="udrs-delivery-date-badge">';
            echo esc_html( date_i18n( 'M j', strtotime( $date ) ) );
            echo '</span>';
        } else {
            echo '—';
        }
    }

    /**
     * Register admin settings.
     *
     * @return array Settings array.
     */
    public static function get_settings() {
        return array(
            array(
                'title' => __( 'Delivery Date', 'unstoppable-distance-rate-shipping' ),
                'type'  => 'title',
                'id'    => 'udrs_delivery_date_section',
            ),
            array(
                'title'   => __( 'Enable Delivery Date Picker', 'unstoppable-distance-rate-shipping' ),
                'desc'    => __( 'Allow customers to select a delivery date', 'unstoppable-distance-rate-shipping' ),
                'id'      => 'udrs_enable_delivery_date',
                'default' => 'no',
                'type'    => 'checkbox',
            ),
            array(
                'title'   => __( 'Require Delivery Date', 'unstoppable-distance-rate-shipping' ),
                'desc'    => __( 'Make delivery date selection mandatory', 'unstoppable-distance-rate-shipping' ),
                'id'      => 'udrs_delivery_date_required',
                'default' => 'no',
                'type'    => 'checkbox',
            ),
            array(
                'title'    => __( 'Date Picker Label', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Heading above the date picker', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_delivery_date_label',
                'default'  => __( 'Select Delivery Date', 'unstoppable-distance-rate-shipping' ),
                'type'     => 'text',
                'desc_tip' => true,
            ),
            array(
                'title'             => __( 'Lead Time (Days)', 'unstoppable-distance-rate-shipping' ),
                'desc'              => __( 'Minimum days before first available delivery date', 'unstoppable-distance-rate-shipping' ),
                'id'                => 'udrs_lead_time_days',
                'default'           => '1',
                'type'              => 'number',
                'custom_attributes' => array( 'min' => '0', 'max' => '30' ),
                'desc_tip'          => true,
            ),
            array(
                'title'             => __( 'Max Advance Booking (Days)', 'unstoppable-distance-rate-shipping' ),
                'desc'              => __( 'Maximum days ahead customers can schedule delivery', 'unstoppable-distance-rate-shipping' ),
                'id'                => 'udrs_max_advance_days',
                'default'           => '30',
                'type'              => 'number',
                'custom_attributes' => array( 'min' => '1', 'max' => '365' ),
                'desc_tip'          => true,
            ),
            array(
                'title'    => __( 'Blocked Days', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Days of the week when delivery is not available', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_blocked_days',
                'default'  => array( '0' ), // Sunday.
                'type'     => 'multiselect',
                'class'    => 'wc-enhanced-select',
                'options'  => array(
                    '0' => __( 'Sunday', 'unstoppable-distance-rate-shipping' ),
                    '1' => __( 'Monday', 'unstoppable-distance-rate-shipping' ),
                    '2' => __( 'Tuesday', 'unstoppable-distance-rate-shipping' ),
                    '3' => __( 'Wednesday', 'unstoppable-distance-rate-shipping' ),
                    '4' => __( 'Thursday', 'unstoppable-distance-rate-shipping' ),
                    '5' => __( 'Friday', 'unstoppable-distance-rate-shipping' ),
                    '6' => __( 'Saturday', 'unstoppable-distance-rate-shipping' ),
                ),
                'desc_tip' => true,
            ),
            array(
                'title'    => __( 'Blocked Dates', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Specific dates when delivery is not available. One date per line in YYYY-MM-DD format (e.g., 2026-12-25 for Christmas).', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_blocked_dates',
                'default'  => '',
                'type'     => 'textarea',
                'css'      => 'height: 100px;',
                'desc_tip' => true,
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'udrs_delivery_date_section',
            ),
        );
    }
}
