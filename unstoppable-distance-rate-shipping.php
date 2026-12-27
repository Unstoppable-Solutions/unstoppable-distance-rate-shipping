<?php
/**
 * Plugin Name: Unstoppable Distance Rate Shipping for WooCommerce
 * Plugin URI: https://unstoppablesolutions.app
 * Description: Calculate shipping costs based on distance from your store to the customer. Supports OSRM (free, no API key) and Google Maps. Features tiered pricing, caching, and easy configuration.
 * Version: 1.2.0
 * Author: Unstoppable Solutions
 * Author URI: https://unstoppablesolutions.app
 * Text Domain: unstoppable-distance-rate-shipping
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.7
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.4
 * Requires Plugins: woocommerce
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Unstoppable_Distance_Rate_Shipping
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants.
define( 'UDRS_VERSION', '1.2.0' );
define( 'UDRS_PLUGIN_FILE', __FILE__ );
define( 'UDRS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'UDRS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'UDRS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'UDRS_PLUGIN_SLUG', 'unstoppable-distance-rate-shipping' );
define( 'UDRS_OPTION_PREFIX', 'udrs' );

/*
 * ============================================================================
 * UNSTOPPABLE OPTIONS STUDIO - SHARED SHELL SYSTEM
 * ============================================================================
 * 
 * This code creates the "Options Studio" parent menu that all Unstoppable Solutions
 * plugins share. Each plugin includes this same code block - the first plugin
 * to load creates the shell, others just add their submenus.
 * ============================================================================
 */

