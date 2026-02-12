<?php
/**
 * Plugin Name: UnionPay Gateway
 * Plugin URI: https://github.com/your-repo/unionpay-gateway
 * Description: WooCommerce payment gateway for UnionPay (银联支付). Accept payments from China UnionPay cards.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yoursite.com
 * Text Domain: unionpay-gateway
 * Domain Path: /languages
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package UnionPay_Gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'UNIONPAY_GATEWAY_VERSION', '1.0.0' );
define( 'UNIONPAY_GATEWAY_FILE', __FILE__ );
define( 'UNIONPAY_GATEWAY_PATH', plugin_dir_path( __FILE__ ) );
define( 'UNIONPAY_GATEWAY_URL', plugin_dir_url( __FILE__ ) );

/**
 * Main UnionPay Gateway Class
 */
final class UnionPay_Gateway_Plugin {

    /**
     * Single instance
     *
     * @var UnionPay_Gateway_Plugin
     */
    private static $instance = null;

    /**
     * Get single instance
     *
     * @return UnionPay_Gateway_Plugin
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->check_requirements();
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Check requirements
     */
    private function check_requirements() {
        // Check PHP version
        if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
            add_action( 'admin_notices', array( $this, 'php_version_notice' ) );
            return;
        }

        // Check OpenSSL extension
        if ( ! extension_loaded( 'openssl' ) ) {
            add_action( 'admin_notices', array( $this, 'openssl_notice' ) );
            return;
        }
    }

    /**
     * Load dependencies
     */
    private function load_dependencies() {
        require_once UNIONPAY_GATEWAY_PATH . 'includes/class-unionpay-constants.php';
        require_once UNIONPAY_GATEWAY_PATH . 'includes/class-unionpay-cert.php';
        require_once UNIONPAY_GATEWAY_PATH . 'includes/class-unionpay-sdk.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Check if WooCommerce is active
        add_action( 'plugins_loaded', array( $this, 'init_gateway' ), 11 );
        
        // Add settings link
        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'plugin_action_links' ) );
        
        // Load translations
        add_action( 'init', array( $this, 'load_textdomain' ) );
        
        // Declare HPOS compatibility
        add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

        // Register WooCommerce Blocks integration
        add_action( 'woocommerce_blocks_loaded', array( $this, 'init_blocks_support' ) );
    }

    /**
     * Initialize gateway when WooCommerce is loaded
     */
    public function init_gateway() {
        if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
            add_action( 'admin_notices', array( $this, 'woocommerce_notice' ) );
            return;
        }

        // Load gateway class
        require_once UNIONPAY_GATEWAY_PATH . 'includes/class-wc-gateway-unionpay.php';

        // Register gateway
        add_filter( 'woocommerce_payment_gateways', array( $this, 'add_gateway' ) );
    }

    /**
     * Initialize WooCommerce Blocks support
     */
    public function init_blocks_support() {
        if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
            return;
        }

        // Load blocks support class
        require_once UNIONPAY_GATEWAY_PATH . 'includes/class-wc-unionpay-blocks-support.php';

        // Register the payment method with WooCommerce Blocks
        add_action(
            'woocommerce_blocks_payment_method_type_registration',
            function( $payment_method_registry ) {
                $payment_method_registry->register( new WC_UnionPay_Blocks_Support() );
            }
        );
    }

    /**
     * Add gateway to WooCommerce
     *
     * @param array $gateways Payment gateways.
     * @return array
     */
    public function add_gateway( $gateways ) {
        $gateways[] = 'WC_Gateway_UnionPay';
        return $gateways;
    }

    /**
     * Add plugin action links
     *
     * @param array $links Plugin links.
     * @return array
     */
    public function plugin_action_links( $links ) {
        $settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=unionpay' );
        $plugin_links = array(
            '<a href="' . esc_url( $settings_url ) . '">' . __( 'Settings', 'unionpay-gateway' ) . '</a>',
        );
        return array_merge( $plugin_links, $links );
    }

    /**
     * Load plugin textdomain
     */
    public function load_textdomain() {
        load_plugin_textdomain( 'unionpay-gateway', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
    }

    /**
     * Declare HPOS (High-Performance Order Storage) compatibility
     */
    public function declare_hpos_compatibility() {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        }
    }

    /**
     * PHP version notice
     */
    public function php_version_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e( 'UnionPay Gateway', 'unionpay-gateway' ); ?></strong>: 
                <?php
                printf(
                    /* translators: %s: Required PHP version */
                    esc_html__( 'This plugin requires PHP %s or higher. Please upgrade your PHP version.', 'unionpay-gateway' ),
                    '7.4'
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     * OpenSSL notice
     */
    public function openssl_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e( 'UnionPay Gateway', 'unionpay-gateway' ); ?></strong>: 
                <?php esc_html_e( 'This plugin requires the OpenSSL PHP extension. Please enable it in your PHP configuration.', 'unionpay-gateway' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * WooCommerce notice
     */
    public function woocommerce_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e( 'UnionPay Gateway', 'unionpay-gateway' ); ?></strong>: 
                <?php esc_html_e( 'This plugin requires WooCommerce to be installed and active.', 'unionpay-gateway' ); ?>
            </p>
        </div>
        <?php
    }
}

/**
 * Initialize plugin
 *
 * @return UnionPay_Gateway_Plugin
 */
function unionpay_gateway() {
    return UnionPay_Gateway_Plugin::instance();
}

// Start the plugin
unionpay_gateway();

/**
 * Activation hook
 */
register_activation_hook( __FILE__, 'unionpay_gateway_activate' );

/**
 * Plugin activation
 */
function unionpay_gateway_activate() {
    // Check requirements
    if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            esc_html__( 'UnionPay Gateway requires PHP 7.4 or higher.', 'unionpay-gateway' ),
            'Plugin Activation Error',
            array( 'back_link' => true )
        );
    }

    if ( ! extension_loaded( 'openssl' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            esc_html__( 'UnionPay Gateway requires the OpenSSL PHP extension.', 'unionpay-gateway' ),
            'Plugin Activation Error',
            array( 'back_link' => true )
        );
    }

    // Create certificate directory
    $cert_dir = WP_CONTENT_DIR . '/unionpay-certs/';
    if ( ! file_exists( $cert_dir ) ) {
        wp_mkdir_p( $cert_dir );
        
        // Create .htaccess
        file_put_contents( $cert_dir . '.htaccess', "Order deny,allow\nDeny from all" );
        
        // Create index.php
        file_put_contents( $cert_dir . 'index.php', '<?php // Silence is golden.' );
    }

    // Clear any cached data
    delete_transient( 'unionpay_gateway_cache' );
}

/**
 * Deactivation hook
 */
register_deactivation_hook( __FILE__, 'unionpay_gateway_deactivate' );

/**
 * Plugin deactivation
 */
function unionpay_gateway_deactivate() {
    // Clear cached data
    delete_transient( 'unionpay_gateway_cache' );
}
