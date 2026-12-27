<?php
/**
 * Admin Class
 *
 * Handles admin pages and settings.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Admin Class.
 */
class UDRS_Admin {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 20 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
        add_action( 'admin_init', array( $this, 'save_settings' ) );
        add_action( 'admin_init', array( $this, 'save_fulfillment_settings' ) );
    }

    /**
     * Add admin menu.
     */
    public function add_admin_menu() {
        add_submenu_page(
            'unstoppable-studio',
            __( 'Distance Rate Shipping', 'unstoppable-distance-rate-shipping' ),
            __( 'Distance Shipping', 'unstoppable-distance-rate-shipping' ),
            'manage_woocommerce',
            'udrs-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Enqueue admin scripts and styles.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_scripts( $hook ) {
        if ( strpos( $hook, 'udrs-settings' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'udrs-admin',
            UDRS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            UDRS_VERSION
        );

        wp_enqueue_script(
            'udrs-admin',
            UDRS_PLUGIN_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            UDRS_VERSION,
            true
        );

        wp_localize_script( 'udrs-admin', 'udrs_admin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'udrs_admin_nonce' ),
            'i18n'     => array(
                'testing'      => __( 'Testing...', 'unstoppable-distance-rate-shipping' ),
                'test_success' => __( 'Connection successful!', 'unstoppable-distance-rate-shipping' ),
                'test_failed'  => __( 'Connection failed', 'unstoppable-distance-rate-shipping' ),
                'calculating'  => __( 'Calculating...', 'unstoppable-distance-rate-shipping' ),
                'clear_cache'  => __( 'Are you sure you want to clear the cache?', 'unstoppable-distance-rate-shipping' ),
            ),
        ) );
    }

    /**
     * Get current tab.
     *
     * @return string Current tab.
     */
    private function get_current_tab() {
        return isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard';
    }

    /**
     * Get available tabs.
     *
     * @return array Tabs array.
     */
    private function get_tabs() {
        return array(
            'dashboard' => array(
                'label' => __( 'Dashboard', 'unstoppable-distance-rate-shipping' ),
                'icon'  => 'dashicons-dashboard',
            ),
            'settings' => array(
                'label' => __( 'Settings', 'unstoppable-distance-rate-shipping' ),
                'icon'  => 'dashicons-admin-generic',
            ),
            'fulfillment' => array(
                'label' => __( 'Fulfillment', 'unstoppable-distance-rate-shipping' ),
                'icon'  => 'dashicons-car',
            ),
            'test' => array(
                'label' => __( 'Test Tool', 'unstoppable-distance-rate-shipping' ),
                'icon'  => 'dashicons-location-alt',
            ),
            'logs' => array(
                'label' => __( 'Logs', 'unstoppable-distance-rate-shipping' ),
                'icon'  => 'dashicons-list-view',
            ),
        );
    }

    /**
     * Render settings page.
     */
    public function render_settings_page() {
        $current_tab = $this->get_current_tab();
        $tabs = $this->get_tabs();
        ?>
        <div class="wrap udrs-wrap">
            <h1>
                <span class="dashicons dashicons-location" style="font-size: 28px; width: 28px; height: 28px; margin-right: 10px; color: #f0b849;"></span>
                <?php esc_html_e( 'Distance Rate Shipping', 'unstoppable-distance-rate-shipping' ); ?>
            </h1>

            <nav class="udrs-tabs-nav">
                <?php foreach ( $tabs as $tab_id => $tab ) :
                    $url = admin_url( 'admin.php?page=udrs-settings&tab=' . $tab_id );
                    $is_active = $current_tab === $tab_id;
                ?>
                    <a href="<?php echo esc_url( $url ); ?>"
                       class="udrs-tab-link <?php echo $is_active ? 'active' : ''; ?>">
                        <span class="dashicons <?php echo esc_attr( $tab['icon'] ); ?>"></span>
                        <?php echo esc_html( $tab['label'] ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="udrs-tab-content">
                <?php
                switch ( $current_tab ) {
                    case 'settings':
                        $this->render_settings_tab();
                        break;
                    case 'fulfillment':
                        $this->render_fulfillment_tab();
                        break;
                    case 'test':
                        $this->render_test_tab();
                        break;
                    case 'logs':
                        $this->render_logs_tab();
                        break;
                    case 'dashboard':
                    default:
                        $this->render_dashboard_tab();
                        break;
                }
                ?>
            </div>

            <div class="udrs-footer">
                <p>
                    <?php
                    printf(
                        /* translators: %s: Version number */
                        esc_html__( 'Unstoppable Distance Rate Shipping v%s', 'unstoppable-distance-rate-shipping' ),
                        UDRS_VERSION
                    );
                    ?>
                    |
                    <a href="https://unstoppablesolutions.app" target="_blank"><?php esc_html_e( 'Unstoppable Solutions', 'unstoppable-distance-rate-shipping' ); ?></a>
                    |
                    <a href="https://unstoppablesolutions.app/support" target="_blank"><?php esc_html_e( 'Support', 'unstoppable-distance-rate-shipping' ); ?></a>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render dashboard tab.
     */
    private function render_dashboard_tab() {
        $cache_stats = UDRS_Cache::get_stats();
        ?>
        <div class="udrs-dashboard">
            <div class="udrs-cards">
                <div class="udrs-card">
                    <h3>
                        <span class="dashicons dashicons-info-outline"></span>
                        <?php esc_html_e( 'Quick Start', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <ol>
                        <li><?php esc_html_e( 'Go to WooCommerce → Settings → Shipping', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><?php esc_html_e( 'Add a shipping zone or edit an existing one', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><?php esc_html_e( 'Click "Add shipping method" and select "Unstoppable Distance Rate"', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><?php esc_html_e( 'Configure your origin address and pricing', 'unstoppable-distance-rate-shipping' ); ?></li>
                    </ol>
                    <p>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="button button-primary">
                            <?php esc_html_e( 'Go to Shipping Settings', 'unstoppable-distance-rate-shipping' ); ?>
                        </a>
                    </p>
                </div>

                <div class="udrs-card">
                    <h3>
                        <span class="dashicons dashicons-chart-bar"></span>
                        <?php esc_html_e( 'Cache Statistics', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <table class="udrs-stats-table">
                        <tr>
                            <td><?php esc_html_e( 'Geocode Entries', 'unstoppable-distance-rate-shipping' ); ?></td>
                            <td><strong><?php echo esc_html( $cache_stats['geocode_entries'] ); ?></strong></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e( 'Distance Entries', 'unstoppable-distance-rate-shipping' ); ?></td>
                            <td><strong><?php echo esc_html( $cache_stats['distance_entries'] ); ?></strong></td>
                        </tr>
                        <tr>
                            <td><?php esc_html_e( 'Cache Duration', 'unstoppable-distance-rate-shipping' ); ?></td>
                            <td><strong><?php echo esc_html( $cache_stats['ttl_days'] ); ?> <?php esc_html_e( 'days', 'unstoppable-distance-rate-shipping' ); ?></strong></td>
                        </tr>
                    </table>
                    <p style="margin-top: 15px;">
                        <button type="button" class="button" id="udrs-clear-cache">
                            <?php esc_html_e( 'Clear Cache', 'unstoppable-distance-rate-shipping' ); ?>
                        </button>
                    </p>
                </div>

                <div class="udrs-card">
                    <h3>
                        <span class="dashicons dashicons-admin-plugins"></span>
                        <?php esc_html_e( 'Features', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <ul class="udrs-feature-list">
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Free OSRM provider - no API key needed', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Optional Google Maps support', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Flexible pricing modes', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Tiered distance rates', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Built-in caching', 'unstoppable-distance-rate-shipping' ); ?></li>
                        <li><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Free shipping threshold', 'unstoppable-distance-rate-shipping' ); ?></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render settings tab.
     */
    private function render_settings_tab() {
        $debug_mode = get_option( 'udrs_debug_mode', 'no' );
        $cache_ttl = get_option( 'udrs_cache_ttl', 604800 );
        $google_api_key = get_option( 'udrs_google_api_key', '' );
        ?>
        <div class="udrs-settings">
            <form method="post" action="">
                <?php wp_nonce_field( 'udrs_save_settings', 'udrs_settings_nonce' ); ?>

                <div class="udrs-card">
                    <h3><?php esc_html_e( 'Global Settings', 'unstoppable-distance-rate-shipping' ); ?></h3>
                    <p class="description"><?php esc_html_e( 'These settings apply to all shipping method instances.', 'unstoppable-distance-rate-shipping' ); ?></p>

                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="udrs_google_api_key"><?php esc_html_e( 'Google API Key', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="text" id="udrs_google_api_key" name="udrs_google_api_key"
                                       value="<?php echo esc_attr( $google_api_key ); ?>" class="regular-text">
                                <button type="button" class="button" id="udrs-test-google-api"><?php esc_html_e( 'Test API Key', 'unstoppable-distance-rate-shipping' ); ?></button>
                                <span id="udrs-api-test-result"></span>
                                <p class="description">
                                    <?php esc_html_e( 'Optional. Only required if you want to use Google Maps instead of OSRM.', 'unstoppable-distance-rate-shipping' ); ?>
                                    <a href="https://developers.google.com/maps/documentation/distance-matrix/get-api-key" target="_blank"><?php esc_html_e( 'Get API Key', 'unstoppable-distance-rate-shipping' ); ?></a>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_cache_ttl"><?php esc_html_e( 'Cache Duration', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <select id="udrs_cache_ttl" name="udrs_cache_ttl">
                                    <option value="86400" <?php selected( $cache_ttl, 86400 ); ?>><?php esc_html_e( '1 Day', 'unstoppable-distance-rate-shipping' ); ?></option>
                                    <option value="259200" <?php selected( $cache_ttl, 259200 ); ?>><?php esc_html_e( '3 Days', 'unstoppable-distance-rate-shipping' ); ?></option>
                                    <option value="604800" <?php selected( $cache_ttl, 604800 ); ?>><?php esc_html_e( '7 Days (Recommended)', 'unstoppable-distance-rate-shipping' ); ?></option>
                                    <option value="1209600" <?php selected( $cache_ttl, 1209600 ); ?>><?php esc_html_e( '14 Days', 'unstoppable-distance-rate-shipping' ); ?></option>
                                    <option value="2592000" <?php selected( $cache_ttl, 2592000 ); ?>><?php esc_html_e( '30 Days', 'unstoppable-distance-rate-shipping' ); ?></option>
                                </select>
                                <p class="description"><?php esc_html_e( 'How long to cache geocoding and distance results.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Debug Mode', 'unstoppable-distance-rate-shipping' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="udrs_debug_mode" value="yes" <?php checked( $debug_mode, 'yes' ); ?>>
                                    <?php esc_html_e( 'Enable debug logging', 'unstoppable-distance-rate-shipping' ); ?>
                                </label>
                                <p class="description"><?php esc_html_e( 'Logs API requests and calculations. View logs in the Logs tab.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'unstoppable-distance-rate-shipping' ); ?></button>
                </p>
            </form>

            <div class="udrs-card" style="margin-top: 20px;">
                <h3><?php esc_html_e( 'Configure Shipping Methods', 'unstoppable-distance-rate-shipping' ); ?></h3>
                <p><?php esc_html_e( 'Distance rate shipping methods are configured per shipping zone in WooCommerce settings.', 'unstoppable-distance-rate-shipping' ); ?></p>
                <p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="button">
                        <?php esc_html_e( 'Go to WooCommerce Shipping Settings', 'unstoppable-distance-rate-shipping' ); ?>
                    </a>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render fulfillment tab.
     */
    private function render_fulfillment_tab() {
        ?>
        <div class="udrs-fulfillment-settings">
            <form method="post" action="">
                <?php wp_nonce_field( 'udrs_save_fulfillment', 'udrs_fulfillment_nonce' ); ?>

                <!-- Pickup Options -->
                <div class="udrs-card">
                    <h3>
                        <span class="dashicons dashicons-store"></span>
                        <?php esc_html_e( 'Pickup Option', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <p class="description"><?php esc_html_e( 'Allow customers to choose between pickup and delivery at checkout.', 'unstoppable-distance-rate-shipping' ); ?></p>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Enable Pickup Option', 'unstoppable-distance-rate-shipping' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="udrs_enable_pickup_option" value="yes" <?php checked( get_option( 'udrs_enable_pickup_option', 'no' ), 'yes' ); ?>>
                                    <?php esc_html_e( 'Allow customers to choose between pickup and delivery', 'unstoppable-distance-rate-shipping' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_pickup_label"><?php esc_html_e( 'Pickup Label', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="text" id="udrs_pickup_label" name="udrs_pickup_label" class="regular-text"
                                       value="<?php echo esc_attr( get_option( 'udrs_pickup_label', __( 'Local Pickup', 'unstoppable-distance-rate-shipping' ) ) ); ?>">
                                <p class="description"><?php esc_html_e( 'Label shown for the pickup option', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_delivery_label"><?php esc_html_e( 'Delivery Label', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="text" id="udrs_delivery_label" name="udrs_delivery_label" class="regular-text"
                                       value="<?php echo esc_attr( get_option( 'udrs_delivery_label', __( 'Delivery', 'unstoppable-distance-rate-shipping' ) ) ); ?>">
                                <p class="description"><?php esc_html_e( 'Label shown for the delivery option', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_pickup_address"><?php esc_html_e( 'Pickup Address', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <textarea id="udrs_pickup_address" name="udrs_pickup_address" class="large-text" rows="3"><?php echo esc_textarea( get_option( 'udrs_pickup_address', '' ) ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Address shown to customers for the pickup location', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Delivery Date Picker -->
                <div class="udrs-card" style="margin-top: 20px;">
                    <h3>
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <?php esc_html_e( 'Delivery Date Picker', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <p class="description"><?php esc_html_e( 'Allow customers to select a preferred delivery date.', 'unstoppable-distance-rate-shipping' ); ?></p>

                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Enable Date Picker', 'unstoppable-distance-rate-shipping' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="udrs_enable_delivery_date" value="yes" <?php checked( get_option( 'udrs_enable_delivery_date', 'no' ), 'yes' ); ?>>
                                    <?php esc_html_e( 'Allow customers to select a delivery date', 'unstoppable-distance-rate-shipping' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Require Date Selection', 'unstoppable-distance-rate-shipping' ); ?></th>
                            <td>
                                <label>
                                    <input type="checkbox" name="udrs_delivery_date_required" value="yes" <?php checked( get_option( 'udrs_delivery_date_required', 'no' ), 'yes' ); ?>>
                                    <?php esc_html_e( 'Make delivery date selection mandatory', 'unstoppable-distance-rate-shipping' ); ?>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_delivery_date_label"><?php esc_html_e( 'Date Picker Label', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="text" id="udrs_delivery_date_label" name="udrs_delivery_date_label" class="regular-text"
                                       value="<?php echo esc_attr( get_option( 'udrs_delivery_date_label', __( 'Select Delivery Date', 'unstoppable-distance-rate-shipping' ) ) ); ?>">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_lead_time_days"><?php esc_html_e( 'Lead Time (Days)', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="number" id="udrs_lead_time_days" name="udrs_lead_time_days" class="small-text"
                                       value="<?php echo esc_attr( get_option( 'udrs_lead_time_days', 1 ) ); ?>" min="0" max="30">
                                <p class="description"><?php esc_html_e( 'Minimum days before first available delivery date', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_max_advance_days"><?php esc_html_e( 'Max Advance Booking (Days)', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <input type="number" id="udrs_max_advance_days" name="udrs_max_advance_days" class="small-text"
                                       value="<?php echo esc_attr( get_option( 'udrs_max_advance_days', 30 ) ); ?>" min="1" max="365">
                                <p class="description"><?php esc_html_e( 'Maximum days ahead customers can schedule delivery', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e( 'Blocked Days', 'unstoppable-distance-rate-shipping' ); ?></th>
                            <td>
                                <?php
                                $blocked_days = get_option( 'udrs_blocked_days', array( '0' ) );
                                if ( ! is_array( $blocked_days ) ) {
                                    $blocked_days = array();
                                }
                                $days = array(
                                    '0' => __( 'Sunday', 'unstoppable-distance-rate-shipping' ),
                                    '1' => __( 'Monday', 'unstoppable-distance-rate-shipping' ),
                                    '2' => __( 'Tuesday', 'unstoppable-distance-rate-shipping' ),
                                    '3' => __( 'Wednesday', 'unstoppable-distance-rate-shipping' ),
                                    '4' => __( 'Thursday', 'unstoppable-distance-rate-shipping' ),
                                    '5' => __( 'Friday', 'unstoppable-distance-rate-shipping' ),
                                    '6' => __( 'Saturday', 'unstoppable-distance-rate-shipping' ),
                                );
                                foreach ( $days as $value => $label ) :
                                ?>
                                    <label style="display: inline-block; margin-right: 15px;">
                                        <input type="checkbox" name="udrs_blocked_days[]" value="<?php echo esc_attr( $value ); ?>" <?php checked( in_array( $value, $blocked_days, true ) || in_array( (int) $value, $blocked_days, true ) ); ?>>
                                        <?php echo esc_html( $label ); ?>
                                    </label>
                                <?php endforeach; ?>
                                <p class="description"><?php esc_html_e( 'Days when delivery is not available', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="udrs_blocked_dates"><?php esc_html_e( 'Blocked Dates', 'unstoppable-distance-rate-shipping' ); ?></label>
                            </th>
                            <td>
                                <textarea id="udrs_blocked_dates" name="udrs_blocked_dates" class="large-text" rows="4" placeholder="2026-12-25&#10;2026-12-31&#10;2027-01-01"><?php echo esc_textarea( get_option( 'udrs_blocked_dates', '' ) ); ?></textarea>
                                <p class="description"><?php esc_html_e( 'Specific dates when delivery is not available. One date per line in YYYY-MM-DD format.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <p class="submit">
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Save Fulfillment Settings', 'unstoppable-distance-rate-shipping' ); ?></button>
                </p>
            </form>
        </div>
        <?php
    }

    /**
     * Render test tab.
     */
    private function render_test_tab() {
        $countries = WC()->countries->get_countries();
        ?>
        <div class="udrs-test">
            <div class="udrs-card">
                <h3>
                    <span class="dashicons dashicons-location-alt"></span>
                    <?php esc_html_e( 'Test Distance Calculation', 'unstoppable-distance-rate-shipping' ); ?>
                </h3>
                <p class="description"><?php esc_html_e( 'Enter addresses to test distance calculation and see pricing breakdown.', 'unstoppable-distance-rate-shipping' ); ?></p>

                <div class="udrs-test-form">
                    <div class="udrs-test-column">
                        <h4><?php esc_html_e( 'Origin Address', 'unstoppable-distance-rate-shipping' ); ?></h4>
                        <p>
                            <label><?php esc_html_e( 'Street Address', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_origin_address" class="regular-text" placeholder="123 Main St">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'City', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_origin_city" class="regular-text" placeholder="New York">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'State', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_origin_state" class="regular-text" placeholder="NY">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Postal Code', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_origin_postcode" class="regular-text" placeholder="10001">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Country', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <select id="test_origin_country">
                                <?php foreach ( $countries as $code => $name ) : ?>
                                    <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, 'US' ); ?>><?php echo esc_html( $name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    </div>

                    <div class="udrs-test-column">
                        <h4><?php esc_html_e( 'Destination Address', 'unstoppable-distance-rate-shipping' ); ?></h4>
                        <p>
                            <label><?php esc_html_e( 'Street Address', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_dest_address" class="regular-text" placeholder="456 Oak Ave">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'City', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_dest_city" class="regular-text" placeholder="Boston">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'State', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_dest_state" class="regular-text" placeholder="MA">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Postal Code', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <input type="text" id="test_dest_postcode" class="regular-text" placeholder="02101">
                        </p>
                        <p>
                            <label><?php esc_html_e( 'Country', 'unstoppable-distance-rate-shipping' ); ?></label>
                            <select id="test_dest_country">
                                <?php foreach ( $countries as $code => $name ) : ?>
                                    <option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, 'US' ); ?>><?php echo esc_html( $name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    </div>
                </div>

                <div class="udrs-test-options">
                    <p>
                        <label><?php esc_html_e( 'Provider', 'unstoppable-distance-rate-shipping' ); ?></label>
                        <select id="test_provider">
                            <option value="osrm"><?php esc_html_e( 'OSRM (Free)', 'unstoppable-distance-rate-shipping' ); ?></option>
                            <option value="google"><?php esc_html_e( 'Google Maps', 'unstoppable-distance-rate-shipping' ); ?></option>
                        </select>
                    </p>
                    <p>
                        <label><?php esc_html_e( 'Unit', 'unstoppable-distance-rate-shipping' ); ?></label>
                        <select id="test_unit">
                            <option value="miles"><?php esc_html_e( 'Miles', 'unstoppable-distance-rate-shipping' ); ?></option>
                            <option value="km"><?php esc_html_e( 'Kilometers', 'unstoppable-distance-rate-shipping' ); ?></option>
                        </select>
                    </p>
                </div>

                <p>
                    <button type="button" class="button button-primary button-hero" id="udrs-run-test">
                        <span class="dashicons dashicons-controls-play"></span>
                        <?php esc_html_e( 'Calculate Distance', 'unstoppable-distance-rate-shipping' ); ?>
                    </button>
                </p>

                <div id="udrs-test-results" style="display: none;">
                    <h4><?php esc_html_e( 'Results', 'unstoppable-distance-rate-shipping' ); ?></h4>
                    <div id="udrs-test-results-content"></div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render logs tab.
     */
    private function render_logs_tab() {
        $entries = UDRS_Logger::get_entries( 50 );
        ?>
        <div class="udrs-logs">
            <div class="udrs-card">
                <h3>
                    <span class="dashicons dashicons-list-view"></span>
                    <?php esc_html_e( 'Debug Logs', 'unstoppable-distance-rate-shipping' ); ?>
                </h3>

                <?php if ( ! UDRS_Logger::is_debug_enabled() ) : ?>
                    <div class="notice notice-warning inline">
                        <p>
                            <?php esc_html_e( 'Debug mode is disabled. Enable it in Settings to capture logs.', 'unstoppable-distance-rate-shipping' ); ?>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=udrs-settings&tab=settings' ) ); ?>"><?php esc_html_e( 'Enable Debug Mode', 'unstoppable-distance-rate-shipping' ); ?></a>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ( empty( $entries ) ) : ?>
                    <p><?php esc_html_e( 'No log entries yet.', 'unstoppable-distance-rate-shipping' ); ?></p>
                <?php else : ?>
                    <p>
                        <button type="button" class="button" id="udrs-clear-logs"><?php esc_html_e( 'Clear Logs', 'unstoppable-distance-rate-shipping' ); ?></button>
                    </p>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th style="width: 150px;"><?php esc_html_e( 'Time', 'unstoppable-distance-rate-shipping' ); ?></th>
                                <th style="width: 80px;"><?php esc_html_e( 'Level', 'unstoppable-distance-rate-shipping' ); ?></th>
                                <th><?php esc_html_e( 'Message', 'unstoppable-distance-rate-shipping' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $entries as $entry ) : ?>
                                <tr>
                                    <td><?php echo esc_html( $entry['time'] ); ?></td>
                                    <td><?php echo UDRS_Logger::get_level_badge( $entry['level'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                                    <td>
                                        <?php echo esc_html( $entry['message'] ); ?>
                                        <?php if ( ! empty( $entry['context'] ) ) : ?>
                                            <details>
                                                <summary><?php esc_html_e( 'Details', 'unstoppable-distance-rate-shipping' ); ?></summary>
                                                <pre style="font-size: 11px; background: #f5f5f5; padding: 10px; margin: 5px 0; overflow: auto;"><?php echo esc_html( wp_json_encode( $entry['context'], JSON_PRETTY_PRINT ) ); ?></pre>
                                            </details>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Save settings.
     */
    public function save_settings() {
        if ( ! isset( $_POST['udrs_settings_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['udrs_settings_nonce'] ) ), 'udrs_save_settings' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Save Google API Key.
        if ( isset( $_POST['udrs_google_api_key'] ) ) {
            update_option( 'udrs_google_api_key', sanitize_text_field( wp_unslash( $_POST['udrs_google_api_key'] ) ) );
        }

        // Save Cache TTL.
        if ( isset( $_POST['udrs_cache_ttl'] ) ) {
            update_option( 'udrs_cache_ttl', absint( $_POST['udrs_cache_ttl'] ) );
        }

        // Save Debug Mode.
        $debug_mode = isset( $_POST['udrs_debug_mode'] ) ? 'yes' : 'no';
        update_option( 'udrs_debug_mode', $debug_mode );

        add_action( 'admin_notices', function() {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Settings saved successfully!', 'unstoppable-distance-rate-shipping' ); ?></p>
            </div>
            <?php
        } );
    }

    /**
     * Save fulfillment settings.
     */
    public function save_fulfillment_settings() {
        if ( ! isset( $_POST['udrs_fulfillment_nonce'] ) ) {
            return;
        }

        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['udrs_fulfillment_nonce'] ) ), 'udrs_save_fulfillment' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Pickup Option Settings.
        $enable_pickup = isset( $_POST['udrs_enable_pickup_option'] ) ? 'yes' : 'no';
        update_option( 'udrs_enable_pickup_option', $enable_pickup );

        if ( isset( $_POST['udrs_pickup_label'] ) ) {
            update_option( 'udrs_pickup_label', sanitize_text_field( wp_unslash( $_POST['udrs_pickup_label'] ) ) );
        }

        if ( isset( $_POST['udrs_delivery_label'] ) ) {
            update_option( 'udrs_delivery_label', sanitize_text_field( wp_unslash( $_POST['udrs_delivery_label'] ) ) );
        }

        if ( isset( $_POST['udrs_pickup_address'] ) ) {
            update_option( 'udrs_pickup_address', sanitize_textarea_field( wp_unslash( $_POST['udrs_pickup_address'] ) ) );
        }

        // Delivery Date Settings.
        $enable_date = isset( $_POST['udrs_enable_delivery_date'] ) ? 'yes' : 'no';
        update_option( 'udrs_enable_delivery_date', $enable_date );

        $date_required = isset( $_POST['udrs_delivery_date_required'] ) ? 'yes' : 'no';
        update_option( 'udrs_delivery_date_required', $date_required );

        if ( isset( $_POST['udrs_delivery_date_label'] ) ) {
            update_option( 'udrs_delivery_date_label', sanitize_text_field( wp_unslash( $_POST['udrs_delivery_date_label'] ) ) );
        }

        if ( isset( $_POST['udrs_lead_time_days'] ) ) {
            update_option( 'udrs_lead_time_days', absint( $_POST['udrs_lead_time_days'] ) );
        }

        if ( isset( $_POST['udrs_max_advance_days'] ) ) {
            update_option( 'udrs_max_advance_days', absint( $_POST['udrs_max_advance_days'] ) );
        }

        // Handle blocked days (array of weekdays).
        $blocked_days = isset( $_POST['udrs_blocked_days'] ) && is_array( $_POST['udrs_blocked_days'] )
            ? array_map( 'sanitize_text_field', wp_unslash( $_POST['udrs_blocked_days'] ) )
            : array();
        update_option( 'udrs_blocked_days', $blocked_days );

        if ( isset( $_POST['udrs_blocked_dates'] ) ) {
            update_option( 'udrs_blocked_dates', sanitize_textarea_field( wp_unslash( $_POST['udrs_blocked_dates'] ) ) );
        }

        add_action( 'admin_notices', function() {
            ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Fulfillment settings saved successfully!', 'unstoppable-distance-rate-shipping' ); ?></p>
            </div>
            <?php
        } );
    }
}
