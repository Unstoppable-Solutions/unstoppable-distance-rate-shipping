<?php
/**
 * Pickup/Delivery Toggle Class
 *
 * Adds pickup vs delivery option to cart and checkout.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Pickup Delivery Class.
 */
class UDRS_Pickup_Delivery {

    /**
     * Constructor.
     */
    public function __construct() {
        // Only initialize if feature is enabled.
        if ( 'yes' !== get_option( 'udrs_enable_pickup_option', 'no' ) ) {
            return;
        }

        // Add pickup/delivery toggle before shipping methods.
        add_action( 'woocommerce_review_order_before_shipping', array( $this, 'render_pickup_delivery_toggle' ) );
        add_action( 'woocommerce_cart_totals_before_shipping', array( $this, 'render_pickup_delivery_toggle' ) );

        // Handle AJAX for switching between pickup and delivery.
        add_action( 'wp_ajax_udrs_set_fulfillment_method', array( $this, 'ajax_set_fulfillment_method' ) );
        add_action( 'wp_ajax_nopriv_udrs_set_fulfillment_method', array( $this, 'ajax_set_fulfillment_method' ) );

        // Filter shipping methods based on selection.
        add_filter( 'woocommerce_package_rates', array( $this, 'filter_shipping_methods' ), 100, 2 );

        // Add local pickup method when pickup is selected.
        add_filter( 'woocommerce_shipping_methods', array( $this, 'register_pickup_method' ) );

        // Enqueue scripts.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

        // Save to order.
        add_action( 'woocommerce_checkout_create_order', array( $this, 'save_to_order' ), 10, 2 );

        // Display on order details.
        add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'display_on_admin_order' ) );
        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_on_customer_order' ) );
        add_action( 'woocommerce_email_after_order_table', array( $this, 'display_in_email' ), 10, 4 );
    }

    /**
     * Get current fulfillment method from session.
     *
     * @return string 'delivery' or 'pickup'
     */
    public function get_fulfillment_method() {
        if ( ! WC()->session ) {
            return 'delivery';
        }
        return WC()->session->get( 'udrs_fulfillment_method', 'delivery' );
    }

    /**
     * Set fulfillment method in session.
     *
     * @param string $method 'delivery' or 'pickup'.
     */
    public function set_fulfillment_method( $method ) {
        if ( WC()->session ) {
            WC()->session->set( 'udrs_fulfillment_method', sanitize_key( $method ) );
        }
    }

    /**
     * Render the pickup/delivery toggle.
     */
    public function render_pickup_delivery_toggle() {
        static $rendered = false;
        if ( $rendered ) {
            return;
        }
        $rendered = true;

        $current_method = $this->get_fulfillment_method();
        $pickup_address = get_option( 'udrs_pickup_address', '' );
        $pickup_label = get_option( 'udrs_pickup_label', __( 'Local Pickup', 'unstoppable-distance-rate-shipping' ) );
        $delivery_label = get_option( 'udrs_delivery_label', __( 'Delivery', 'unstoppable-distance-rate-shipping' ) );

        ?>
        <tr class="udrs-fulfillment-toggle">
            <th><?php esc_html_e( 'Fulfillment Method', 'unstoppable-distance-rate-shipping' ); ?></th>
            <td>
                <div class="udrs-fulfillment-options">
                    <label class="udrs-fulfillment-option <?php echo 'pickup' === $current_method ? 'active' : ''; ?>">
                        <input type="radio"
                               name="udrs_fulfillment_method"
                               value="pickup"
                               <?php checked( 'pickup', $current_method ); ?>>
                        <span class="udrs-option-content">
                            <span class="udrs-option-icon">📍</span>
                            <span class="udrs-option-label"><?php echo esc_html( $pickup_label ); ?></span>
                            <span class="udrs-option-price"><?php esc_html_e( 'Free', 'unstoppable-distance-rate-shipping' ); ?></span>
                        </span>
                        <?php if ( $pickup_address ) : ?>
                            <span class="udrs-option-address"><?php echo esc_html( $pickup_address ); ?></span>
                        <?php endif; ?>
                    </label>

                    <label class="udrs-fulfillment-option <?php echo 'delivery' === $current_method ? 'active' : ''; ?>">
                        <input type="radio"
                               name="udrs_fulfillment_method"
                               value="delivery"
                               <?php checked( 'delivery', $current_method ); ?>>
                        <span class="udrs-option-content">
                            <span class="udrs-option-icon">🚚</span>
                            <span class="udrs-option-label"><?php echo esc_html( $delivery_label ); ?></span>
                            <span class="udrs-option-price udrs-delivery-price">
                                <?php esc_html_e( 'Calculated at checkout', 'unstoppable-distance-rate-shipping' ); ?>
                            </span>
                        </span>
                    </label>
                </div>
            </td>
        </tr>
        <?php
    }

    /**
     * AJAX handler for setting fulfillment method.
     */
    public function ajax_set_fulfillment_method() {
        check_ajax_referer( 'udrs_fulfillment_nonce', 'nonce' );

        $method = isset( $_POST['method'] ) ? sanitize_key( $_POST['method'] ) : 'delivery';

        if ( ! in_array( $method, array( 'pickup', 'delivery' ), true ) ) {
            $method = 'delivery';
        }

        $this->set_fulfillment_method( $method );

        // Clear shipping cache to recalculate.
        WC()->cart->calculate_shipping();
        WC()->cart->calculate_totals();

        wp_send_json_success( array(
            'method' => $method,
            'message' => sprintf(
                /* translators: %s: fulfillment method */
                __( 'Fulfillment method set to %s', 'unstoppable-distance-rate-shipping' ),
                $method
            ),
        ) );
    }

    /**
     * Filter shipping methods based on selected fulfillment method.
     *
     * @param array $rates   Shipping rates.
     * @param array $package Shipping package.
     * @return array Filtered rates.
     */
    public function filter_shipping_methods( $rates, $package ) {
        $fulfillment_method = $this->get_fulfillment_method();

        if ( 'pickup' === $fulfillment_method ) {
            // Only show local pickup methods.
            $pickup_rates = array();
            foreach ( $rates as $rate_id => $rate ) {
                if ( strpos( $rate_id, 'local_pickup' ) !== false ||
                     strpos( $rate_id, 'udrs_local_pickup' ) !== false ) {
                    $pickup_rates[ $rate_id ] = $rate;
                }
            }

            // If no pickup rate exists, create one.
            if ( empty( $pickup_rates ) ) {
                $pickup_rates['udrs_local_pickup:0'] = new WC_Shipping_Rate(
                    'udrs_local_pickup:0',
                    get_option( 'udrs_pickup_label', __( 'Local Pickup', 'unstoppable-distance-rate-shipping' ) ),
                    0,
                    array(),
                    'udrs_local_pickup'
                );
            }

            return $pickup_rates;
        } else {
            // For delivery, remove local pickup options (let distance rate show).
            foreach ( $rates as $rate_id => $rate ) {
                if ( strpos( $rate_id, 'udrs_local_pickup' ) !== false ) {
                    unset( $rates[ $rate_id ] );
                }
            }
            return $rates;
        }
    }

    /**
     * Register pickup shipping method.
     *
     * @param array $methods Shipping methods.
     * @return array Modified methods.
     */
    public function register_pickup_method( $methods ) {
        // We use the built-in local_pickup or create rates dynamically.
        return $methods;
    }

    /**
     * Enqueue frontend scripts.
     */
    public function enqueue_scripts() {
        if ( ! is_cart() && ! is_checkout() ) {
            return;
        }

        wp_enqueue_style(
            'udrs-fulfillment',
            UDRS_PLUGIN_URL . 'assets/css/fulfillment.css',
            array(),
            UDRS_VERSION
        );

        wp_enqueue_script(
            'udrs-fulfillment',
            UDRS_PLUGIN_URL . 'assets/js/fulfillment.js',
            array( 'jquery', 'wc-cart' ),
            UDRS_VERSION,
            true
        );

        wp_localize_script( 'udrs-fulfillment', 'udrs_fulfillment', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'udrs_fulfillment_nonce' ),
        ) );
    }

    /**
     * Save fulfillment method to order.
     *
     * @param WC_Order $order Order object.
     * @param array    $data  Posted data.
     */
    public function save_to_order( $order, $data ) {
        $method = $this->get_fulfillment_method();
        $order->update_meta_data( '_udrs_fulfillment_method', $method );

        if ( 'pickup' === $method ) {
            $order->update_meta_data( '_udrs_pickup_address', get_option( 'udrs_pickup_address', '' ) );
        }
    }

    /**
     * Display fulfillment method on admin order page.
     *
     * @param WC_Order $order Order object.
     */
    public function display_on_admin_order( $order ) {
        $method = $order->get_meta( '_udrs_fulfillment_method' );

        if ( ! $method ) {
            return;
        }

        $label = 'pickup' === $method
            ? __( 'Local Pickup', 'unstoppable-distance-rate-shipping' )
            : __( 'Delivery', 'unstoppable-distance-rate-shipping' );

        ?>
        <p class="form-field form-field-wide">
            <strong><?php esc_html_e( 'Fulfillment Method:', 'unstoppable-distance-rate-shipping' ); ?></strong>
            <?php echo esc_html( $label ); ?>
            <?php if ( 'pickup' === $method ) : ?>
                <br><small><?php echo esc_html( $order->get_meta( '_udrs_pickup_address' ) ); ?></small>
            <?php endif; ?>
        </p>
        <?php
    }

    /**
     * Display fulfillment method on customer order details.
     *
     * @param WC_Order $order Order object.
     */
    public function display_on_customer_order( $order ) {
        $method = $order->get_meta( '_udrs_fulfillment_method' );

        if ( ! $method ) {
            return;
        }

        $label = 'pickup' === $method
            ? __( 'Local Pickup', 'unstoppable-distance-rate-shipping' )
            : __( 'Delivery', 'unstoppable-distance-rate-shipping' );

        ?>
        <section class="udrs-fulfillment-details">
            <h2><?php esc_html_e( 'Fulfillment Details', 'unstoppable-distance-rate-shipping' ); ?></h2>
            <p><strong><?php esc_html_e( 'Method:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php echo esc_html( $label ); ?></p>
            <?php if ( 'pickup' === $method ) : ?>
                <p><strong><?php esc_html_e( 'Pickup Location:', 'unstoppable-distance-rate-shipping' ); ?></strong><br>
                <?php echo esc_html( $order->get_meta( '_udrs_pickup_address' ) ); ?></p>
            <?php endif; ?>
        </section>
        <?php
    }

    /**
     * Display fulfillment method in emails.
     *
     * @param WC_Order $order         Order object.
     * @param bool     $sent_to_admin Whether sent to admin.
     * @param bool     $plain_text    Whether plain text.
     * @param WC_Email $email         Email object.
     */
    public function display_in_email( $order, $sent_to_admin, $plain_text, $email = null ) {
        $method = $order->get_meta( '_udrs_fulfillment_method' );

        if ( ! $method ) {
            return;
        }

        $label = 'pickup' === $method
            ? __( 'Local Pickup', 'unstoppable-distance-rate-shipping' )
            : __( 'Delivery', 'unstoppable-distance-rate-shipping' );

        if ( $plain_text ) {
            echo "\n" . esc_html__( 'Fulfillment Method:', 'unstoppable-distance-rate-shipping' ) . ' ' . esc_html( $label );
            if ( 'pickup' === $method ) {
                echo "\n" . esc_html__( 'Pickup Location:', 'unstoppable-distance-rate-shipping' ) . ' ' . esc_html( $order->get_meta( '_udrs_pickup_address' ) );
            }
            echo "\n";
        } else {
            ?>
            <div style="margin-bottom: 20px;">
                <h3><?php esc_html_e( 'Fulfillment Method', 'unstoppable-distance-rate-shipping' ); ?></h3>
                <p><strong><?php echo esc_html( $label ); ?></strong></p>
                <?php if ( 'pickup' === $method ) : ?>
                    <p><?php esc_html_e( 'Pickup Location:', 'unstoppable-distance-rate-shipping' ); ?><br>
                    <?php echo esc_html( $order->get_meta( '_udrs_pickup_address' ) ); ?></p>
                <?php endif; ?>
            </div>
            <?php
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
                'title' => __( 'Pickup Option', 'unstoppable-distance-rate-shipping' ),
                'type'  => 'title',
                'id'    => 'udrs_pickup_section',
            ),
            array(
                'title'   => __( 'Enable Pickup Option', 'unstoppable-distance-rate-shipping' ),
                'desc'    => __( 'Allow customers to choose between pickup and delivery', 'unstoppable-distance-rate-shipping' ),
                'id'      => 'udrs_enable_pickup_option',
                'default' => 'no',
                'type'    => 'checkbox',
            ),
            array(
                'title'    => __( 'Pickup Label', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Label shown for pickup option', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_pickup_label',
                'default'  => __( 'Local Pickup', 'unstoppable-distance-rate-shipping' ),
                'type'     => 'text',
                'desc_tip' => true,
            ),
            array(
                'title'    => __( 'Delivery Label', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Label shown for delivery option', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_delivery_label',
                'default'  => __( 'Delivery', 'unstoppable-distance-rate-shipping' ),
                'type'     => 'text',
                'desc_tip' => true,
            ),
            array(
                'title'    => __( 'Pickup Address', 'unstoppable-distance-rate-shipping' ),
                'desc'     => __( 'Address shown to customers for pickup location', 'unstoppable-distance-rate-shipping' ),
                'id'       => 'udrs_pickup_address',
                'default'  => '',
                'type'     => 'textarea',
                'desc_tip' => true,
                'css'      => 'height: 60px;',
            ),
            array(
                'type' => 'sectionend',
                'id'   => 'udrs_pickup_section',
            ),
        );
    }
}
