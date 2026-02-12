<?php
/**
 * UnionPay SDK Core Functions
 * 银联SDK核心功能
 *
 * @package UnionPay_Gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UnionPay SDK Class
 * 
 * Core SDK functions: signing, verification, HTTP requests
 */
class UnionPay_SDK {

    /**
     * Gateway settings
     *
     * @var array
     */
    private $settings;

    /**
     * Debug mode
     *
     * @var bool
     */
    private $debug = false;

    /**
     * Logger instance
     *
     * @var WC_Logger|null
     */
    private $logger;

    /**
     * Constructor
     *
     * @param array $settings Gateway settings.
     */
    public function __construct( $settings = array() ) {
        $this->settings = wp_parse_args( $settings, array(
            'test_mode'      => true,
            'merchant_id'    => '',
            'pfx_path'       => '',
            'pfx_password'   => '',
            'front_url'      => '',
            'back_url'       => '',
            'debug'          => false,
        ) );

        $this->debug = ! empty( $this->settings['debug'] );

        if ( $this->debug && function_exists( 'wc_get_logger' ) ) {
            $this->logger = wc_get_logger();
        }
    }

    /**
     * Log message
     *
     * @param string $message Log message.
     * @param string $level   Log level.
     */
    private function log( $message, $level = 'info' ) {
        if ( $this->debug && $this->logger ) {
            $this->logger->log( $level, $message, array( 'source' => 'unionpay-gateway' ) );
        }
    }

    /**
     * Get API URLs based on test mode
     *
     * @return array API URLs.
     */
    public function get_api_urls() {
        if ( $this->settings['test_mode'] ) {
            return UnionPay_Constants::TEST_URLS;
        }
        return UnionPay_Constants::PROD_URLS;
    }

    /**
     * Get merchant ID
     *
     * @return string Merchant ID.
     */
    public function get_merchant_id() {
        if ( $this->settings['test_mode'] ) {
            return UnionPay_Constants::TEST_MERCHANT_ID;
        }
        return $this->settings['merchant_id'];
    }

    /**
     * Get PFX path
     *
     * @return string PFX file path.
     */
    public function get_pfx_path() {
        if ( $this->settings['test_mode'] ) {
            return UNIONPAY_GATEWAY_PATH . 'certs/acp_test_sign.pfx';
        }
        return $this->settings['pfx_path'];
    }

    /**
     * Get PFX password
     *
     * @return string PFX password.
     */
    public function get_pfx_password() {
        if ( $this->settings['test_mode'] ) {
            return UnionPay_Constants::TEST_CERT_PASSWORD;
        }
        return $this->settings['pfx_password'];
    }

    /**
     * Get current timestamp in UnionPay format: YYYYMMDDHHmmss
     *
     * @return string Formatted timestamp.
     */
    public function get_txn_time() {
        return gmdate( 'YmdHis' );
    }

    /**
     * Generate order ID
     *
     * @param string $prefix Optional prefix.
     * @return string Order ID.
     */
    public function generate_order_id( $prefix = '' ) {
        $timestamp = $this->get_txn_time();
        $random    = strtoupper( substr( md5( wp_rand() ), 0, 6 ) );
        return $prefix . $timestamp . $random;
    }

    /**
     * Format amount for UnionPay (convert to cents)
     *
     * @param float|string $amount Amount in yuan.
     * @return string Amount in cents.
     */
    public function format_amount( $amount ) {
        $yuan = floatval( $amount );
        return strval( intval( round( $yuan * 100 ) ) );
    }

    /**
     * Parse amount from UnionPay (convert from cents to yuan)
     *
     * @param string|int $cents Amount in cents.
     * @return float Amount in yuan.
     */
    public function parse_amount( $cents ) {
        return intval( $cents ) / 100;
    }

    /**
     * Build sorted sign string from parameters
     *
     * @param array $params Parameters.
     * @return string Sorted query string for signing.
     */
    public function build_sign_string( $params ) {
        // Sort by key
        ksort( $params );

        $pairs = array();
        foreach ( $params as $key => $value ) {
            // Exclude signature field and empty values
            if ( 'signature' === $key ) {
                continue;
            }
            if ( '' === $value || null === $value ) {
                continue;
            }
            $pairs[] = $key . '=' . $value;
        }

        return implode( '&', $pairs );
    }

