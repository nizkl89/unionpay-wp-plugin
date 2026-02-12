/**
 * UnionPay ACP SDK Configuration
 * 银联全渠道支付SDK配置
 * 
 * Configuration is loaded from environment variables (.env file)
 * See .env.example for available options
 */

// Load environment variables from .env file
require('dotenv').config();

const path = require('path');

// Base directory for certificates
const CERT_DIR = path.join(__dirname, '..', 'certs');

/**
 * Resolve certificate path - handles both relative and absolute paths
 */
function resolveCertPath(certPath, defaultPath) {
  if (!certPath) return defaultPath;
  
  // If it's an absolute path, use it directly
  if (path.isAbsolute(certPath)) {
    return certPath;
  }
  
  // If it contains a directory separator (e.g., "certs/file.pfx" or "./certs/file.pfx")
  // resolve relative to project root
  if (certPath.includes('/') || certPath.includes('\\')) {
    // Remove leading ./ if present, then resolve from project root
    const cleanPath = certPath.replace(/^\.\//, '');
    return path.resolve(__dirname, '..', cleanPath);
  }
  
  // Otherwise, assume it's just a filename in the certs directory
  return path.join(CERT_DIR, certPath);
}

const config = {
  // ==================== Environment Settings ====================
  // Set to 'test' or 'production' via UNIONPAY_ENV
  environment: process.env.UNIONPAY_ENV || 'test',

  // ==================== Test Environment (测试环境) ====================
  // Test mode ALWAYS uses default test credentials (ignores .env merchant/cert settings)
  test: {
    // Merchant ID (商户号) - Always use UnionPay test merchant
    merId: '777290058110048',

    // API URLs
    frontTransUrl: 'https://gateway.test.95516.com/gateway/api/frontTransReq.do',
    backTransUrl: 'https://gateway.test.95516.com/gateway/api/backTransReq.do',
    queryTransUrl: 'https://gateway.test.95516.com/gateway/api/queryTrans.do',
    fileTransUrl: 'https://filedownload.test.95516.com/',

    // Signing certificate (签名证书) - Always use test certificate
    signCertPath: path.join(CERT_DIR, 'acp_test_sign.pfx'),
    signCertPassword: '000000',

    // Encryption certificate (加密证书) - for encrypting sensitive data
    encryptCertPath: path.join(CERT_DIR, 'acp_test_enc.cer'),

    // Verification certificates (验签证书) - CA chain for verifying UnionPay responses
    middleCertPath: path.join(CERT_DIR, 'acp_test_middle.cer'),
    rootCertPath: path.join(CERT_DIR, 'acp_test_root.cer'),
  },

  // ==================== Production Environment (生产环境) ====================
  production: {
    // Merchant ID (商户号) - From environment variable
    merId: process.env.UNIONPAY_MERCHANT_ID || '',

    // API URLs
    frontTransUrl: 'https://gateway.95516.com/gateway/api/frontTransReq.do',
    backTransUrl: 'https://gateway.95516.com/gateway/api/backTransReq.do',
    queryTransUrl: 'https://gateway.95516.com/gateway/api/queryTrans.do',
    fileTransUrl: 'https://filedownload.95516.com/',

    // Signing certificate (签名证书) - From environment variable
    signCertPath: resolveCertPath(process.env.UNIONPAY_SIGN_CERT_PATH, path.join(CERT_DIR, 'merchant_sign.pfx')),
    signCertPassword: process.env.UNIONPAY_SIGN_CERT_PASSWORD || '',

    // Encryption certificate (加密证书)
    encryptCertPath: path.join(CERT_DIR, 'acp_prod_enc.cer'),

    // Verification certificates (验签证书)
    middleCertPath: path.join(CERT_DIR, 'acp_prod_middle.cer'),
    rootCertPath: path.join(CERT_DIR, 'acp_prod_root.cer'),
  },

  // ==================== Common Settings ====================
  // API version
  version: '5.1.0',

  // Encoding
  encoding: 'UTF-8',

  // Signature method: 01 = RSA-SHA256
  signMethod: '01',

  // Certificate type: 01 = RSA
  certType: '01',

  // Default callback URLs (can be overridden via environment or per transaction)
  frontUrl: process.env.UNIONPAY_FRONT_URL || 'http://localhost:3000/unionpay/front-notify',
  backUrl: process.env.UNIONPAY_BACK_URL || 'http://localhost:3000/unionpay/back-notify',

  // Request timeout in milliseconds
  timeout: 30000,

  // Enable debug logging
  debug: process.env.UNIONPAY_DEBUG === 'true' || process.env.UNIONPAY_DEBUG === '1' || true,
};

/**
 * Get configuration for current environment
 */
function getConfig() {
  const env = config.environment;
  const envConfig = config[env];

  if (!envConfig) {
    throw new Error(`Unknown environment: ${env}`);
  }

  // Validate production config
  if (env === 'production') {
    if (!envConfig.merId) {
      throw new Error('UNIONPAY_MERCHANT_ID is required for production environment');
    }
    if (!envConfig.signCertPassword) {
      throw new Error('UNIONPAY_SIGN_CERT_PASSWORD is required for production environment');
    }
  }

  return {
    ...config,
    ...envConfig,
  };
}

/**
 * Print current configuration (masking sensitive data)
 */
function printConfig() {
  const cfg = getConfig();
  console.log('UnionPay SDK Configuration:');
  console.log(`  Environment: ${cfg.environment}`);
  console.log(`  Merchant ID: ${cfg.merId}`);
  console.log(`  Sign Cert Path: ${cfg.signCertPath}`);
  console.log(`  Sign Cert Password: ${'*'.repeat(cfg.signCertPassword?.length || 0) || '(not set)'}`);
  console.log(`  Front URL: ${cfg.frontUrl}`);
  console.log(`  Back URL: ${cfg.backUrl}`);
  console.log(`  Debug: ${cfg.debug}`);
}

module.exports = {
  config,
  getConfig,
  printConfig,
};
