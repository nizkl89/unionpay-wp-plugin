/**
 * SDK Utility Module
 * SDK工具模块
 * 
 * General utility functions for parameter handling
 */

const { PARAM } = require('./constants');
const { getConfig } = require('../config/acp_sdk');

/**
 * Get current timestamp in UnionPay format: YYYYMMDDHHmmss
 * 获取当前时间戳（银联格式）
 * @returns {string} Formatted timestamp
 */
function getTxnTime() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  const hours = String(now.getHours()).padStart(2, '0');
  const minutes = String(now.getMinutes()).padStart(2, '0');
  const seconds = String(now.getSeconds()).padStart(2, '0');
  
  return `${year}${month}${day}${hours}${minutes}${seconds}`;
}

/**
 * Generate order ID: timestamp + random suffix
 * 生成订单号
 * @param {string} prefix - Optional prefix
 * @returns {string} Order ID
 */
function generateOrderId(prefix = '') {
  const timestamp = getTxnTime();
  const random = Math.random().toString(36).substring(2, 8).toUpperCase();
  return `${prefix}${timestamp}${random}`;
}

/**
 * Build sorted query string from parameters
 * 构建排序后的查询字符串（用于签名）
 * 
 * Rules:
 * 1. Sort by ASCII key order
 * 2. Exclude empty values
 * 3. Exclude 'signature' field
 * 4. Format: key1=value1&key2=value2...
 * 
 * @param {Object} params - Parameters object
 * @returns {string} Sorted query string
 */
function buildSignString(params) {
  const keys = Object.keys(params).sort();
  
  const pairs = keys
    .filter(key => {
      // Exclude signature field
      if (key === PARAM.SIGNATURE) return false;
      
      // Exclude empty values
      const value = params[key];
      return value !== '' && value !== null && value !== undefined;
    })
    .map(key => `${key}=${params[key]}`);
  
  return pairs.join('&');
}

/**
 * Parse URL query string to object
 * 解析URL查询字符串为对象
 * @param {string} queryString - Query string (with or without leading ?)
 * @returns {Object} Parsed parameters
 */
function parseQueryString(queryString) {
  const params = {};
  
  // Remove leading ? if present
  const qs = queryString.startsWith('?') ? queryString.slice(1) : queryString;
  
  if (!qs) return params;
  
  qs.split('&').forEach(pair => {
    const [key, ...valueParts] = pair.split('=');
    if (key) {
      // Handle values that may contain '='
      const value = valueParts.join('=');
      params[decodeURIComponent(key)] = decodeURIComponent(value || '');
    }
  });
  
  return params;
}

/**
 * Build URL query string from object
 * 将对象构建为URL查询字符串
 * @param {Object} params - Parameters object
 * @returns {string} URL encoded query string
 */
function buildQueryString(params) {
  return Object.keys(params)
    .filter(key => params[key] !== '' && params[key] !== null && params[key] !== undefined)
    .map(key => `${encodeURIComponent(key)}=${encodeURIComponent(params[key])}`)
    .join('&');
}

/**
 * Build HTML form for front-end transaction (redirect to UnionPay)
 * 构建前端交易HTML表单（跳转到银联支付页面）
 * 
 * @param {string} actionUrl - Form action URL
 * @param {Object} params - Form parameters
 * @returns {string} HTML form string
 */
function buildAutoSubmitForm(actionUrl, params) {
  const inputFields = Object.keys(params)
    .filter(key => params[key] !== '' && params[key] !== null && params[key] !== undefined)
    .map(key => {
      const value = String(params[key]).replace(/"/g, '&quot;');
      return `    <input type="hidden" name="${key}" value="${value}" />`;
    })
    .join('\n');

  return `<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UnionPay Payment - 银联支付</title>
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
    <p>正在跳转到银联支付页面...</p>
  </div>
  <form id="pay_form" action="${actionUrl}" method="post" style="display:none;">
${inputFields}
  </form>
  <script>
    document.getElementById('pay_form').submit();
  </script>
</body>
</html>`;
}

/**
 * Format amount for UnionPay (in cents/分)
 * 格式化金额（转为分）
 * @param {number|string} amount - Amount in yuan (元)
 * @returns {string} Amount in cents (分)
 */
function formatAmount(amount) {
  const yuan = parseFloat(amount);
  if (isNaN(yuan)) {
    throw new Error(`Invalid amount: ${amount}`);
  }
  // Convert to cents and ensure no decimal
  return Math.round(yuan * 100).toString();
}

/**
 * Parse amount from UnionPay format (cents to yuan)
 * 解析银联金额格式（分转元）
 * @param {string|number} cents - Amount in cents
 * @returns {number} Amount in yuan
 */
function parseAmount(cents) {
  return parseInt(cents, 10) / 100;
}

/**
 * Check if response indicates success
 * 检查响应是否成功
 * @param {Object} response - Response object
 * @returns {boolean} True if successful
 */
function isResponseSuccess(response) {
  const respCode = response.respCode || response[PARAM.RESP_CODE];
  return respCode === '00';
}

/**
 * Check if response indicates pending/processing
 * 检查响应是否处理中
 * @param {Object} response - Response object
 * @returns {boolean} True if pending
 */
function isResponsePending(response) {
  const respCode = response.respCode || response[PARAM.RESP_CODE];
  return ['03', '04', '05'].includes(respCode);
}

/**
 * Get common request parameters
 * 获取通用请求参数
 * @param {Object} overrides - Parameters to override defaults
 * @returns {Object} Common parameters
 */
function getCommonParams(overrides = {}) {
  const config = getConfig();
  
  return {
    [PARAM.VERSION]: config.version,
    [PARAM.ENCODING]: config.encoding,
    [PARAM.SIGN_METHOD]: config.signMethod,
    [PARAM.MER_ID]: config.merId,
    [PARAM.ACCESS_TYPE]: '0', // Default: merchant direct
    [PARAM.CURRENCY_CODE]: '344', // HKD (Hong Kong Dollar)
    [PARAM.TXN_TIME]: getTxnTime(),
    ...overrides,
  };
}

/**
 * Mask sensitive data for logging
 * 掩码敏感数据用于日志
 * @param {string} data - Data to mask
 * @param {number} visibleChars - Number of visible characters at start and end
 * @returns {string} Masked data
 */
function maskSensitiveData(data, visibleChars = 4) {
  if (!data || data.length <= visibleChars * 2) {
    return '****';
  }
  const start = data.substring(0, visibleChars);
  const end = data.substring(data.length - visibleChars);
  const masked = '*'.repeat(Math.min(data.length - visibleChars * 2, 8));
  return `${start}${masked}${end}`;
}

module.exports = {
  getTxnTime,
  generateOrderId,
  buildSignString,
  parseQueryString,
  buildQueryString,
  buildAutoSubmitForm,
  formatAmount,
  parseAmount,
  isResponseSuccess,
  isResponsePending,
  getCommonParams,
  maskSensitiveData,
};
