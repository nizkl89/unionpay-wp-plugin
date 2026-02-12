/**
 * Front Consume Example - 前台消费交易示例
 * 
 * This example demonstrates how to create a payment transaction
 * that redirects users to UnionPay's payment page.
 * 
 * Usage:
 *   node examples/frontConsume.js
 * 
 * This will generate an HTML file that you can open in a browser
 * to be redirected to the UnionPay test payment page.
 */

const fs = require('fs');
const path = require('path');
const acpService = require('../lib/acpService');

// Generate a unique order ID
const orderId = acpService.utils.generateOrderId();

console.log('========================================');
console.log('UnionPay Front Consume Example');
console.log('银联前台消费交易示例');
console.log('========================================\n');

// Create payment request
console.log('Creating payment request...\n');

try {
  const html = acpService.frontConsume({
    orderId: orderId,
    txnAmt: 0.01,  // Amount in yuan (1 cent for testing)
    frontUrl: 'http://localhost:3000/unionpay/front-notify',
    backUrl: 'http://localhost:3000/unionpay/back-notify',
  });

  // Save to HTML file
  const outputPath = path.join(__dirname, '..', 'payment.html');
  fs.writeFileSync(outputPath, html, 'utf8');

  console.log('Payment request created successfully!\n');
  console.log('Transaction Details:');
  console.log(`  Order ID: ${orderId}`);
  console.log(`  Amount: ¥0.01`);
  console.log(`  Environment: Test (测试环境)`);
  console.log(`  Merchant ID: 777290058110048`);
  console.log('');
  console.log(`HTML form saved to: ${outputPath}`);
  console.log('');
  console.log('Next steps:');
  console.log('1. Open payment.html in your browser');
  console.log('2. You will be redirected to UnionPay test payment page');
  console.log('3. Use test card numbers to complete payment');
  console.log('');
  console.log('Test Card Information (测试卡号):');
  console.log('  Card Number: 6216261000000000018');
  console.log('  Phone: 13552535506');
  console.log('  CVN2: 123');
  console.log('  Expiry: 1225 (December 2025)');
  console.log('  SMS Code: 111111 (or 123456)');
  console.log('');
  console.log('========================================');
  console.log('Save this Order ID for query later:');
  console.log(`  ${orderId}`);
  console.log('========================================');

} catch (error) {
  console.error('Error creating payment:', error.message);
  process.exit(1);
}
