/**
 * UnionPay SDK Test Script
 * 银联SDK测试脚本
 * 
 * This script tests the SDK implementation:
 * 1. Certificate loading
 * 2. Signing functionality
 * 3. Query API call (to verify connection)
 * 4. Payment form generation
 * 
 * Usage:
 *   npm test
 *   # or
 *   node test.js
 */

const fs = require('fs');
const path = require('path');

console.log('========================================');
console.log('UnionPay SDK Test Suite');
console.log('银联SDK测试套件');
console.log('========================================\n');

// Test counters
let passed = 0;
let failed = 0;

function test(name, fn) {
  try {
    fn();
    console.log(`✓ ${name}`);
    passed++;
  } catch (error) {
    console.log(`✗ ${name}`);
    console.log(`  Error: ${error.message}`);
    failed++;
  }
}

async function testAsync(name, fn) {
  try {
    await fn();
    console.log(`✓ ${name}`);
    passed++;
  } catch (error) {
    console.log(`✗ ${name}`);
    console.log(`  Error: ${error.message}`);
    failed++;
  }
}

async function runTests() {
  // ==================== Test 1: Module Loading ====================
  console.log('\n--- Module Loading ---');
  
  let acpService, certUtil, secureUtil, sdkUtil, constants, config;
  
  test('Load acpService module', () => {
    acpService = require('./lib/acpService');
    if (!acpService) throw new Error('Module is undefined');
  });
  
  test('Load certUtil module', () => {
    certUtil = require('./lib/certUtil');
    if (!certUtil) throw new Error('Module is undefined');
  });
  
  test('Load secureUtil module', () => {
    secureUtil = require('./lib/secureUtil');
    if (!secureUtil) throw new Error('Module is undefined');
  });
  
  test('Load sdkUtil module', () => {
    sdkUtil = require('./lib/sdkUtil');
    if (!sdkUtil) throw new Error('Module is undefined');
  });
  
  test('Load constants module', () => {
    constants = require('./lib/constants');
    if (!constants) throw new Error('Module is undefined');
  });
  
  test('Load config module', () => {
    config = require('./config/acp_sdk');
    if (!config) throw new Error('Module is undefined');
  });

  // ==================== Test 2: Configuration ====================
  console.log('\n--- Configuration ---');
  
  test('Get SDK configuration', () => {
    const cfg = config.getConfig();
    if (!cfg.merId) throw new Error('Merchant ID not configured');
    if (!cfg.signCertPath) throw new Error('Sign cert path not configured');
    console.log(`  Merchant ID: ${cfg.merId}`);
    console.log(`  Environment: ${cfg.environment}`);
  });

  // ==================== Test 3: Certificate Loading ====================
  console.log('\n--- Certificate Loading ---');
  
  test('Load signing certificate (PFX)', () => {
    const { cert, privateKey, certId } = certUtil.loadSignCert();
    if (!cert) throw new Error('Certificate not loaded');
    if (!privateKey) throw new Error('Private key not loaded');
    if (!certId) throw new Error('Certificate ID not extracted');
    console.log(`  Certificate ID: ${certId}`);
  });
  
  test('Get sign certificate ID', () => {
    const certId = certUtil.getSignCertId();
    if (!certId) throw new Error('Certificate ID is empty');
    if (certId.length < 5) throw new Error('Certificate ID seems too short');
  });
  
  test('Load encryption certificate (CER)', () => {
    const { cert, certId } = certUtil.loadEncryptCert();
    if (!cert) throw new Error('Certificate not loaded');
    if (!certId) throw new Error('Certificate ID not extracted');
    console.log(`  Encrypt Cert ID: ${certId}`);
  });

  // ==================== Test 4: Utility Functions ====================
  console.log('\n--- Utility Functions ---');
  
  test('Generate transaction time', () => {
    const txnTime = sdkUtil.getTxnTime();
    if (txnTime.length !== 14) throw new Error(`Invalid txnTime length: ${txnTime.length}`);
    if (!/^\d{14}$/.test(txnTime)) throw new Error(`Invalid txnTime format: ${txnTime}`);
    console.log(`  Txn Time: ${txnTime}`);
  });
  
  test('Generate order ID', () => {
    const orderId = sdkUtil.generateOrderId();
    if (orderId.length < 10) throw new Error('Order ID too short');
    console.log(`  Order ID: ${orderId}`);
  });
  
  test('Build sign string', () => {
    const params = { b: '2', a: '1', c: '', signature: 'skip' };
    const signStr = sdkUtil.buildSignString(params);
    if (signStr !== 'a=1&b=2') throw new Error(`Unexpected result: ${signStr}`);
  });
  
  test('Format amount (yuan to cents)', () => {
    const cents = sdkUtil.formatAmount(1.23);
    if (cents !== '123') throw new Error(`Expected 123, got ${cents}`);
  });
  
  test('Parse amount (cents to yuan)', () => {
    const yuan = sdkUtil.parseAmount('123');
    if (yuan !== 1.23) throw new Error(`Expected 1.23, got ${yuan}`);
  });

  // ==================== Test 5: Cryptographic Functions ====================
  console.log('\n--- Cryptographic Functions ---');
  
  test('SHA-256 hash', () => {
    const hash = secureUtil.sha256('test');
    const expected = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';
    if (hash !== expected) throw new Error(`Hash mismatch: ${hash}`);
  });
  
  test('Sign data', () => {
    const testData = 'accessType=0&bizType=000201&merId=777290058110048';
    const signature = secureUtil.signData(testData);
    if (!signature) throw new Error('Signature is empty');
    if (signature.length < 100) throw new Error('Signature seems too short');
    console.log(`  Signature (first 50): ${signature.substring(0, 50)}...`);
  });
  
  test('Base64 encode/decode', () => {
    const original = 'Hello, UnionPay! 银联支付';
    const encoded = secureUtil.base64Encode(original);
    const decoded = secureUtil.base64Decode(encoded);
    if (decoded !== original) throw new Error('Encode/decode mismatch');
  });

  // ==================== Test 6: ACP Service ====================
  console.log('\n--- ACP Service ---');
  
  test('Sign request parameters', () => {
    const params = {
      version: '5.1.0',
      encoding: 'UTF-8',
      signMethod: '01',
      txnType: '00',
      txnSubType: '00',
      bizType: '000201',
      accessType: '0',
      merId: '777290058110048',
      orderId: 'TEST123456',
      txnTime: '20260212120000',
    };
    
    const signed = acpService.sign(params);
    if (!signed.signature) throw new Error('Signature not added');
    if (!signed.certId) throw new Error('CertId not added');
    console.log(`  Signature added: Yes`);
    console.log(`  CertId added: ${signed.certId}`);
  });
  
  test('Generate front consume HTML form', () => {
    const html = acpService.frontConsume({
      orderId: 'TEST' + Date.now(),
      txnAmt: 0.01,
    });
    
    if (!html.includes('<form')) throw new Error('HTML form not generated');
    if (!html.includes('signature')) throw new Error('Signature not in form');
    if (!html.includes('gateway.test.95516.com')) throw new Error('Wrong gateway URL');
    console.log(`  HTML form generated: ${html.length} bytes`);
  });

  // ==================== Test 7: API Call (Query) ====================
  console.log('\n--- API Call (Query) ---');
  
  await testAsync('Send query request to UnionPay test server', async () => {
    const orderId = sdkUtil.generateOrderId('TEST');
    const txnTime = sdkUtil.getTxnTime();
    
    console.log(`  Order ID: ${orderId}`);
    console.log(`  Txn Time: ${txnTime}`);
    
    const result = await acpService.query({
      orderId,
      txnTime,
    });
    
    console.log(`  Response Code: ${result.data.respCode}`);
    console.log(`  Response Msg: ${result.data.respMsg || acpService.getResponseMessage(result.data.respCode)}`);
    
    // For a non-existent order, we expect respCode '34' (original transaction not found)
    // or '00' (success with no data), depending on UnionPay's response
    if (!result.data.respCode) {
      throw new Error('No response code received');
    }
  });

  // ==================== Summary ====================
  console.log('\n========================================');
  console.log('Test Summary');
  console.log('========================================');
  console.log(`Passed: ${passed}`);
  console.log(`Failed: ${failed}`);
  console.log(`Total:  ${passed + failed}`);
  console.log('');
  
  if (failed === 0) {
    console.log('All tests passed! The SDK is ready to use.');
    console.log('');
    console.log('Next steps:');
    console.log('1. Run: node examples/frontConsume.js');
    console.log('2. Open payment.html in browser');
    console.log('3. Complete test payment with test card');
    console.log('');
    console.log('Test Card Info:');
    console.log('  Card: 6216261000000000018');
    console.log('  Phone: 13552535506');
    console.log('  CVN2: 123');
    console.log('  Expiry: 1225');
    console.log('  SMS: 111111');
  } else {
    console.log(`${failed} test(s) failed. Please check the errors above.`);
    process.exit(1);
  }
}

// Run tests
runTests().catch(error => {
  console.error('Test runner error:', error);
  process.exit(1);
});