if ( ! function_exists( 'unstoppable_options_studio_init' ) ) {
    /**
     * Initialize the Options Studio shell menu.
     * This function is shared across all Unstoppable Solutions plugins.
     * Only the first plugin to load will create the parent menu.
     */
    function unstoppable_options_studio_init() {
        add_action( 'admin_menu', 'unstoppable_options_studio_create_menu', 9 );
        add_action( 'admin_enqueue_scripts', 'unstoppable_options_studio_menu_icon_css' );
        add_action( 'admin_bar_menu', 'unstoppable_options_studio_admin_bar', 100 );
        add_action( 'wp_enqueue_scripts', 'unstoppable_options_studio_admin_bar_css' );
        add_action( 'admin_enqueue_scripts', 'unstoppable_options_studio_admin_bar_css' );
    }

    /**
     * Create the Options Studio parent menu.
     */
    function unstoppable_options_studio_create_menu() {
        // Check if WooCommerce is active.
        if ( ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        // Check if parent menu already exists (another Unstoppable plugin may have created it).
        global $menu;
        foreach ( $menu as $item ) {
            if ( isset( $item[2] ) && $item[2] === 'unstoppable-studio' ) {
                return; // Menu already exists.
            }
        }

        // Create the parent menu.
        add_menu_page(
            __( 'Options Studio', 'unstoppable-studio' ),
            __( 'Options Studio', 'unstoppable-studio' ),
            'manage_woocommerce',
            'unstoppable-studio',
            'unstoppable_options_studio_dashboard',
            'dashicons-screenoptions',
            56 // Position after WooCommerce.
        );

        // Add dashboard as first submenu (replaces the duplicate parent link).
        add_submenu_page(
            'unstoppable-studio',
            __( 'Dashboard', 'unstoppable-studio' ),
            __( 'Dashboard', 'unstoppable-studio' ),
            'manage_woocommerce',
            'unstoppable-studio',
            'unstoppable_options_studio_dashboard'
        );
    }

    /**
     * Options Studio Dashboard page.
     * Shows overview of all installed Unstoppable Solutions plugins.
     */
    function unstoppable_options_studio_dashboard() {
        $plugins = apply_filters( 'unstoppable_studio_registered_plugins', array() );
        ?>
        <div class="wrap unstoppable-studio-dashboard">
            <h1><?php esc_html_e( 'Options Studio', 'unstoppable-studio' ); ?></h1>
            <p class="description"><?php esc_html_e( 'Your suite of WooCommerce enhancement tools by Unstoppable Solutions.', 'unstoppable-studio' ); ?></p>
            
            <div class="unstoppable-studio-plugins" style="display: flex; flex-wrap: wrap; gap: 20px; margin-top: 20px;">
                <?php if ( empty( $plugins ) ) : ?>
                    <p><?php esc_html_e( 'No plugins registered yet.', 'unstoppable-studio' ); ?></p>
                <?php else : ?>
                    <?php foreach ( $plugins as $plugin ) : ?>
                        <div class="unstoppable-plugin-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; padding: 20px; width: 300px;">
                            <h3 style="margin-top: 0;"><?php echo esc_html( $plugin['name'] ); ?></h3>
                            <p style="color: #666;"><?php echo esc_html( $plugin['description'] ); ?></p>
                            <?php if ( ! empty( $plugin['menu_slug'] ) ) : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $plugin['menu_slug'] ) ); ?>" class="button button-primary">
                                    <?php esc_html_e( 'Open', 'unstoppable-studio' ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="unstoppable-studio-footer" style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #ccd0d4;">
                <p>
                    <a href="https://unstoppablesolutions.app" target="_blank"><?php esc_html_e( 'Visit Unstoppable Solutions', 'unstoppable-studio' ); ?></a> | 
                    <a href="https://unstoppablesolutions.app/support" target="_blank"><?php esc_html_e( 'Get Support', 'unstoppable-studio' ); ?></a>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Add custom styling for the sidebar menu icon (gold/yellow color).
     */
    function unstoppable_options_studio_menu_icon_css() {
        // Register a minimal handle to attach inline styles to.
        wp_register_style( 'unstoppable-studio-menu', false );
        wp_enqueue_style( 'unstoppable-studio-menu' );

        $css = '
            #adminmenu .toplevel_page_unstoppable-studio .wp-menu-image:before {
                color: #f0b849;
            }
            #adminmenu .toplevel_page_unstoppable-studio:hover .wp-menu-image:before,
            #adminmenu .toplevel_page_unstoppable-studio.current .wp-menu-image:before {
                color: #fff;
            }
        ';
        wp_add_inline_style( 'unstoppable-studio-menu', $css );
    }

    /**
     * Add Options Studio to WordPress admin bar.
     *
     * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
     */
    function unstoppable_options_studio_admin_bar( $wp_admin_bar ) {
        // Only show for users who can manage WooCommerce.
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        
        // Main Options Studio node.
        $wp_admin_bar->add_node( array(
            'id'    => 'unstoppable-studio',
            'title' => '<span class="ab-icon dashicons dashicons-screenoptions"></span>' . __( 'Options Studio', 'unstoppable-studio' ),
            'href'  => admin_url( 'admin.php?page=unstoppable-studio' ),
            'meta'  => array(
                'title' => __( 'Options Studio Dashboard', 'unstoppable-studio' ),
            ),
        ) );
        
        // Add registered plugins as sub-menu items.
        $plugins = apply_filters( 'unstoppable_studio_registered_plugins', array() );
        
        foreach ( $plugins as $plugin_id => $plugin ) {
            if ( ! empty( $plugin['menu_slug'] ) ) {
                $wp_admin_bar->add_node( array(
                    'id'     => 'unstoppable-studio-' . sanitize_key( $plugin_id ),
                    'parent' => 'unstoppable-studio',
                    'title'  => $plugin['name'],
                    'href'   => admin_url( 'admin.php?page=' . $plugin['menu_slug'] ),
                ) );
            }
        }
    }

    /**
     * Admin bar styles for Options Studio icon.
     */
    function unstoppable_options_studio_admin_bar_css() {
        if ( ! is_admin_bar_showing() ) {
            return;
        }

        // Register a minimal handle to attach inline styles to.
        wp_register_style( 'unstoppable-studio-adminbar', false );
        wp_enqueue_style( 'unstoppable-studio-adminbar' );

        $css = '
            #wpadminbar #wp-admin-bar-unstoppable-studio > .ab-item .ab-icon:before {
                content: "\f180";
                top: 2px;
            }
            #wpadminbar #wp-admin-bar-unstoppable-studio > .ab-item .ab-icon {
                margin-right: 6px;
            }
            #wpadminbar #wp-admin-bar-unstoppable-studio > .ab-item {
                color: #f0b849 !important;
            }
            #wpadminbar #wp-admin-bar-unstoppable-studio:hover > .ab-item {
                color: #fff !important;
                background: #32373c !important;
            }
        ';
        wp_add_inline_style( 'unstoppable-studio-adminbar', $css );
    }
}

// Initialize the Options Studio shell.
unstoppable_options_studio_init();

/*
 * ============================================================================
 * END SHARED SHELL SYSTEM
 * ============================================================================
 */

/**
 * Declare compatibility with WooCommerce features.
 *
 * HPOS (High-Performance Order Storage) and Cart/Checkout Blocks.
 */
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        // Declare HPOS compatibility.
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        // Declare Cart/Checkout Blocks compatibility.
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

/**
 * Main plugin class.
 */
final class Unstoppable_Distance_Rate_Shipping {

    /**
     * Single instance of the class.
     *
     * @var Unstoppable_Distance_Rate_Shipping
     */
    private static $instance = null;

