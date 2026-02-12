<?php
/**
 * UnionPay Certificate Handling
 * 银联证书处理
 *
 * @package UnionPay_Gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UnionPay Certificate Class
 * 
 * Handles loading and parsing of PFX/P12 certificates using OpenSSL
 */
class UnionPay_Cert {

    /**
     * Certificate cache
     *
     * @var array
     */
    private static $cache = array(
        'sign_cert'        => null,
        'sign_private_key' => null,
        'sign_cert_id'     => null,
    );

    /**
     * Load signing certificate from PFX file
     *
     * @param string $pfx_path     Path to PFX file.
     * @param string $pfx_password PFX password.
     * @return array Certificate data with cert, private_key, and cert_id.
     * @throws Exception If certificate cannot be loaded.
     */
    public static function load_sign_cert( $pfx_path, $pfx_password ) {
        // Generate cache key based on path
        $cache_key = md5( $pfx_path . $pfx_password );

        // Return cached if available
        if ( isset( self::$cache[ $cache_key ] ) && self::$cache[ $cache_key ] ) {
            return self::$cache[ $cache_key ];
        }

        if ( ! file_exists( $pfx_path ) ) {
            throw new Exception( sprintf( 'Signing certificate not found: %s', $pfx_path ) );
        }

        if ( ! extension_loaded( 'openssl' ) ) {
            throw new Exception( 'OpenSSL extension is not loaded' );
        }

        // Read PFX file
        $pfx_content = file_get_contents( $pfx_path );
        if ( false === $pfx_content ) {
            throw new Exception( sprintf( 'Cannot read certificate file: %s', $pfx_path ) );
        }

        // Parse PKCS12
        $certs = array();
        $result = openssl_pkcs12_read( $pfx_content, $certs, $pfx_password );

        if ( ! $result || empty( $certs ) ) {
            $error = openssl_error_string();
            throw new Exception( sprintf( 'Failed to parse PFX certificate: %s', $error ?: 'Invalid password or corrupt file' ) );
        }

        // Extract certificate
        if ( empty( $certs['cert'] ) ) {
            throw new Exception( 'No certificate found in PFX file' );
        }

        // Extract private key
        if ( empty( $certs['pkey'] ) ) {
            throw new Exception( 'No private key found in PFX file' );
        }

        // Parse certificate to get serial number
        $cert_info = openssl_x509_parse( $certs['cert'] );
        if ( ! $cert_info ) {
            throw new Exception( 'Failed to parse certificate information' );
        }

        // Get serial number (certificate ID)
        // UnionPay uses decimal representation of serial number
        $serial_hex = $cert_info['serialNumber'];
        
        // Handle different serial number formats
        if ( is_numeric( $serial_hex ) ) {
            // Already decimal
            $cert_id = $serial_hex;
        } elseif ( preg_match( '/^0x/i', $serial_hex ) ) {
            // Hex with 0x prefix
            $cert_id = self::hex_to_decimal( substr( $serial_hex, 2 ) );
        } else {
            // Assume hex without prefix
            $cert_id = self::hex_to_decimal( $serial_hex );
        }

        $data = array(
            'cert'        => $certs['cert'],
            'private_key' => $certs['pkey'],
            'cert_id'     => $cert_id,
            'subject'     => isset( $cert_info['subject']['CN'] ) ? $cert_info['subject']['CN'] : '',
            'valid_from'  => isset( $cert_info['validFrom_time_t'] ) ? gmdate( 'Y-m-d H:i:s', $cert_info['validFrom_time_t'] ) : '',
            'valid_to'    => isset( $cert_info['validTo_time_t'] ) ? gmdate( 'Y-m-d H:i:s', $cert_info['validTo_time_t'] ) : '',
        );

        // Cache the result
        self::$cache[ $cache_key ] = $data;

        return $data;
    }

    /**
     * Get certificate ID (serial number) from PFX
     *
     * @param string $pfx_path     Path to PFX file.
     * @param string $pfx_password PFX password.
     * @return string Certificate ID.
     */
    public static function get_sign_cert_id( $pfx_path, $pfx_password ) {
        $cert_data = self::load_sign_cert( $pfx_path, $pfx_password );
        return $cert_data['cert_id'];
    }

    /**
     * Get private key from PFX
     *
     * @param string $pfx_path     Path to PFX file.
     * @param string $pfx_password PFX password.
     * @return string PEM-encoded private key.
     */
    public static function get_sign_private_key( $pfx_path, $pfx_password ) {
        $cert_data = self::load_sign_cert( $pfx_path, $pfx_password );
        return $cert_data['private_key'];
    }