    /**
     * Calculate SHA-256 hash
     *
     * @param string $data Data to hash.
     * @return string Lowercase hex hash.
     */
    public function sha256( $data ) {
        return strtolower( hash( 'sha256', $data ) );
    }

    /**
     * Sign request parameters
     *
     * @param array $params Request parameters.
     * @return array Parameters with signature and certId.
     * @throws Exception If signing fails.
     */
    public function sign( $params ) {
        $pfx_path     = $this->get_pfx_path();
        $pfx_password = $this->get_pfx_password();

        // Add certificate ID
        $cert_id           = UnionPay_Cert::get_sign_cert_id( $pfx_path, $pfx_password );
        $params['certId']  = $cert_id;

        // Build string to sign
        $sign_string = $this->build_sign_string( $params );

        // SHA-256 hash
        $sha256_hash = $this->sha256( $sign_string );

        $this->log( 'Sign string (first 200 chars): ' . substr( $sign_string, 0, 200 ) . '...' );
        $this->log( 'SHA-256 hash: ' . $sha256_hash );

        // Get private key
        $private_key = UnionPay_Cert::get_sign_private_key( $pfx_path, $pfx_password );

        // Sign with RSA-SHA256
        $signature = '';
        $result    = openssl_sign( $sha256_hash, $signature, $private_key, OPENSSL_ALGO_SHA256 );

        if ( ! $result ) {
            $error = openssl_error_string();
            throw new Exception( 'Failed to sign data: ' . $error );
        }

        // Base64 encode signature
        $params['signature'] = base64_encode( $signature );

        $this->log( 'Request signed successfully. CertId: ' . $cert_id );

        return $params;
    }

    /**
     * Verify response signature
     *
     * @param array $response_data Response data.
     * @return bool True if signature is valid.
     */
    public function verify( $response_data ) {
        if ( empty( $response_data['signature'] ) ) {
            $this->log( 'No signature in response', 'warning' );
            return false;
        }

        if ( empty( $response_data['signPubKeyCert'] ) ) {
            $this->log( 'No signPubKeyCert in response', 'warning' );
            return false;
        }

        try {
            // Get public key from response certificate
            $public_key = UnionPay_Cert::get_public_key_from_cert( $response_data['signPubKeyCert'] );
            if ( ! $public_key ) {
                $this->log( 'Failed to get public key from certificate', 'error' );
                return false;
            }

            // Build data string to verify (exclude signature)
            $data = $response_data;
            unset( $data['signature'] );
            $sign_string = $this->build_sign_string( $data );

            // SHA-256 hash
            $sha256_hash = $this->sha256( $sign_string );

            $this->log( 'Verify string (first 200 chars): ' . substr( $sign_string, 0, 200 ) . '...' );
            $this->log( 'SHA-256 hash for verification: ' . $sha256_hash );

            // Decode signature
            $signature = base64_decode( $response_data['signature'] );

            // Verify
            $result = openssl_verify( $sha256_hash, $signature, $public_key, OPENSSL_ALGO_SHA256 );

            $this->log( 'Signature verification result: ' . ( 1 === $result ? 'VALID' : 'INVALID' ) );

            return 1 === $result;

        } catch ( Exception $e ) {
            $this->log( 'Signature verification error: ' . $e->getMessage(), 'error' );
            return false;
        }
    }

    /**
     * Get common request parameters
     *
     * @param array $overrides Override values.
     * @return array Common parameters.
     */
    public function get_common_params( $overrides = array() ) {
        $params = array(
            'version'      => UnionPay_Constants::VERSION,
            'encoding'     => UnionPay_Constants::ENCODING,
            'signMethod'   => '01', // RSA-SHA256
            'merId'        => $this->get_merchant_id(),
            'accessType'   => '0', // Merchant direct
            'currencyCode' => '344', // HKD (Hong Kong Dollar)
            'txnTime'      => $this->get_txn_time(),
        );

        return array_merge( $params, $overrides );
    }