    /**
     * Get single instance.
     *
     * @return Unstoppable_Distance_Rate_Shipping
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    private function __construct() {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required files.
     */
    private function includes() {
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-cache.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-logger.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-onboarding.php';
        require_once UDRS_PLUGIN_DIR . 'includes/geocoders/class-udrs-geocoder-nominatim.php';
        require_once UDRS_PLUGIN_DIR . 'includes/geocoders/class-udrs-geocoder-photon.php';
        require_once UDRS_PLUGIN_DIR . 'includes/geocoders/class-udrs-geocoder-google.php';
        require_once UDRS_PLUGIN_DIR . 'includes/providers/class-udrs-provider-osrm.php';
        require_once UDRS_PLUGIN_DIR . 'includes/providers/class-udrs-provider-google.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-distance-service.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-shipping-method.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-admin.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-ajax.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-pickup-delivery.php';
        require_once UDRS_PLUGIN_DIR . 'includes/class-udrs-delivery-calendar.php';
    }

    /**
     * Initialize hooks.
     */
    private function init_hooks() {
        add_action( 'init', array( $this, 'load_textdomain' ) );
        add_action( 'woocommerce_shipping_init', array( $this, 'init_shipping_method' ) );
        add_filter( 'woocommerce_shipping_methods', array( $this, 'register_shipping_method' ) );
        add_filter( 'unstoppable_studio_registered_plugins', array( $this, 'register_with_studio' ) );
        add_filter( 'plugin_action_links_' . UDRS_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );

        // Initialize admin and AJAX.
        if ( is_admin() ) {
            new UDRS_Admin();
            new UDRS_Ajax();
            new UDRS_Onboarding();
        }

        // Initialize frontend features (pickup/delivery toggle and calendar).
        add_action( 'wp_loaded', array( $this, 'init_frontend_features' ) );
    }

    /**
     * Initialize frontend features.
     */
    public function init_frontend_features() {
        // Only on frontend or AJAX requests.
        if ( is_admin() && ! wp_doing_ajax() ) {
            return;
        }

        new UDRS_Pickup_Delivery();
        new UDRS_Delivery_Calendar();
    }

    /**
     * Load plugin textdomain.
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'unstoppable-distance-rate-shipping',
            false,
            dirname( UDRS_PLUGIN_BASENAME ) . '/languages'
        );
    }

    /**
     * Initialize shipping method class.
     */
    public function init_shipping_method() {
        // Class is already included, just ensure it's available.
    }

    /**
     * Register shipping method with WooCommerce.
     *
     * @param array $methods Existing shipping methods.
     * @return array Modified shipping methods.
     */
    public function register_shipping_method( $methods ) {
        $methods['udrs_distance_rate'] = 'UDRS_Shipping_Method';
        return $methods;
    }

    /**
     * Register with Options Studio dashboard.
     *
     * @param array $plugins Registered plugins.
     * @return array Modified plugins array.
     */
    public function register_with_studio( $plugins ) {
        $plugins['udrs'] = array(
            'name'        => __( 'Distance Rate Shipping', 'unstoppable-distance-rate-shipping' ),
            'description' => __( 'Calculate shipping based on distance from store to customer.', 'unstoppable-distance-rate-shipping' ),
            'menu_slug'   => 'udrs-settings',
            'version'     => UDRS_VERSION,
        );
        return $plugins;
    }

    /**
     * Add plugin action links.
     *
     * @param array $links Existing links.
     * @return array Modified links.
     */
    public function plugin_action_links( $links ) {
        $plugin_links = array(
            '<a href="' . esc_url( admin_url( 'admin.php?page=udrs-settings' ) ) . '">' . esc_html__( 'Settings', 'unstoppable-distance-rate-shipping' ) . '</a>',
        );
        return array_merge( $plugin_links, $links );
    }
}

/**
 * Check if WooCommerce is active and initialize plugin.
 */
function udrs_init() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'udrs_woocommerce_missing_notice' );
        return;
    }
    Unstoppable_Distance_Rate_Shipping::get_instance();
}
add_action( 'plugins_loaded', 'udrs_init' );

/**
 * WooCommerce missing notice.
 */
function udrs_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p>
            <?php
            printf(
                /* translators: %s: WooCommerce link */
                esc_html__( 'Unstoppable Distance Rate Shipping requires %s to be installed and active.', 'unstoppable-distance-rate-shipping' ),
                '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>'
            );
            ?>
        </p>
    </div>
    <?php
}

/**
 * Activation hook.
 */
function udrs_activate() {
    if ( ! get_option( 'udrs_install_date' ) ) {
        update_option( 'udrs_install_date', time() );
    }
    update_option( 'udrs_version', UDRS_VERSION );
}
register_activation_hook( __FILE__, 'udrs_activate' );

/**
 * Deactivation hook.
 */
function udrs_deactivate() {
    // Clean up transients.
    global $wpdb;
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_udrs_%'" );
    $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_udrs_%'" );
}
register_deactivation_hook( __FILE__, 'udrs_deactivate' );
