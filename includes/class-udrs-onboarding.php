<?php
/**
 * Onboarding Class
 *
 * Handles first-time setup wizard and tutorials for new users.
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UDRS Onboarding Class.
 */
class UDRS_Onboarding {

    /**
     * Option key for tracking onboarding status.
     *
     * @var string
     */
    const ONBOARDING_OPTION = 'udrs_onboarding_completed';

    /**
     * Option key for tracking dismissed notices.
     *
     * @var string
     */
    const DISMISSED_OPTION = 'udrs_onboarding_dismissed';

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_notices', array( $this, 'show_welcome_notice' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_onboarding_assets' ) );
        add_action( 'wp_ajax_udrs_dismiss_onboarding', array( $this, 'ajax_dismiss_onboarding' ) );
        add_action( 'wp_ajax_udrs_complete_onboarding', array( $this, 'ajax_complete_onboarding' ) );
        add_action( 'admin_footer', array( $this, 'render_setup_wizard_modal' ) );
    }

    /**
     * Check if onboarding should be shown.
     *
     * @return bool
     */
    public function should_show_onboarding() {
        // Don't show if already completed or dismissed.
        if ( get_option( self::ONBOARDING_OPTION ) || get_option( self::DISMISSED_OPTION ) ) {
            return false;
        }

        // Only show to users who can manage WooCommerce.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return false;
        }

        return true;
    }

    /**
     * Show welcome notice on admin pages.
     */
    public function show_welcome_notice() {
        if ( ! $this->should_show_onboarding() ) {
            return;
        }

        // Only show on relevant pages.
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        // Per WordPress.org Guideline 11: Only show admin notices on plugin's OWN screens.
        // Do NOT show on dashboard, plugins page, or general WooCommerce pages.
        $show_on = array(
            'toplevel_page_unstoppable-studio',
            'options-studio_page_udrs-settings',
        );

        // Only show on UDRS or Unstoppable Studio pages - NOT general WooCommerce or dashboard.
        $is_relevant = in_array( $screen->id, $show_on, true )
            || strpos( $screen->id, 'udrs' ) !== false
            || strpos( $screen->id, 'unstoppable' ) !== false;

        if ( ! $is_relevant ) {
            return;
        }

        ?>
        <div class="notice notice-info is-dismissible udrs-welcome-notice" data-notice="welcome">
            <div style="display: flex; align-items: flex-start; padding: 10px 0;">
                <div style="margin-right: 15px;">
                    <span class="dashicons dashicons-location-alt" style="font-size: 40px; width: 40px; height: 40px; color: #2271b1;"></span>
                </div>
                <div style="flex: 1;">
                    <h3 style="margin: 0 0 8px 0;">
                        <?php esc_html_e( 'Welcome to Unstoppable Distance Rate Shipping!', 'unstoppable-distance-rate-shipping' ); ?>
                    </h3>
                    <p style="margin: 0 0 12px 0; color: #50575e; font-size: 14px;">
                        <?php esc_html_e( 'Calculate shipping costs based on distance from your store. Let\'s get you set up in just a few minutes.', 'unstoppable-distance-rate-shipping' ); ?>
                    </p>
                    <p style="margin: 0;">
                        <button type="button" class="button button-primary udrs-start-wizard">
                            <span class="dashicons dashicons-welcome-learn-more" style="margin-top: 3px;"></span>
                            <?php esc_html_e( 'Start Setup Wizard', 'unstoppable-distance-rate-shipping' ); ?>
                        </button>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="button" style="margin-left: 8px;">
                            <?php esc_html_e( 'I\'ll Set It Up Myself', 'unstoppable-distance-rate-shipping' ); ?>
                        </a>
                        <button type="button" class="button-link udrs-dismiss-wizard" style="margin-left: 15px; color: #50575e;">
                            <?php esc_html_e( 'Dismiss', 'unstoppable-distance-rate-shipping' ); ?>
                        </button>
                    </p>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Enqueue onboarding assets.
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_onboarding_assets( $hook ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Enqueue on all admin pages for the welcome notice.
        wp_enqueue_style(
            'udrs-onboarding',
            UDRS_PLUGIN_URL . 'assets/css/onboarding.css',
            array(),
            UDRS_VERSION
        );

        wp_enqueue_script(
            'udrs-onboarding',
            UDRS_PLUGIN_URL . 'assets/js/onboarding.js',
            array( 'jquery' ),
            UDRS_VERSION,
            true
        );

        wp_localize_script( 'udrs-onboarding', 'udrs_onboarding', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'udrs_onboarding_nonce' ),
            'shipping_url' => admin_url( 'admin.php?page=wc-settings&tab=shipping' ),
            'zones_url' => admin_url( 'admin.php?page=wc-settings&tab=shipping&section=zones' ),
            'i18n' => array(
                'step' => __( 'Step', 'unstoppable-distance-rate-shipping' ),
                'of'   => __( 'of', 'unstoppable-distance-rate-shipping' ),
                'next' => __( 'Next', 'unstoppable-distance-rate-shipping' ),
                'prev' => __( 'Previous', 'unstoppable-distance-rate-shipping' ),
                'finish' => __( 'Go to Shipping Settings', 'unstoppable-distance-rate-shipping' ),
                'close' => __( 'Close', 'unstoppable-distance-rate-shipping' ),
            ),
        ) );
    }

    /**
     * Render the setup wizard modal.
     */
    public function render_setup_wizard_modal() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        ?>
        <div id="udrs-setup-wizard-modal" class="udrs-modal" style="display: none;">
            <div class="udrs-modal-overlay"></div>
            <div class="udrs-modal-container">
                <div class="udrs-modal-header">
                    <h2>
                        <span class="dashicons dashicons-location-alt"></span>
                        <?php esc_html_e( 'Distance Rate Shipping Setup Guide', 'unstoppable-distance-rate-shipping' ); ?>
                    </h2>
                    <button type="button" class="udrs-modal-close">&times;</button>
                </div>
                
                <div class="udrs-modal-progress">
                    <div class="udrs-progress-bar">
                        <div class="udrs-progress-fill" style="width: 20%;"></div>
                    </div>
                    <span class="udrs-progress-text"><?php esc_html_e( 'Step 1 of 5', 'unstoppable-distance-rate-shipping' ); ?></span>
                </div>

                <div class="udrs-modal-body">
                    <!-- Step 1: Understanding Shipping Zones -->
                    <div class="udrs-wizard-step active" data-step="1">
                        <div class="udrs-step-icon">
                            <span class="dashicons dashicons-admin-site-alt3"></span>
                        </div>
                        <h3><?php esc_html_e( 'Understanding Shipping Zones', 'unstoppable-distance-rate-shipping' ); ?></h3>
                        <div class="udrs-step-content">
                            <p><?php esc_html_e( 'WooCommerce uses "Shipping Zones" to determine which shipping methods are available to customers. This is the #1 thing that confuses new store owners!', 'unstoppable-distance-rate-shipping' ); ?></p>
                            
                            <div class="udrs-info-box">
                                <h4><span class="dashicons dashicons-lightbulb"></span> <?php esc_html_e( 'What is a Shipping Zone?', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                <p><?php esc_html_e( 'A shipping zone is a geographic region where you offer specific shipping options. For example:', 'unstoppable-distance-rate-shipping' ); ?></p>
                                <ul>
                                    <li><strong><?php esc_html_e( 'Local Zone:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( 'Your state/province - offer distance-based delivery', 'unstoppable-distance-rate-shipping' ); ?></li>
                                    <li><strong><?php esc_html_e( 'National Zone:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( 'Rest of your country - standard flat rates', 'unstoppable-distance-rate-shipping' ); ?></li>
                                    <li><strong><?php esc_html_e( 'International:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( 'Other countries - different rates or no shipping', 'unstoppable-distance-rate-shipping' ); ?></li>
                                </ul>
                            </div>

                            <div class="udrs-warning-box">
                                <h4><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Common Mistake', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                <p><?php esc_html_e( 'If customers don\'t see your shipping method at checkout, it\'s almost always because they\'re not in a zone where you\'ve added the method.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Creating a Shipping Zone -->
                    <div class="udrs-wizard-step" data-step="2">
                        <div class="udrs-step-icon">
                            <span class="dashicons dashicons-plus-alt2"></span>
                        </div>
                        <h3><?php esc_html_e( 'Creating Your First Zone', 'unstoppable-distance-rate-shipping' ); ?></h3>
                        <div class="udrs-step-content">
                            <p><?php esc_html_e( 'Let\'s create a zone for distance-based shipping:', 'unstoppable-distance-rate-shipping' ); ?></p>
                            
                            <ol class="udrs-steps-list">
                                <li>
                                    <strong><?php esc_html_e( 'Go to WooCommerce → Settings → Shipping', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'You\'ll see a list of your shipping zones (might be empty).', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Click "Add shipping zone"', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Give it a name like "Local Delivery" or "My State".', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Add Zone Regions', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Select states, countries, or ZIP/postal codes where this zone applies.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                            </ol>

                            <div class="udrs-tip-box">
                                <h4><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Pro Tip', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                <p><?php esc_html_e( 'For distance-based shipping, create a zone that covers the area you\'re willing to deliver to. You can use the max distance setting in the shipping method to further limit the range.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Adding the Distance Rate Method -->
                    <div class="udrs-wizard-step" data-step="3">
                        <div class="udrs-step-icon">
                            <span class="dashicons dashicons-location-alt"></span>
                        </div>
                        <h3><?php esc_html_e( 'Adding Distance Rate Shipping', 'unstoppable-distance-rate-shipping' ); ?></h3>
                        <div class="udrs-step-content">
                            <p><?php esc_html_e( 'Now add the distance rate method to your zone:', 'unstoppable-distance-rate-shipping' ); ?></p>
                            
                            <ol class="udrs-steps-list">
                                <li>
                                    <strong><?php esc_html_e( 'In your shipping zone, click "Add shipping method"', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Select "Unstoppable Distance Rate"', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Click Add and it will appear in the zone.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Click "Edit" on the shipping method', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'This opens the configuration modal.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                            </ol>

                            <div class="udrs-screenshot-placeholder">
                                <div class="udrs-screenshot-mock">
                                    <div class="mock-header"><?php esc_html_e( 'Shipping Zone: Local Delivery', 'unstoppable-distance-rate-shipping' ); ?></div>
                                    <div class="mock-row">
                                        <span class="mock-icon">📍</span>
                                        <span class="mock-name"><?php esc_html_e( 'Unstoppable Distance Rate', 'unstoppable-distance-rate-shipping' ); ?></span>
                                        <span class="mock-edit"><?php esc_html_e( 'Edit', 'unstoppable-distance-rate-shipping' ); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Configuring the Method -->
                    <div class="udrs-wizard-step" data-step="4">
                        <div class="udrs-step-icon">
                            <span class="dashicons dashicons-admin-generic"></span>
                        </div>
                        <h3><?php esc_html_e( 'Configuring Your Settings', 'unstoppable-distance-rate-shipping' ); ?></h3>
                        <div class="udrs-step-content">
                            <p><?php esc_html_e( 'The key settings you\'ll need to configure:', 'unstoppable-distance-rate-shipping' ); ?></p>
                            
                            <div class="udrs-config-grid">
                                <div class="udrs-config-item">
                                    <h4><span class="dashicons dashicons-store"></span> <?php esc_html_e( 'Origin Address', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                    <p><?php esc_html_e( 'Your store/warehouse address. Distance is calculated FROM here.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </div>
                                
                                <div class="udrs-config-item">
                                    <h4><span class="dashicons dashicons-dashboard"></span> <?php esc_html_e( 'Distance Provider', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                    <p><?php esc_html_e( 'OSRM is free and works great. Google Maps is optional.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </div>
                                
                                <div class="udrs-config-item">
                                    <h4><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e( 'Pricing Mode', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                    <p><?php esc_html_e( 'Flat rate, per-mile/km, or tiered pricing table.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </div>
                                
                                <div class="udrs-config-item">
                                    <h4><span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Distance Limits', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                    <p><?php esc_html_e( 'Set max delivery distance. Method hides if customer is too far.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </div>
                            </div>

                            <div class="udrs-info-box">
                                <h4><span class="dashicons dashicons-calculator"></span> <?php esc_html_e( 'Pricing Examples', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                <ul>
                                    <li><strong><?php esc_html_e( 'Flat Rate:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( '$10 delivery regardless of distance', 'unstoppable-distance-rate-shipping' ); ?></li>
                                    <li><strong><?php esc_html_e( 'Per Mile:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( '$5 base + $1.50 per mile', 'unstoppable-distance-rate-shipping' ); ?></li>
                                    <li><strong><?php esc_html_e( 'Tiered:', 'unstoppable-distance-rate-shipping' ); ?></strong> <?php esc_html_e( '0-5 mi = $6, 5-10 mi = $10, 10-20 mi = $15', 'unstoppable-distance-rate-shipping' ); ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Testing -->
                    <div class="udrs-wizard-step" data-step="5">
                        <div class="udrs-step-icon">
                            <span class="dashicons dashicons-yes-alt"></span>
                        </div>
                        <h3><?php esc_html_e( 'Test Your Setup', 'unstoppable-distance-rate-shipping' ); ?></h3>
                        <div class="udrs-step-content">
                            <p><?php esc_html_e( 'Before going live, always test your configuration:', 'unstoppable-distance-rate-shipping' ); ?></p>
                            
                            <ol class="udrs-steps-list">
                                <li>
                                    <strong><?php esc_html_e( 'Use the Built-in Test Tool', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Go to Options Studio → Distance Rate Shipping → Test Tool', 'unstoppable-distance-rate-shipping' ); ?></p>
                                    <p><?php esc_html_e( 'Enter your origin and a test destination to see the calculated distance and verify it\'s working.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Test at Checkout', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Add a product to cart and go to checkout. Enter an address in your delivery zone and verify the shipping rate appears.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                                <li>
                                    <strong><?php esc_html_e( 'Test Edge Cases', 'unstoppable-distance-rate-shipping' ); ?></strong>
                                    <p><?php esc_html_e( 'Try an address outside your zone or beyond max distance to ensure the method hides appropriately.', 'unstoppable-distance-rate-shipping' ); ?></p>
                                </li>
                            </ol>

                            <div class="udrs-success-box">
                                <h4><span class="dashicons dashicons-thumbs-up"></span> <?php esc_html_e( 'You\'re Ready!', 'unstoppable-distance-rate-shipping' ); ?></h4>
                                <p><?php esc_html_e( 'Click the button below to go to your shipping settings and set up your first distance-based shipping method.', 'unstoppable-distance-rate-shipping' ); ?></p>
                            </div>

                            <div class="udrs-help-links">
                                <p><strong><?php esc_html_e( 'Need Help?', 'unstoppable-distance-rate-shipping' ); ?></strong></p>
                                <ul>
                                    <li><a href="https://unstoppablesolutions.app/support" target="_blank"><?php esc_html_e( 'Contact Support', 'unstoppable-distance-rate-shipping' ); ?> →</a></li>
                                    <li><a href="<?php echo esc_url( admin_url( 'admin.php?page=udrs-settings&tab=logs' ) ); ?>"><?php esc_html_e( 'View Debug Logs', 'unstoppable-distance-rate-shipping' ); ?> →</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="udrs-modal-footer">
                    <button type="button" class="button udrs-wizard-prev" style="display: none;">
                        <span class="dashicons dashicons-arrow-left-alt2"></span>
                        <?php esc_html_e( 'Previous', 'unstoppable-distance-rate-shipping' ); ?>
                    </button>
                    <div class="udrs-modal-footer-right">
                        <button type="button" class="button button-primary udrs-wizard-next">
                            <?php esc_html_e( 'Next', 'unstoppable-distance-rate-shipping' ); ?>
                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                        </button>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="button button-primary udrs-wizard-finish" style="display: none;">
                            <?php esc_html_e( 'Go to Shipping Settings', 'unstoppable-distance-rate-shipping' ); ?>
                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * AJAX handler to dismiss onboarding.
     */
    public function ajax_dismiss_onboarding() {
        check_ajax_referer( 'udrs_onboarding_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        update_option( self::DISMISSED_OPTION, true );
        wp_send_json_success();
    }

    /**
     * AJAX handler to mark onboarding complete.
     */
    public function ajax_complete_onboarding() {
        check_ajax_referer( 'udrs_onboarding_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        update_option( self::ONBOARDING_OPTION, true );
        wp_send_json_success();
    }

    /**
     * Reset onboarding (for testing or re-showing).
     */
    public static function reset() {
        delete_option( self::ONBOARDING_OPTION );
        delete_option( self::DISMISSED_OPTION );
    }

    /**
     * Check if a user has completed onboarding.
     *
     * @return bool
     */
    public static function is_completed() {
        return (bool) get_option( self::ONBOARDING_OPTION );
    }
}