    /**
     * Build auto-submit HTML form
     *
     * @param string $action_url Form action URL.
     * @param array  $params     Form parameters.
     * @return string HTML form.
     */
    public function build_auto_submit_form( $action_url, $params ) {
        $fields = array();
        foreach ( $params as $key => $value ) {
            if ( '' === $value || null === $value ) {
                continue;
            }
            $fields[] = sprintf(
                '<input type="hidden" name="%s" value="%s" />',
                esc_attr( $key ),
                esc_attr( $value )
            );
        }

        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UnionPay Payment - ' . esc_html__( 'Redirecting...', 'unionpay-gateway' ) . '</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .loading {
            text-align: center;
            color: white;
        }
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="loading">
        <div class="spinner"></div>
        <p>Redirecting to UnionPay...</p>
        <p>' . esc_html__( 'Please wait...', 'unionpay-gateway' ) . '</p>
    </div>
    <form id="unionpay_form" action="' . esc_url( $action_url ) . '" method="post" style="display:none;">
        ' . implode( "\n        ", $fields ) . '
    </form>
    <script>
        document.getElementById("unionpay_form").submit();
    </script>
</body>
</html>';

        return $html;
    }

    /**
     * Front consume transaction (redirect to UnionPay)
     *
     * @param array $options Transaction options.
     * @return array Result with html, orderId, txnTime.
     * @throws Exception If validation fails.
     */
    public function front_consume( $options ) {
        $options = wp_parse_args( $options, array(
            'order_id'    => '',
            'txn_amt'     => 0,
            'order_desc'  => '',
            'front_url'   => $this->settings['front_url'],
            'back_url'    => $this->settings['back_url'],
            'channel_type' => '07', // PC
            'txn_time'    => '', // Allow passing txn_time for consistency
        ) );

        if ( empty( $options['txn_amt'] ) ) {
            throw new Exception( 'Transaction amount is required' );
        }

        // Generate order ID if not provided
        $order_id = ! empty( $options['order_id'] ) 
            ? $options['order_id'] 
            : $this->generate_order_id();

        // Use provided txn_time or generate new one
        $txn_time = ! empty( $options['txn_time'] ) 
            ? $options['txn_time'] 
            : $this->get_txn_time();

        // Build request parameters
        $params = $this->get_common_params( array( 'txnTime' => $txn_time ) );
        $params['txnType']     = '01'; // Consume
        $params['txnSubType']  = '01'; // Self-service
        $params['bizType']     = '000201'; // B2C
        $params['channelType'] = $options['channel_type'];
        $params['orderId']     = $order_id;
        $params['txnAmt']      = $this->format_amount( $options['txn_amt'] );
        $params['frontUrl']    = $options['front_url'];
        $params['backUrl']     = $options['back_url'];

        if ( ! empty( $options['order_desc'] ) ) {
            $params['orderDesc'] = $options['order_desc'];
        }

        $this->log( sprintf(
            'Front consume: Order ID=%s, Amount=%s, Front URL=%s, Back URL=%s',
            $order_id,
            $options['txn_amt'],
            $options['front_url'],
            $options['back_url']
        ) );

        // Sign the request
        $signed_params = $this->sign( $params );

        // Get API URL
        $urls     = $this->get_api_urls();
        $form_url = $urls['front_trans'];

        // Build HTML form
        $html = $this->build_auto_submit_form( $form_url, $signed_params );

        return array(
            'html'      => $html,
            'order_id'  => $order_id,
            'txn_time'  => $txn_time,
            'txn_amt'   => $this->format_amount( $options['txn_amt'] ),
            'form_url'  => $form_url,
        );
    }

