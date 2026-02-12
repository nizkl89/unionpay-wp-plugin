# UnionPay Gateway for WooCommerce

A WooCommerce payment gateway plugin that enables UnionPay (银联) card payments for your online store.

## Features

- **UnionPay B2C Gateway** - Accept payments from UnionPay cardholders
- **WooCommerce Blocks Support** - Works with both classic and modern block-based checkout
- **Test Mode** - Built-in sandbox environment with test certificates
- **Customizable Order IDs** - Multiple formats + developer filter hook
- **Multi-currency Support** - No currency restrictions
- **Secure Certificate Handling** - PFX certificate upload and validation
- **Debug Logging** - Detailed logs for troubleshooting
- **Bilingual** - English and Chinese (中文) support

## Requirements

- WordPress 5.8+
- WooCommerce 6.0+
- PHP 7.4+ with OpenSSL extension
- SSL certificate (HTTPS required for production)

## Installation

### Method 1: Upload ZIP

1. Download `unionpay-gateway.zip`
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**
3. Upload the ZIP file and click **Install Now**
4. Click **Activate**

### Method 2: Manual Installation

1. Extract `unionpay-gateway.zip`
2. Upload the `unionpay-gateway` folder to `/wp-content/plugins/`
3. Go to **WordPress Admin → Plugins**
4. Find "UnionPay Gateway" and click **Activate**

## Configuration

### Basic Setup

1. Go to **WooCommerce → Settings → Payments**
2. Click **UnionPay Gateway** to configure
3. Configure the following settings:

| Setting | Description |
|---------|-------------|
| **Enable/Disable** | Enable UnionPay payments |
| **Title** | Payment method name shown at checkout |
| **Description** | Description shown at checkout |
| **Test Mode** | Enable sandbox environment for testing |
| **Merchant ID** | Your UnionPay merchant ID (商户号) |

### Certificate Configuration

**Test Mode:**
- Uses bundled test certificate automatically
- Password: `000000`

**Production Mode:**
1. Upload your `.pfx` certificate from UnionPay
2. Enter the certificate password

### Order ID Configuration

UnionPay requires order IDs to be 8-32 alphanumeric characters. Choose a format:

| Format | Example |
|--------|---------|
| Timestamp + Order ID (default) | `20240215143022000123` |
| Date + Order ID | `20240215000000000123` |
| Custom Prefix + Order ID | `MYSHOP000000000123` |
| Order ID only (padded) | `00000000000000000123` |

### Callback URLs

Default URLs are automatically configured. Override for ngrok/proxy/staging:

- **Front Notify URL** - Customer redirect after payment
- **Back Notify URL** - Server-to-server notification (must be publicly accessible)

## Testing

### Test Environment

When **Test Mode** is enabled, the plugin uses UnionPay's sandbox:
- API: `gateway.test.95516.com`
- Merchant ID: `777290058110048`
- Certificate: Bundled test certificate

### Test Card Credentials

| Field | Value |
|-------|-------|
| Card Number | `6226090000000048` |
| Phone | `18100000000` |
| Name | `张三` |
| ID Number | `510265790128303` |
| Password | `111101` |
| SMS Code | `111111` |

## Developer Documentation

### Filter Hooks

#### `unionpay_order_id`

Customize the order ID format sent to UnionPay.

```php
/**
 * Customize UnionPay order ID format
 *
 * @param string   $unionpay_order_id Generated order ID
 * @param WC_Order $order             WooCommerce order object
 * @param string   $txn_time          Transaction timestamp (YYYYMMDDHHmmss)
 * @return string  Must be 8-32 alphanumeric characters
 */
add_filter( 'unionpay_order_id', function( $unionpay_order_id, $order, $txn_time ) {
    // Example: Use store code + date + order ID
    return 'MYSTORE' . date('Ymd') . str_pad( $order->get_id(), 10, '0', STR_PAD_LEFT );
}, 10, 3 );
```

### Order Meta Data

The plugin stores the following meta data on orders:

| Meta Key | Description |
|----------|-------------|
| `_unionpay_order_id` | UnionPay order ID sent to API |
| `_unionpay_txn_time` | Transaction timestamp |
| `_unionpay_query_id` | UnionPay query ID (after payment) |

### WooCommerce Blocks Integration

The plugin registers with WooCommerce Blocks automatically. The JavaScript component is located at:
```
assets/js/unionpay-blocks.js
```

## File Structure

```
unionpay-gateway/
├── unionpay-gateway.php              # Main plugin file
├── includes/
│   ├── class-wc-gateway-unionpay.php # WooCommerce gateway class
│   ├── class-wc-unionpay-blocks-support.php # Blocks checkout support
│   ├── class-unionpay-sdk.php        # Core SDK (signing, HTTP, etc.)
│   ├── class-unionpay-cert.php       # Certificate handling
│   └── class-unionpay-constants.php  # Constants and response codes
├── assets/
│   ├── js/unionpay-blocks.js         # Blocks checkout JavaScript
│   ├── css/admin.css                 # Admin styles
│   └── images/unionpay-logo.svg      # Payment method icon
├── certs/                            # Test certificates
│   ├── acp_test_sign.pfx             # Test signing certificate
│   ├── acp_test_enc.cer              # Test encryption certificate
│   ├── acp_test_middle.cer           # Test intermediate certificate
│   └── acp_test_root.cer             # Test root certificate
└── languages/                        # Translation files
```

## Troubleshooting

### Gateway not showing at checkout

1. Ensure the gateway is **enabled** in WooCommerce → Settings → Payments
2. Check if WooCommerce Blocks is being used (modern checkout)
3. Clear any caching plugins
4. Check browser console for JavaScript errors

### "Invalid field[orderId]" error

This occurs when the order ID format is invalid. The plugin now auto-generates valid order IDs. If you're using the `unionpay_order_id` filter, ensure your custom format:
- Is 8-32 characters long
- Contains only alphanumeric characters (A-Z, a-z, 0-9)
- No special characters (#, -, spaces, etc.)

### Signature verification failed

1. Ensure certificate password is correct
2. In test mode, password should be `000000`
3. Check certificate hasn't expired
4. Verify you're using the correct certificate for your environment

### Payment callbacks not working

1. Ensure callback URLs are publicly accessible
2. For local development, use ngrok or similar tunneling service
3. Configure custom callback URLs in settings
4. Check WooCommerce → Status → Logs for errors

### Debug Logging

Enable **Debug Log** in settings to capture detailed logs:
- View at **WooCommerce → Status → Logs**
- Look for `unionpay-gateway-*.log` files

## UnionPay API Reference

This plugin implements UnionPay's B2C Gateway (网关支付) API v5.1.0.

### Transaction Types

| Type | Code | Description |
|------|------|-------------|
| Consume | `01` | Standard payment |
| Query | `00` | Transaction status query |
| Refund | `04` | Refund transaction |

### Response Codes

| Code | Description |
|------|-------------|
| `00` | Success |
| `03` | Processing |
| `04` | Pending confirmation |
| `05` | Pending settlement |
| `10` | Invalid message format |
| `11` | Signature verification failed |
| `12` | Duplicate transaction |

For a complete list, see `includes/class-unionpay-constants.php`.

## Support

- **Issues**: Report bugs or request features via GitHub Issues
- **UnionPay Documentation**: [open.unionpay.com](https://open.unionpay.com)

## License

GPL v2 or later

## Changelog

### 1.0.0
- Initial release
- B2C gateway payment support
- WooCommerce Blocks integration
- Test mode with bundled certificates
- Customizable order ID formats
- Developer filter hooks
