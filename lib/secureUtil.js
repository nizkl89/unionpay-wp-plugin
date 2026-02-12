/**
 * Secure Utility Module
 * 安全工具模块
 * 
 * Cryptographic operations: hashing, signing, verification, encryption
 */

const crypto = require('crypto');
const forge = require('node-forge');
const certUtil = require('./certUtil');
const { getConfig } = require('../config/acp_sdk');

/**
 * Calculate SHA-256 hash of data
 * 计算SHA-256哈希值
 * @param {string|Buffer} data - Data to hash
 * @returns {string} Lowercase hex string of hash
 */
function sha256(data) {
  const hash = crypto.createHash('sha256');
  hash.update(data, 'utf8');
  return hash.digest('hex').toLowerCase();
}

/**
 * Calculate SHA-1 hash (used for some legacy operations)
 * 计算SHA-1哈希值
 */
function sha1(data) {
  const hash = crypto.createHash('sha1');
  hash.update(data, 'utf8');
  return hash.digest('hex').toLowerCase();
}

/**
 * Sign data using RSA-SHA256 with the merchant's private key
 * 使用RSA-SHA256签名数据
 * 
 * UnionPay signing process (signMethod=01, version=5.1.0):
 * 1. Build sorted query string: key1=value1&key2=value2...
 * 2. SHA-256 hash the string
 * 3. Sign the hash with RSA private key using SHA256withRSA
 * 4. Base64 encode the signature
 * 
 * @param {string} dataToSign - The data string to sign (already sorted query string)
 * @returns {string} Base64-encoded signature
 */
function signData(dataToSign) {
  const config = getConfig();
  
  // Step 1: SHA-256 hash the data
  const sha256Hash = sha256(dataToSign);
  
  if (config.debug) {
    console.log('[SecureUtil] Data to sign (first 200 chars):', dataToSign.substring(0, 200) + '...');
    console.log('[SecureUtil] SHA-256 hash:', sha256Hash);
  }
  
  // Step 2: Sign the hash with RSA private key
  const privateKey = certUtil.getSignPrivateKey();
  
  // Convert forge private key to PEM format for Node.js crypto
  const privateKeyPem = forge.pki.privateKeyToPem(privateKey);
  
  // Create signature using SHA256withRSA (RSASSA-PKCS1-v1_5)
  const sign = crypto.createSign('RSA-SHA256');
  sign.update(sha256Hash, 'utf8');
  const signature = sign.sign(privateKeyPem, 'base64');
  
  if (config.debug) {
    console.log('[SecureUtil] Signature (first 50 chars):', signature.substring(0, 50) + '...');
  }
  
  return signature;
}

/**
 * Verify signature from UnionPay response
 * 验证银联响应的签名
 * 
 * @param {Object} responseData - Response data object
 * @param {string} signPubKeyCert - Public key certificate from response (Base64 encoded)
 * @returns {boolean} True if signature is valid
 */
function verifySignature(responseData, signPubKeyCert) {
  const config = getConfig();
  
  if (!responseData.signature) {
    console.error('[SecureUtil] No signature in response');
    return false;
  }
  
  if (!signPubKeyCert) {
    console.error('[SecureUtil] No public key certificate for verification');
    return false;
  }
  
  try {
    // Parse the certificate from response
    const cert = certUtil.parseCertFromString(signPubKeyCert);
    const publicKey = cert.publicKey;
    const publicKeyPem = forge.pki.publicKeyToPem(publicKey);
    
    // Build the data string to verify (exclude signature field)
    const { signature, ...dataWithoutSig } = responseData;
    const sortedKeys = Object.keys(dataWithoutSig).sort();
    const dataToVerify = sortedKeys
      .filter(key => dataWithoutSig[key] !== '' && dataWithoutSig[key] !== null && dataWithoutSig[key] !== undefined)
      .map(key => `${key}=${dataWithoutSig[key]}`)
      .join('&');
    
    // SHA-256 hash the data
    const sha256Hash = sha256(dataToVerify);
    
    if (config.debug) {
      console.log('[SecureUtil] Data to verify (first 200 chars):', dataToVerify.substring(0, 200) + '...');
      console.log('[SecureUtil] SHA-256 hash for verification:', sha256Hash);
    }
    
    // Verify signature
    const verify = crypto.createVerify('RSA-SHA256');
    verify.update(sha256Hash, 'utf8');
    const isValid = verify.verify(publicKeyPem, signature, 'base64');
    
    if (config.debug) {
      console.log('[SecureUtil] Signature verification result:', isValid);
    }
    
    return isValid;
  } catch (error) {
    console.error('[SecureUtil] Signature verification error:', error.message);
    return false;
  }
}

/**
 * Encrypt sensitive data using UnionPay's encryption certificate
 * 使用银联加密证书加密敏感数据
 * 
 * Used for encrypting card numbers, CVN2, PIN, etc.
 * 
 * @param {string} data - Data to encrypt
 * @returns {string} Base64-encoded encrypted data
 */
function encryptData(data) {
  const publicKey = certUtil.getEncryptPublicKey();
  
  // RSA encrypt with PKCS1 padding
  const encrypted = publicKey.encrypt(data, 'RSA-OAEP', {
    md: forge.md.sha1.create(),
    mgf1: {
      md: forge.md.sha1.create(),
    },
  });
  
  return forge.util.encode64(encrypted);
}

/**
 * Encrypt data using RSA PKCS1 v1.5 padding (used by some UnionPay APIs)
 * 使用RSA PKCS1 v1.5填充加密数据
 */
function encryptDataPkcs1(data) {
  const publicKey = certUtil.getEncryptPublicKey();
  const publicKeyPem = forge.pki.publicKeyToPem(publicKey);
  
  const encrypted = crypto.publicEncrypt(
    {
      key: publicKeyPem,
      padding: crypto.constants.RSA_PKCS1_PADDING,
    },
    Buffer.from(data, 'utf8')
  );
  
  return encrypted.toString('base64');
}

/**
 * Base64 encode string
 */
function base64Encode(str) {
  return Buffer.from(str, 'utf8').toString('base64');
}

/**
 * Base64 decode string
 */
function base64Decode(str) {
  return Buffer.from(str, 'base64').toString('utf8');
}

/**
 * Generate random hex string
 */
function randomHex(length = 32) {
  return crypto.randomBytes(length / 2).toString('hex');
}

module.exports = {
  sha256,
  sha1,
  signData,
  verifySignature,
  encryptData,
  encryptDataPkcs1,
  base64Encode,
  base64Decode,
  randomHex,
};
