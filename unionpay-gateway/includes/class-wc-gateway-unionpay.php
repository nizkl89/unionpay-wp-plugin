<?php
/**
 * WooCommerce UnionPay Gateway
 * WooCommerce银联支付网关
 *
 * @package UnionPay_Gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WooCommerce UnionPay Gateway Class
 */
class WC_Gateway_UnionPay extends WC_Payment_Gateway {

    /**
     * SDK instance
     *
     * @var UnionPay_SDK
     */
    private $sdk;

    /**
     * Test mode
     *
     * @var bool
     */
    private $test_mode;

    /**
     * Debug mode
     *
     * @var bool
     */
    private $debug_mode;

    /**
     * Merchant ID
     *
     * @var string
     */
    private $merchant_id;

    /**
     * PFX certificate path
     *
     * @var string
     */
    private $pfx_path;

    /**
     * PFX certificate password
     *
     * @var string
     */
    private $pfx_password;

    /**
     * Custom front notify URL
     *
     * @var string
     */
    private $front_notify_url;

    /**
     * Custom back notify URL
     *
     * @var string
     */
    private $back_notify_url;

    /**
     * Constructor
     */
    public function __construct() {
        $this->id                 = 'unionpay';
        $this->icon               = UNIONPAY_GATEWAY_URL . 'assets/images/unionpay-logo.svg';
        $this->has_fields         = false;
        $this->method_title       = __( 'UnionPay Gateway', 'unionpay-gateway' );
        $this->method_description = __( 'Accept payments via UnionPay (银联支付). Customers will be redirected to UnionPay to complete payment.', 'unionpay-gateway' );

        // Supported features
        $this->supports = array(
            'products',
        );

        // Load settings
        $this->init_form_fields();
        $this->init_settings();

        // Get settings
        $this->enabled      = $this->get_option( 'enabled' );
        $this->title        = $this->get_option( 'title' );
        $this->description  = $this->get_option( 'description' );
        $this->test_mode    = 'yes' === $this->get_option( 'test_mode' );
        $this->debug_mode   = 'yes' === $this->get_option( 'debug_mode' );
        $this->merchant_id  = $this->get_option( 'merchant_id' );
        $this->pfx_password = $this->get_option( 'pfx_password' );

        // Get certificate path
        $this->pfx_path = $this->get_certificate_path();

        // Actions
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
        add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_certificate_upload' ) );
        
        // Callback handlers
        add_action( 'woocommerce_api_unionpay_front_notify', array( $this, 'handle_front_notify' ) );
        add_action( 'woocommerce_api_unionpay_back_notify', array( $this, 'handle_back_notify' ) );

        // Payment page
        add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );

        // Initialize SDK
        $this->init_sdk();
    }

    /**
     * Initialize SDK
     */
    private function init_sdk() {
        $this->sdk = new UnionPay_SDK( array(
            'test_mode'    => $this->test_mode,
            'merchant_id'  => $this->merchant_id,
            'pfx_path'     => $this->pfx_path,
            'pfx_password' => $this->pfx_password,
            'front_url'    => $this->get_front_notify_url(),
            'back_url'     => $this->get_back_notify_url(),
            'debug'        => $this->debug_mode,
        ) );
    }

    /**
     * Get default front notify URL
     *
     * @return string
     */
    public function get_default_front_notify_url() {
        return home_url( '/wc-api/unionpay_front_notify/' );
    }

    /**
     * Get default back notify URL
     *
     * @return string
     */
    public function get_default_back_notify_url() {
        return home_url( '/wc-api/unionpay_back_notify/' );
    }

    /**
     * Get front notify URL (custom or default)
     *
     * @return string
     */
    public function get_front_notify_url() {
        $custom_url = $this->get_option( 'front_notify_url' );
        if ( ! empty( $custom_url ) ) {
            return $custom_url;
        }
        return $this->get_default_front_notify_url();
    }

    /**
     * Get back notify URL (custom or default)
     *
     * @return string
     */
    public function get_back_notify_url() {
        $custom_url = $this->get_option( 'back_notify_url' );
        if ( ! empty( $custom_url ) ) {
            return $custom_url;
        }
        return $this->get_default_back_notify_url();
    }

    /**
     * Get certificate path
     *
     * @return string
     */
    private function get_certificate_path() {
        $saved_path = $this->get_option( 'pfx_path' );
        
        if ( ! empty( $saved_path ) && file_exists( $saved_path ) ) {
            return $saved_path;
        }

        // Default to test certificate
        return UNIONPAY_GATEWAY_PATH . 'certs/acp_test_sign.pfx';
    }

    /**
     * Initialize form fields
     */
    public function init_form_fields() {
        $this->form_fields = array(
            // General settings
            'enabled'      => array(
                'title'   => __( 'Enable/Disable', 'unionpay-gateway' ),
                'type'    => 'checkbox',
                'label'   => __( 'Enable UnionPay Gateway', 'unionpay-gateway' ),
                'default' => 'no',
            ),
            'title'        => array(
                'title'       => __( 'Title', 'unionpay-gateway' ),
                'type'        => 'text',
                'description' => __( 'Payment method title shown to customers at checkout.', 'unionpay-gateway' ),
                'default'     => __( 'UnionPay (银联支付)', 'unionpay-gateway' ),
                'desc_tip'    => true,
            ),
            'description'  => array(
                'title'       => __( 'Description', 'unionpay-gateway' ),
                'type'        => 'textarea',
                'description' => __( 'Payment method description shown to customers at checkout.', 'unionpay-gateway' ),
                'default'     => __( 'Pay securely with your UnionPay card. You will be redirected to UnionPay to complete your payment.', 'unionpay-gateway' ),
                'desc_tip'    => true,
            ),

            // API settings
            'api_settings' => array(
                'title'       => __( 'API Configuration', 'unionpay-gateway' ),
                'type'        => 'title',
                'description' => '',
            ),
            'test_mode'    => array(
                'title'       => __( 'Test Mode', 'unionpay-gateway' ),
                'type'        => 'checkbox',
                'label'       => __( 'Enable test mode (sandbox)', 'unionpay-gateway' ),
                'description' => __( 'Use UnionPay test environment. Disable for live payments.', 'unionpay-gateway' ),
                'default'     => 'yes',
                'desc_tip'    => true,
            ),
            'merchant_id'  => array(
                'title'       => __( 'Merchant ID (商户号)', 'unionpay-gateway' ),
                'type'        => 'text',
                'description' => __( 'Your UnionPay merchant ID. Test mode uses: 777290058110048', 'unionpay-gateway' ),
                'default'     => '',
                'desc_tip'    => true,
            ),

            // Order ID settings
            'order_id_settings' => array(
                'title'       => __( 'Order ID Configuration', 'unionpay-gateway' ),
                'type'        => 'title',
                'description' => __( 'Configure how order IDs are formatted for UnionPay. Must be 8-32 alphanumeric characters.', 'unionpay-gateway' ),
            ),
            'order_id_format' => array(
                'title'       => __( 'Order ID Format (订单号格式)', 'unionpay-gateway' ),
                'type'        => 'select',
                'description' => __( 'Format for UnionPay order ID. Must be 8-32 alphanumeric characters only.', 'unionpay-gateway' ),
                'default'     => 'timestamp_orderid',
                'options'     => array(
                    'timestamp_orderid' => __( 'Timestamp + Order ID (e.g., 20240215143022000123)', 'unionpay-gateway' ),
                    'date_orderid'      => __( 'Date + Order ID (e.g., 20240215000000000123)', 'unionpay-gateway' ),
                    'prefix_orderid'    => __( 'Custom Prefix + Order ID (e.g., MYSHOP000000000123)', 'unionpay-gateway' ),
                    'orderid_only'      => __( 'Order ID only - padded (e.g., 00000000000000000123)', 'unionpay-gateway' ),
                ),
                'desc_tip'    => true,
            ),
            'order_id_prefix' => array(
                'title'       => __( 'Custom Order ID Prefix (自定义前缀)', 'unionpay-gateway' ),
                'type'        => 'text',
                'description' => __( 'Custom prefix for order ID (max 12 alphanumeric characters). Only used when "Custom Prefix + Order ID" format is selected.', 'unionpay-gateway' ),
                'default'     => '',
                'desc_tip'    => true,
                'custom_attributes' => array(
                    'maxlength' => 12,
                    'pattern'   => '[A-Za-z0-9]*',
                ),
            ),

            // Certificate settings
            'cert_settings' => array(
                'title'       => __( 'Certificate Configuration', 'unionpay-gateway' ),
                'type'        => 'title',
                'description' => __( 'Upload your .pfx signing certificate from UnionPay.', 'unionpay-gateway' ),
            ),
            'pfx_certificate' => array(
                'title'       => __( 'PFX Certificate', 'unionpay-gateway' ),
                'type'        => 'file',
                'description' => $this->get_certificate_status_html(),
                'default'     => '',
            ),
            'pfx_password' => array(
                'title'       => __( 'Certificate Password', 'unionpay-gateway' ),
                'type'        => 'password',
                'description' => __( 'Password for your .pfx certificate. Test mode uses: 000000', 'unionpay-gateway' ),
                'default'     => '',
                'desc_tip'    => true,
            ),

            // Callback URLs (configurable)
            'url_settings' => array(
                'title'       => __( 'Callback URLs', 'unionpay-gateway' ),
                'type'        => 'title',
                'description' => __( 'Configure callback URLs for UnionPay notifications. Leave blank to use defaults. Override for ngrok/proxy/staging setups.', 'unionpay-gateway' ),
            ),
            'front_notify_url' => array(
                'title'       => __( 'Front Notify URL (前台回调)', 'unionpay-gateway' ),
                'type'        => 'text',
                'description' => sprintf(
                    /* translators: %s: Default URL */
                    __( 'Customer browser redirect URL after payment. Default: %s', 'unionpay-gateway' ),
                    '<code>' . $this->get_default_front_notify_url() . '</code>'
                ),
                'default'     => '',
                'placeholder' => $this->get_default_front_notify_url(),
            ),
            'back_notify_url' => array(
                'title'       => __( 'Back Notify URL (后台回调)', 'unionpay-gateway' ),
                'type'        => 'text',
                'description' => sprintf(
                    /* translators: %s: Default URL */
                    __( 'Server-to-server notification URL. Must be publicly accessible. Default: %s', 'unionpay-gateway' ),
                    '<code>' . $this->get_default_back_notify_url() . '</code>'
                ),
                'default'     => '',
                'placeholder' => $this->get_default_back_notify_url(),
            ),

            // Debug settings
            'debug_settings' => array(
                'title'       => __( 'Debug', 'unionpay-gateway' ),
                'type'        => 'title',
                'description' => '',
            ),
            'debug_mode'   => array(
                'title'       => __( 'Debug Log', 'unionpay-gateway' ),
                'type'        => 'checkbox',
                'label'       => __( 'Enable logging', 'unionpay-gateway' ),
                'description' => sprintf(
                    /* translators: %s: WooCommerce logs URL */
                    __( 'Log events and errors. View logs at %s', 'unionpay-gateway' ),
                    '<a href="' . esc_url( admin_url( 'admin.php?page=wc-status&tab=logs' ) ) . '">' . __( 'WooCommerce > Status > Logs', 'unionpay-gateway' ) . '</a>'
                ),
                'default'     => 'no',
            ),
        );
    }

    /**
     * Get certificate status HTML
     *
     * @return string
     */
    private function get_certificate_status_html() {
        $pfx_path     = $this->get_certificate_path();
        $pfx_password = $this->get_option( 'pfx_password' );
        $test_mode    = 'yes' === $this->get_option( 'test_mode' );

        if ( $test_mode ) {
            return '<span style="color: #2271b1;">&#10003; ' . __( 'Test mode: Using bundled test certificate', 'unionpay-gateway' ) . '</span>';
        }

        if ( empty( $pfx_path ) || ! file_exists( $pfx_path ) ) {
            return '<span style="color: #d63638;">&#10007; ' . __( 'No certificate uploaded', 'unionpay-gateway' ) . '</span>';
        }

        // Validate certificate
        $validation = UnionPay_Cert::validate_pfx( $pfx_path, $pfx_password );

        if ( $validation['valid'] ) {
            $message = sprintf(
                '<span style="color: #00a32a;">&#10003; %s</span><br>',
                __( 'Certificate loaded successfully', 'unionpay-gateway' )
            );
            $message .= sprintf(
                '<small>%s: %s | %s: %s</small>',
                __( 'Subject', 'unionpay-gateway' ),
                esc_html( $validation['data']['subject'] ),
                __( 'Expires', 'unionpay-gateway' ),
                esc_html( $validation['data']['valid_to'] )
            );
            
            if ( ! empty( $validation['warning'] ) ) {
                $message .= sprintf(
                    '<br><span style="color: #dba617;">&#9888; %s</span>',
                    esc_html( $validation['warning'] )
                );
            }
            
            return $message;
        }

        return '<span style="color: #d63638;">&#10007; ' . esc_html( $validation['message'] ) . '</span>';
    }

    /**
     * Generate file upload HTML
     *
     * @param string $key  Field key.
     * @param array  $data Field data.
     * @return string HTML.
     */
    public function generate_file_html( $key, $data ) {
        $field_key = $this->get_field_key( $key );
        $defaults  = array(
            'title'             => '',
            'disabled'          => false,
            'class'             => '',
            'css'               => '',
            'placeholder'       => '',
            'type'              => 'file',
            'desc_tip'          => false,
            'description'       => '',
            'custom_attributes' => array(),
        );

        $data = wp_parse_args( $data, $defaults );

        ob_start();
        ?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?></label>
            </th>
            <td class="forminp">
                <fieldset>
                    <legend class="screen-reader-text"><span><?php echo wp_kses_post( $data['title'] ); ?></span></legend>
                    <input 
                        type="file" 
                        name="<?php echo esc_attr( $field_key ); ?>" 
                        id="<?php echo esc_attr( $field_key ); ?>" 
                        accept=".pfx,.p12"
                        class="<?php echo esc_attr( $data['class'] ); ?>"
                    />
                    <?php echo $this->get_description_html( $data ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </fieldset>
            </td>
        </tr>
        <?php

        return ob_get_clean();
    }

    /**
     * Admin options with file upload support
     */
    public function admin_options() {
        ?>
        <h2><?php echo esc_html( $this->get_method_title() ); ?></h2>
        <?php echo wp_kses_post( wpautop( $this->get_method_description() ) ); ?>
        
        <?php if ( $this->test_mode ) : ?>
        <div class="notice notice-info inline">
            <p>
                <strong><?php esc_html_e( 'Test Mode Active', 'unionpay-gateway' ); ?></strong> - 
                <?php esc_html_e( 'Transactions will be processed in the UnionPay sandbox environment.', 'unionpay-gateway' ); ?>
            </p>
            <p>
                <strong><?php esc_html_e( 'Test Card:', 'unionpay-gateway' ); ?></strong> 6226090000000048<br>
                <strong><?php esc_html_e( 'Phone:', 'unionpay-gateway' ); ?></strong> 18100000000<br>
                <strong><?php esc_html_e( 'Name:', 'unionpay-gateway' ); ?></strong> 张三<br>
                <strong><?php esc_html_e( 'ID:', 'unionpay-gateway' ); ?></strong> 510265790128303<br>
                <strong><?php esc_html_e( 'Password:', 'unionpay-gateway' ); ?></strong> 111101<br>
                <strong><?php esc_html_e( 'SMS Code:', 'unionpay-gateway' ); ?></strong> 111111
            </p>
        </div>
        <?php endif; ?>

        <script>
            jQuery(function($) {
                // Add enctype for file uploads
                $('#mainform').attr('enctype', 'multipart/form-data');
            });
        </script>
        
        <table class="form-table">
            <?php $this->generate_settings_html(); ?>
        </table>
        <?php
    }

    /**
     * Process certificate upload
     */
    public function process_certificate_upload() {
        $field_key = $this->get_field_key( 'pfx_certificate' );

        if ( empty( $_FILES[ $field_key ]['tmp_name'] ) ) {
            return;
        }

        // Validate file
        $file = $_FILES[ $field_key ];

        // Check for errors
        if ( UPLOAD_ERR_OK !== $file['error'] ) {
            WC_Admin_Settings::add_error( __( 'Certificate upload failed.', 'unionpay-gateway' ) );
            return;
        }

        // Check file extension
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'pfx', 'p12' ), true ) ) {
            WC_Admin_Settings::add_error( __( 'Invalid file type. Please upload a .pfx or .p12 file.', 'unionpay-gateway' ) );
            return;
        }

        // Check file size (max 100KB)
        if ( $file['size'] > 102400 ) {
            WC_Admin_Settings::add_error( __( 'Certificate file is too large. Maximum size is 100KB.', 'unionpay-gateway' ) );
            return;
        }

        // Create secure upload directory
        $upload_dir = WP_CONTENT_DIR . '/unionpay-certs/';
        
        if ( ! file_exists( $upload_dir ) ) {
            wp_mkdir_p( $upload_dir );
            
            // Create .htaccess to block direct access
            file_put_contents( $upload_dir . '.htaccess', "Order deny,allow\nDeny from all" );
            
            // Create index.php
            file_put_contents( $upload_dir . 'index.php', '<?php // Silence is golden.' );
        }

        // Generate unique filename
        $filename   = 'merchant_' . time() . '.' . $ext;
        $target     = $upload_dir . $filename;

        // Move uploaded file
        if ( ! move_uploaded_file( $file['tmp_name'], $target ) ) {
            WC_Admin_Settings::add_error( __( 'Failed to save certificate file.', 'unionpay-gateway' ) );
            return;
        }

        // Update option with new path
        $this->update_option( 'pfx_path', $target );

        WC_Admin_Settings::add_message( __( 'Certificate uploaded successfully.', 'unionpay-gateway' ) );
    }

    /**
     * Check if gateway is available
     * No currency or country restrictions - works globally
     *
     * @return bool
     */
    public function is_available() {
        // Use parent method to check basic availability (enabled setting, etc.)
        if ( ! parent::is_available() ) {
            $this->log( 'Gateway not available: parent check failed', 'debug' );
            return false;
        }

        // In test mode, always available (no restrictions)
        if ( $this->test_mode ) {
            return true;
        }

        // Production mode: check merchant ID and certificate
        if ( empty( $this->merchant_id ) ) {
            $this->log( 'Gateway not available: no merchant ID configured', 'debug' );
            return false;
        }

        if ( empty( $this->pfx_path ) || ! file_exists( $this->pfx_path ) ) {
            $this->log( 'Gateway not available: certificate not found', 'debug' );
            return false;
        }

        return true;
    }

    /**
     * Generate UnionPay-compliant order ID
     *
     * UnionPay requires orderId to be 8-32 alphanumeric characters only.
     * This method generates a valid order ID based on admin settings.
     *
     * Developers can customize via filter: 'unionpay_order_id'
     *
     * @param WC_Order $order    WooCommerce order.
     * @param string   $txn_time Transaction time (YYYYMMDDHHmmss).
     * @return string UnionPay order ID (8-32 alphanumeric characters).
     */
    private function generate_unionpay_order_id( $order, $txn_time ) {
        $order_id = $order->get_id();
        $format   = $this->get_option( 'order_id_format', 'timestamp_orderid' );
        $prefix   = preg_replace( '/[^A-Za-z0-9]/', '', $this->get_option( 'order_id_prefix', '' ) );

        switch ( $format ) {
            case 'date_orderid':
                // Format: YYYYMMDD (8 chars) + OrderID padded to 12 chars = 20 chars
                $unionpay_order_id = substr( $txn_time, 0, 8 ) . str_pad( $order_id, 12, '0', STR_PAD_LEFT );
                break;

            case 'prefix_orderid':
                // Format: Prefix (max 12 chars) + OrderID padded = max 32 chars
                $prefix = substr( $prefix, 0, 12 );
                if ( empty( $prefix ) ) {
                    $prefix = 'ORD'; // Default prefix if none set
                }
                $remaining = 32 - strlen( $prefix );
                $unionpay_order_id = $prefix . str_pad( $order_id, $remaining, '0', STR_PAD_LEFT );
                break;

            case 'orderid_only':
                // Format: OrderID padded to 20 chars
                $unionpay_order_id = str_pad( $order_id, 20, '0', STR_PAD_LEFT );
                break;

            case 'timestamp_orderid':
            default:
                // Format: Timestamp (14 chars) + OrderID padded to 6 chars = 20 chars
                $unionpay_order_id = $txn_time . str_pad( $order_id, 6, '0', STR_PAD_LEFT );
                break;
        }

        /**
         * Filter UnionPay order ID
         *
         * Allows developers to customize the order ID format.
         * IMPORTANT: Result must be 8-32 alphanumeric characters only.
         *
         * @param string   $unionpay_order_id Generated order ID.
         * @param WC_Order $order             WooCommerce order object.
         * @param string   $txn_time          Transaction timestamp (YYYYMMDDHHmmss).
         */
        $unionpay_order_id = apply_filters( 'unionpay_order_id', $unionpay_order_id, $order, $txn_time );

        // Sanitize: ensure final result is valid (8-32 alphanumeric only)
        $unionpay_order_id = preg_replace( '/[^A-Za-z0-9]/', '', $unionpay_order_id );
        $unionpay_order_id = substr( $unionpay_order_id, 0, 32 );

        // Ensure minimum length of 8 characters
        if ( strlen( $unionpay_order_id ) < 8 ) {
            $unionpay_order_id = str_pad( $unionpay_order_id, 8, '0', STR_PAD_LEFT );
        }

        $this->log( sprintf( 'Generated UnionPay order ID: %s (format: %s, WC order: %d)', $unionpay_order_id, $format, $order_id ) );

        return $unionpay_order_id;
    }

    /**
     * Process payment
     *
     * @param int $order_id Order ID.
     * @return array
     */
    public function process_payment( $order_id ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            wc_add_notice( __( 'Order not found.', 'unionpay-gateway' ), 'error' );
            return array( 'result' => 'failure' );
        }

        // Store transaction time for later query
        $txn_time = $this->sdk->get_txn_time();
        $order->update_meta_data( '_unionpay_txn_time', $txn_time );
        $order->save();

        // Mark as pending
        $order->update_status( 'pending', __( 'Awaiting UnionPay payment.', 'unionpay-gateway' ) );

        // Return redirect to receipt page (which will auto-submit to UnionPay)
        return array(
            'result'   => 'success',
            'redirect' => $order->get_checkout_payment_url( true ),
        );
    }

    /**
     * Receipt page - displays payment form
     *
     * @param int $order_id Order ID.
     */
    public function receipt_page( $order_id ) {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            echo '<p>' . esc_html__( 'Order not found.', 'unionpay-gateway' ) . '</p>';
            return;
        }

        try {
            // Build order description
            $order_desc = sprintf(
                /* translators: %s: Order number */
                __( 'Order #%s', 'unionpay-gateway' ),
                $order->get_order_number()
            );

            // Generate transaction time first (needed for order ID generation)
            $txn_time = $this->sdk->get_txn_time();

            // Generate UnionPay-compliant order ID
            $unionpay_order_id = $this->generate_unionpay_order_id( $order, $txn_time );

            // Store the UnionPay order ID and txn_time for later lookup
            $order->update_meta_data( '_unionpay_order_id', $unionpay_order_id );
            $order->update_meta_data( '_unionpay_txn_time', $txn_time );
            $order->save();

            // Create payment request
            $result = $this->sdk->front_consume( array(
                'order_id'   => $unionpay_order_id,
                'txn_amt'    => $order->get_total(),
                'order_desc' => $order_desc,
                'txn_time'   => $txn_time,
            ) );

            // Output the auto-submit form
            echo $result['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        } catch ( Exception $e ) {
            $this->log( 'Payment form error: ' . $e->getMessage(), 'error' );
            echo '<p class="woocommerce-error">' . esc_html__( 'Unable to process payment. Please try again or contact support.', 'unionpay-gateway' ) . '</p>';
            echo '<p><a href="' . esc_url( wc_get_checkout_url() ) . '" class="button">' . esc_html__( 'Return to Checkout', 'unionpay-gateway' ) . '</a></p>';
        }
    }

    /**
     * Handle front notify (customer redirect)
     */
    public function handle_front_notify() {
        $this->log( 'Front notify received' );

        // Get POST or GET data
        $data = ! empty( $_POST ) ? wp_unslash( $_POST ) : wp_unslash( $_GET );

        if ( empty( $data ) ) {
            $this->log( 'Empty front notify data', 'error' );
            wp_redirect( wc_get_checkout_url() );
            exit;
        }

        // Parse notification
        $result = $this->sdk->parse_notification( $data );

        $this->log( sprintf(
            'Front notify: Order=%s, RespCode=%s, Verified=%s',
            $result['order_id'],
            $result['resp_code'],
            $result['verified'] ? 'yes' : 'no'
        ) );

        // Get order
        $order = $this->get_order_by_order_number( $result['order_id'] );

        if ( ! $order ) {
            $this->log( 'Order not found: ' . $result['order_id'], 'error' );
            wp_redirect( wc_get_checkout_url() );
            exit;
        }

        // Check signature
        if ( ! $result['verified'] ) {
            $this->log( 'Signature verification failed for front notify', 'error' );
            wc_add_notice( __( 'Payment verification failed. Please contact support.', 'unionpay-gateway' ), 'error' );
            wp_redirect( wc_get_checkout_url() );
            exit;
        }

        // Check payment status
        if ( $result['success'] ) {
            // Payment successful - redirect to thank you page
            wp_redirect( $this->get_return_url( $order ) );
            exit;
        }

        // Payment failed or pending
        $resp_info = UnionPay_Constants::get_response_code_info( $result['resp_code'] );
        $message   = sprintf(
            /* translators: %s: Error message */
            __( 'Payment failed: %s', 'unionpay-gateway' ),
            $resp_info['zh']
        );
        
        wc_add_notice( $message, 'error' );
        wp_redirect( wc_get_checkout_url() );
        exit;
    }

    /**
     * Handle back notify (server-to-server)
     */
    public function handle_back_notify() {
        $this->log( 'Back notify received' );

        // Get POST data
        $data = wp_unslash( $_POST );

        if ( empty( $data ) ) {
            $this->log( 'Empty back notify data', 'error' );
            echo 'fail';
            exit;
        }

        // Parse notification
        $result = $this->sdk->parse_notification( $data );

        $this->log( sprintf(
            'Back notify: Order=%s, RespCode=%s, QueryId=%s, Verified=%s',
            $result['order_id'],
            $result['resp_code'],
            $result['query_id'],
            $result['verified'] ? 'yes' : 'no'
        ) );

        // Verify signature
        if ( ! $result['verified'] ) {
            $this->log( 'Signature verification failed for back notify', 'error' );
            echo 'fail';
            exit;
        }

        // Get order
        $order = $this->get_order_by_order_number( $result['order_id'] );

        if ( ! $order ) {
            $this->log( 'Order not found: ' . $result['order_id'], 'error' );
            echo 'fail';
            exit;
        }

        // Check if already processed
        if ( $order->is_paid() ) {
            $this->log( 'Order already paid, acknowledging duplicate notify' );
            echo 'ok';
            exit;
        }

        // Process payment result
        if ( $result['success'] ) {
            // Payment successful
            $order->payment_complete( $result['query_id'] );
            
            $order->add_order_note( sprintf(
                /* translators: 1: Query ID, 2: Amount */
                __( 'UnionPay payment completed. Query ID: %1$s, Amount: %2$s', 'unionpay-gateway' ),
                $result['query_id'],
                wc_price( $result['txn_amt'] )
            ) );

            // Store query ID for potential refunds
            $order->update_meta_data( '_unionpay_query_id', $result['query_id'] );
            $order->save();

            $this->log( sprintf( 'Order %s payment completed', $order->get_order_number() ) );

        } elseif ( $result['pending'] ) {
            // Payment pending
            $order->update_status( 'on-hold', sprintf(
                /* translators: %s: Response message */
                __( 'UnionPay payment pending: %s', 'unionpay-gateway' ),
                $result['resp_msg']
            ) );

            $this->log( sprintf( 'Order %s payment pending', $order->get_order_number() ) );

        } else {
            // Payment failed
            $resp_info = UnionPay_Constants::get_response_code_info( $result['resp_code'] );
            
            $order->update_status( 'failed', sprintf(
                /* translators: 1: Response code, 2: Error message */
                __( 'UnionPay payment failed [%1$s]: %2$s', 'unionpay-gateway' ),
                $result['resp_code'],
                $resp_info['zh']
            ) );

            $this->log( sprintf( 'Order %s payment failed: %s', $order->get_order_number(), $result['resp_msg'] ), 'error' );
        }

        // Acknowledge receipt
        echo 'ok';
        exit;
    }

    /**
     * Get order by order number or UnionPay order ID
     *
     * @param string $order_number Order number or UnionPay order ID.
     * @return WC_Order|false
     */
    private function get_order_by_order_number( $order_number ) {
        // First try direct ID (numeric)
        $order = wc_get_order( $order_number );
        if ( $order ) {
            return $order;
        }

        // Search by UnionPay order ID (most likely for callbacks)
        $orders = wc_get_orders( array(
            'limit'      => 1,
            'meta_query' => array(
                array(
                    'key'   => '_unionpay_order_id',
                    'value' => $order_number,
                ),
            ),
        ) );

        if ( ! empty( $orders ) ) {
            return $orders[0];
        }

        // Search by WooCommerce order number
        $orders = wc_get_orders( array(
            'limit'        => 1,
            'order_number' => $order_number,
        ) );

        if ( ! empty( $orders ) ) {
            return $orders[0];
        }

        // Search by custom _order_number meta (for sequential order number plugins)
        $orders = wc_get_orders( array(
            'limit'      => 1,
            'meta_query' => array(
                array(
                    'key'   => '_order_number',
                    'value' => $order_number,
                ),
            ),
        ) );

        if ( ! empty( $orders ) ) {
            return $orders[0];
        }

        // Try to extract WC order ID from UnionPay order ID format
        // Format: timestamp (14 chars) + padded order ID (6 chars) = 20 chars
        if ( strlen( $order_number ) >= 20 && is_numeric( $order_number ) ) {
            // Extract last 6 digits and try as order ID
            $potential_order_id = intval( substr( $order_number, -6 ) );
            if ( $potential_order_id > 0 ) {
                $order = wc_get_order( $potential_order_id );
                if ( $order ) {
                    return $order;
                }
            }
        }

        return false;
    }

    /**
     * Log message
     *
     * @param string $message Log message.
     * @param string $level   Log level.
     */
    private function log( $message, $level = 'info' ) {
        if ( $this->debug_mode ) {
            $logger = wc_get_logger();
            $logger->log( $level, $message, array( 'source' => 'unionpay-gateway' ) );
        }
    }
}
