<?php
/**
 * UnionPay Gateway Blocks Support
 * WooCommerce Blocks 支持
 *
 * @package UnionPay_Gateway
 */

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UnionPay Blocks Support Class
 *
 * Provides integration with WooCommerce Blocks checkout.
 */
final class WC_UnionPay_Blocks_Support extends AbstractPaymentMethodType {

    /**
     * Payment method name/id/slug.
     *
     * @var string
     */
    protected $name = 'unionpay';

    /**
     * Gateway instance.
     *
     * @var WC_Gateway_UnionPay
     */
    private $gateway;

    /**
     * Initialize the payment method type.
     */
    public function initialize() {
        $this->settings = get_option( 'woocommerce_unionpay_settings', array() );
        
        // Get gateway instance
        $gateways = WC()->payment_gateways->payment_gateways();
        if ( isset( $gateways['unionpay'] ) ) {
            $this->gateway = $gateways['unionpay'];
        }
    }

    /**
     * Returns if this payment method should be active.
     *
     * @return boolean
     */
    public function is_active() {
        return ! empty( $this->settings['enabled'] ) && 'yes' === $this->settings['enabled'];
    }

    /**
     * Returns an array of scripts/handles to be registered for this payment method.
     *
     * @return array
     */
    public function get_payment_method_script_handles() {
        $asset_path   = UNIONPAY_GATEWAY_PATH . 'assets/js/unionpay-blocks.asset.php';
        $version      = UNIONPAY_GATEWAY_VERSION;
        $dependencies = array();

        if ( file_exists( $asset_path ) ) {
            $asset        = require $asset_path;
            $version      = isset( $asset['version'] ) ? $asset['version'] : $version;
            $dependencies = isset( $asset['dependencies'] ) ? $asset['dependencies'] : $dependencies;
        }

        wp_register_script(
            'wc-unionpay-blocks',
            UNIONPAY_GATEWAY_URL . 'assets/js/unionpay-blocks.js',
            $dependencies,
            $version,
            true
        );

        // Set script translations if available
        if ( function_exists( 'wp_set_script_translations' ) ) {
            wp_set_script_translations( 'wc-unionpay-blocks', 'unionpay-gateway', UNIONPAY_GATEWAY_PATH . 'languages/' );
        }

        return array( 'wc-unionpay-blocks' );
    }

    /**
     * Returns an array of key=>value pairs of data made available to the payment methods script.
     *
     * @return array
     */
    public function get_payment_method_data() {
        return array(
            'title'       => $this->get_setting( 'title', __( 'UnionPay (银联支付)', 'unionpay-gateway' ) ),
            'description' => $this->get_setting( 'description', __( 'Pay securely with your UnionPay card.', 'unionpay-gateway' ) ),
            'icon'        => UNIONPAY_GATEWAY_URL . 'assets/images/unionpay-logo.svg',
            'supports'    => $this->get_supported_features(),
        );
    }

    /**
     * Returns an array of supported features.
     *
     * @return array
     */
    public function get_supported_features() {
        $gateway = $this->get_gateway();
        if ( $gateway ) {
            return array_filter( $gateway->supports, array( $this, 'is_valid_feature' ) );
        }
        return array( 'products' );
    }

    /**
     * Check if feature is valid.
     *
     * @param string $feature Feature name.
     * @return bool
     */
    private function is_valid_feature( $feature ) {
        return is_string( $feature );
    }

    /**
     * Get gateway instance.
     *
     * @return WC_Gateway_UnionPay|null
     */
    private function get_gateway() {
        if ( $this->gateway ) {
            return $this->gateway;
        }

        $gateways = WC()->payment_gateways->payment_gateways();
        if ( isset( $gateways['unionpay'] ) ) {
            $this->gateway = $gateways['unionpay'];
            return $this->gateway;
        }

        return null;
    }
}
