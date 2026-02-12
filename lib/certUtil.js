/**
 * Certificate Utility Module
 * 证书工具模块
 * 
 * Handles loading and parsing of PFX/P12 and CER certificates
 */

const fs = require('fs');
const forge = require('node-forge');
const { getConfig } = require('../config/acp_sdk');

// Cache for loaded certificates
const certCache = {
  signCert: null,
  signPrivateKey: null,
  signCertId: null,
  encryptCert: null,
  encryptCertId: null,
  verifyCerts: null,
};

/**
 * Load signing certificate (PFX/P12 format)
 * 加载签名证书（PFX格式，包含私钥）
 */
function loadSignCert() {
  if (certCache.signCert && certCache.signPrivateKey) {
    return {
      cert: certCache.signCert,
      privateKey: certCache.signPrivateKey,
      certId: certCache.signCertId,
    };
  }

  const config = getConfig();
  const pfxPath = config.signCertPath;
  const password = config.signCertPassword;

  if (!fs.existsSync(pfxPath)) {
    throw new Error(`Signing certificate not found: ${pfxPath}`);
  }

  const pfxBuffer = fs.readFileSync(pfxPath);
  const pfxBase64 = pfxBuffer.toString('base64');
  const pfxDer = forge.util.decode64(pfxBase64);
  const pfxAsn1 = forge.asn1.fromDer(pfxDer);
  
  const pfx = forge.pkcs12.pkcs12FromAsn1(pfxAsn1, password);
  
  // Extract certificate
  const certBags = pfx.getBags({ bagType: forge.pki.oids.certBag });
  const certBag = certBags[forge.pki.oids.certBag];
  
  if (!certBag || certBag.length === 0) {
    throw new Error('No certificate found in PFX file');
  }

  const cert = certBag[0].cert;
  
  // Extract private key
  const keyBags = pfx.getBags({ bagType: forge.pki.oids.pkcs8ShroudedKeyBag });
  const keyBag = keyBags[forge.pki.oids.pkcs8ShroudedKeyBag];
  
  if (!keyBag || keyBag.length === 0) {
    throw new Error('No private key found in PFX file');
  }

  const privateKey = keyBag[0].key;
  
  // Get certificate serial number (certId)
  // UnionPay uses the decimal string of serial number
  const serialHex = cert.serialNumber;
  const certId = BigInt('0x' + serialHex).toString(10);

  // Cache the results
  certCache.signCert = cert;
  certCache.signPrivateKey = privateKey;
  certCache.signCertId = certId;

  if (config.debug) {
    console.log('[CertUtil] Loaded signing certificate:');
    console.log(`  - Subject: ${cert.subject.getField('CN')?.value || 'N/A'}`);
    console.log(`  - Serial Number: ${certId}`);
    console.log(`  - Valid From: ${cert.validity.notBefore}`);
    console.log(`  - Valid To: ${cert.validity.notAfter}`);
  }

  return {
    cert,
    privateKey,
    certId,
  };
}

/**
 * Get signing certificate ID (serial number)
 * 获取签名证书ID（序列号）
 */
function getSignCertId() {
  const { certId } = loadSignCert();
  return certId;
}

/**
 * Get signing private key
 * 获取签名私钥
 */
function getSignPrivateKey() {
  const { privateKey } = loadSignCert();
  return privateKey;
}

/**
 * Load encryption certificate (CER format)
 * 加载加密证书（CER格式，用于加密敏感数据）
 */
function loadEncryptCert() {
  if (certCache.encryptCert) {
    return {
      cert: certCache.encryptCert,
      certId: certCache.encryptCertId,
    };
  }

  const config = getConfig();
  const cerPath = config.encryptCertPath;

  if (!fs.existsSync(cerPath)) {
    throw new Error(`Encryption certificate not found: ${cerPath}`);
  }

  const cerPem = fs.readFileSync(cerPath, 'utf8');
  const cert = forge.pki.certificateFromPem(cerPem);
  
  // Get certificate serial number
  const serialHex = cert.serialNumber;
  const certId = BigInt('0x' + serialHex).toString(10);

  certCache.encryptCert = cert;
  certCache.encryptCertId = certId;

  if (config.debug) {
    console.log('[CertUtil] Loaded encryption certificate:');
    console.log(`  - Subject: ${cert.subject.getField('CN')?.value || 'N/A'}`);
    console.log(`  - Serial Number: ${certId}`);
  }

  return {
    cert,
    certId,
  };
}

/**
 * Get encryption certificate ID
 * 获取加密证书ID
 */
function getEncryptCertId() {
  const { certId } = loadEncryptCert();
  return certId;
}

/**
 * Get encryption public key
 * 获取加密公钥
 */
function getEncryptPublicKey() {
  const { cert } = loadEncryptCert();
  return cert.publicKey;
}

/**
 * Load verification certificates (CA chain)
 * 加载验签证书链
 */
function loadVerifyCerts() {
  if (certCache.verifyCerts) {
    return certCache.verifyCerts;
  }

  const config = getConfig();
  const certs = [];

  // Load middle CA certificate
  if (config.middleCertPath && fs.existsSync(config.middleCertPath)) {
    const middlePem = fs.readFileSync(config.middleCertPath, 'utf8');
    const middleCert = forge.pki.certificateFromPem(middlePem);
    certs.push(middleCert);
  }

  // Load root CA certificate
  if (config.rootCertPath && fs.existsSync(config.rootCertPath)) {
    const rootPem = fs.readFileSync(config.rootCertPath, 'utf8');
    const rootCert = forge.pki.certificateFromPem(rootPem);
    certs.push(rootCert);
  }

  certCache.verifyCerts = certs;

  if (config.debug) {
    console.log(`[CertUtil] Loaded ${certs.length} verification certificates`);
  }

  return certs;
}

/**
 * Parse certificate from PEM or Base64 string
 * 从PEM或Base64字符串解析证书
 */
function parseCertFromString(certString) {
  try {
    // Check if it's already PEM format
    if (certString.includes('-----BEGIN CERTIFICATE-----')) {
      return forge.pki.certificateFromPem(certString);
    }
    
    // Try to decode as Base64 DER
    const derBytes = forge.util.decode64(certString);
    const asn1 = forge.asn1.fromDer(derBytes);
    return forge.pki.certificateFromAsn1(asn1);
  } catch (e) {
    throw new Error(`Failed to parse certificate: ${e.message}`);
  }
}

/**
 * Get certificate serial number from cert string
 * 从证书字符串获取序列号
 */
function getCertIdFromCertString(certString) {
  const cert = parseCertFromString(certString);
  const serialHex = cert.serialNumber;
  return BigInt('0x' + serialHex).toString(10);
}

/**
 * Clear certificate cache
 * 清除证书缓存
 */
function clearCache() {
  certCache.signCert = null;
  certCache.signPrivateKey = null;
  certCache.signCertId = null;
  certCache.encryptCert = null;
  certCache.encryptCertId = null;
  certCache.verifyCerts = null;
}

module.exports = {
  loadSignCert,
  getSignCertId,
  getSignPrivateKey,
  loadEncryptCert,
  getEncryptCertId,
  getEncryptPublicKey,
  loadVerifyCerts,
  parseCertFromString,
  getCertIdFromCertString,
  clearCache,
};