    /**
     * Parse certificate from PEM or Base64 string (from response)
     *
     * @param string $cert_string Certificate string (PEM or Base64 DER).
     * @return resource|false OpenSSL certificate resource.
     */
    public static function parse_cert_from_string( $cert_string ) {
        // Check if already PEM format
        if ( strpos( $cert_string, '-----BEGIN CERTIFICATE-----' ) !== false ) {
            return openssl_x509_read( $cert_string );
        }

        // Try to decode as Base64 DER and convert to PEM
        $der = base64_decode( $cert_string );
        if ( false === $der ) {
            return false;
        }

        $pem = "-----BEGIN CERTIFICATE-----\n" 
             . chunk_split( base64_encode( $der ), 64, "\n" ) 
             . "-----END CERTIFICATE-----\n";

        return openssl_x509_read( $pem );
    }

    /**
     * Get public key from certificate string
     *
     * @param string $cert_string Certificate string.
     * @return resource|false Public key resource.
     */
    public static function get_public_key_from_cert( $cert_string ) {
        $cert = self::parse_cert_from_string( $cert_string );
        if ( ! $cert ) {
            return false;
        }

        return openssl_pkey_get_public( $cert );
    }

    /**
     * Get certificate serial number from cert string
     *
     * @param string $cert_string Certificate string.
     * @return string|false Certificate ID or false on failure.
     */
    public static function get_cert_id_from_string( $cert_string ) {
        $cert = self::parse_cert_from_string( $cert_string );
        if ( ! $cert ) {
            return false;
        }

        $cert_info = openssl_x509_parse( $cert );
        if ( ! $cert_info || ! isset( $cert_info['serialNumber'] ) ) {
            return false;
        }

        $serial = $cert_info['serialNumber'];
        
        if ( is_numeric( $serial ) ) {
            return $serial;
        } elseif ( preg_match( '/^0x/i', $serial ) ) {
            return self::hex_to_decimal( substr( $serial, 2 ) );
        } else {
            return self::hex_to_decimal( $serial );
        }
    }

    /**
     * Convert hexadecimal string to decimal string
     * 
     * Uses BCMath if available for arbitrary precision,
     * otherwise falls back to GMP or manual calculation
     *
     * @param string $hex Hexadecimal string.
     * @return string Decimal string.
     */
    public static function hex_to_decimal( $hex ) {
        $hex = strtolower( trim( $hex ) );
        
        // Remove any leading zeros but keep at least one digit
        $hex = ltrim( $hex, '0' ) ?: '0';

        // Use BCMath if available (most common)
        if ( function_exists( 'bcadd' ) ) {
            $dec = '0';
            $len = strlen( $hex );
            for ( $i = 0; $i < $len; $i++ ) {
                $char = $hex[ $i ];
                $val  = ( $char >= 'a' && $char <= 'f' ) 
                    ? ( ord( $char ) - ord( 'a' ) + 10 ) 
                    : intval( $char );
                $dec = bcadd( bcmul( $dec, '16' ), strval( $val ) );
            }
            return $dec;
        }

        // Use GMP if available
        if ( function_exists( 'gmp_init' ) ) {
            return gmp_strval( gmp_init( $hex, 16 ), 10 );
        }

        // Fallback for small numbers
        if ( strlen( $hex ) <= 15 ) {
            return strval( hexdec( $hex ) );
        }

        throw new Exception( 'BCMath or GMP extension required for large certificate serial numbers' );
    }

    /**
     * Validate PFX file
     *
     * @param string $pfx_path     Path to PFX file.
     * @param string $pfx_password PFX password.
     * @return array Validation result with 'valid' and 'message' keys.
     */
    public static function validate_pfx( $pfx_path, $pfx_password ) {
        try {
            $cert_data = self::load_sign_cert( $pfx_path, $pfx_password );
            
            // Check expiration
            $valid_to = strtotime( $cert_data['valid_to'] );
            $now      = time();
            
            if ( $valid_to < $now ) {
                return array(
                    'valid'   => false,
                    'message' => sprintf( 
                        __( 'Certificate expired on %s', 'unionpay-gateway' ), 
                        $cert_data['valid_to'] 
                    ),
                    'data'    => $cert_data,
                );
            }

            // Warning if expiring soon (30 days)
            $days_until_expiry = ( $valid_to - $now ) / 86400;
            $warning           = '';
            
            if ( $days_until_expiry < 30 ) {
                $warning = sprintf( 
                    __( 'Certificate will expire in %d days', 'unionpay-gateway' ), 
                    intval( $days_until_expiry ) 
                );
            }

            return array(
                'valid'   => true,
                'message' => __( 'Certificate is valid', 'unionpay-gateway' ),
                'warning' => $warning,
                'data'    => $cert_data,
            );

        } catch ( Exception $e ) {
            return array(
                'valid'   => false,
                'message' => $e->getMessage(),
            );
        }
    }

    /**
     * Clear certificate cache
     */
    public static function clear_cache() {
        self::$cache = array(
            'sign_cert'        => null,
            'sign_private_key' => null,
            'sign_cert_id'     => null,
        );
    }
}