    /**
     * Query transaction status
     *
     * @param string $order_id Original order ID.
     * @param string $txn_time Original transaction time.
     * @return array Query result.
     * @throws Exception If query fails.
     */
    public function query( $order_id, $txn_time ) {
        if ( empty( $order_id ) || empty( $txn_time ) ) {
            throw new Exception( 'Order ID and transaction time are required' );
        }

        $params = $this->get_common_params();
        $params['txnType']    = '00'; // Query
        $params['txnSubType'] = '00';
        $params['bizType']    = '000201'; // B2C
        $params['orderId']    = $order_id;
        $params['txnTime']    = $txn_time;

        $this->log( sprintf( 'Query transaction: Order ID=%s, Txn Time=%s', $order_id, $txn_time ) );

        // Sign the request
        $signed_params = $this->sign( $params );

        // Get API URL
        $urls      = $this->get_api_urls();
        $query_url = $urls['query_trans'];

        // Send request
        return $this->post( $query_url, $signed_params );
    }

    /**
     * Send POST request to UnionPay
     *
     * @param string $url    API URL.
     * @param array  $params Signed parameters.
     * @return array Response data.
     * @throws Exception If request fails.
     */
    public function post( $url, $params ) {
        $request_id = 'REQ-' . time() . '-' . strtoupper( substr( md5( wp_rand() ), 0, 6 ) );
        $start_time = microtime( true );

        $this->log( sprintf( '[%s] POST %s', $request_id, $url ) );

        // Build form data
        $body = http_build_query( $params );

        // Send request
        $response = wp_remote_post( $url, array(
            'timeout'     => 30,
            'headers'     => array(
                'Content-Type' => 'application/x-www-form-urlencoded; charset=UTF-8',
            ),
            'body'        => $body,
            'sslverify'   => true,
        ) );

        $duration = round( ( microtime( true ) - $start_time ) * 1000 );

        if ( is_wp_error( $response ) ) {
            $this->log( sprintf( '[%s] Request failed: %s', $request_id, $response->get_error_message() ), 'error' );
            throw new Exception( 'Request failed: ' . $response->get_error_message() );
        }

        $response_code = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );

        $this->log( sprintf( '[%s] Response: HTTP %d (%dms)', $request_id, $response_code, $duration ) );

        if ( 200 !== $response_code ) {
            throw new Exception( sprintf( 'HTTP error: %d', $response_code ) );
        }

        // Parse response
        parse_str( $response_body, $data );

        // Verify signature
        $verified = $this->verify( $data );

        // Get response code info
        $resp_code      = isset( $data['respCode'] ) ? $data['respCode'] : '';
        $resp_code_info = UnionPay_Constants::get_response_code_info( $resp_code );

        $this->log( sprintf(
            '[%s] Response Code: %s - %s',
            $request_id,
            $resp_code,
            $resp_code_info['formatted']
        ) );

        return array(
            'success'        => UnionPay_Constants::is_success( $resp_code ),
            'data'           => $data,
            'verified'       => $verified,
            'request_id'     => $request_id,
            'duration'       => $duration,
            'resp_code_info' => $resp_code_info,
        );
    }

    /**
     * Parse callback notification
     *
     * @param array|string $data Callback data.
     * @return array Parsed and verified result.
     */
    public function parse_notification( $data ) {
        // Parse if string
        if ( is_string( $data ) ) {
            parse_str( $data, $data );
        }

        $this->log( 'Received notification: ' . wp_json_encode( $data ) );

        // Verify signature
        $verified = $this->verify( $data );

        $resp_code = isset( $data['respCode'] ) ? $data['respCode'] : '';

        return array(
            'verified'  => $verified,
            'success'   => UnionPay_Constants::is_success( $resp_code ),
            'pending'   => UnionPay_Constants::is_pending( $resp_code ),
            'data'      => $data,
            'order_id'  => isset( $data['orderId'] ) ? $data['orderId'] : '',
            'query_id'  => isset( $data['queryId'] ) ? $data['queryId'] : '',
            'resp_code' => $resp_code,
            'resp_msg'  => isset( $data['respMsg'] ) ? $data['respMsg'] : '',
            'txn_amt'   => isset( $data['txnAmt'] ) ? $this->parse_amount( $data['txnAmt'] ) : 0,
        );
    }
}
