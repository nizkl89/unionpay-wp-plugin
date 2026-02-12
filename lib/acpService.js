/**
 * UnionPay ACP Service
 * 银联全渠道支付服务
 * 
 * Main service class for UnionPay gateway payment integration
 */

const axios = require('axios');
const { getConfig } = require('../config/acp_sdk');
const { PARAM, TXN_TYPE, TXN_SUB_TYPE, BIZ_TYPE, CHANNEL_TYPE, RESP_CODE, getResponseCodeInfo } = require('./constants');
const certUtil = require('./certUtil');
const secureUtil = require('./secureUtil');
const sdkUtil = require('./sdkUtil');

/**
 * Sign request parameters
 * 签名请求参数
 * 
 * @param {Object} params - Request parameters
 * @returns {Object} Parameters with signature and certId
 */
function sign(params) {
  const config = getConfig();
  
  // Add certificate ID
  const certId = certUtil.getSignCertId();
  params[PARAM.CERT_ID] = certId;
  
  // Build string to sign (sorted by key, exclude empty values)
  const signString = sdkUtil.buildSignString(params);
  
  // Generate signature
  const signature = secureUtil.signData(signString);
  params[PARAM.SIGNATURE] = signature;
  
  if (config.debug) {
    console.log('[AcpService] Request signed successfully');
    console.log(`[AcpService] CertId: ${certId}`);
  }
  
  return params;
}

/**
 * Verify response signature
 * 验证响应签名
 * 
 * @param {Object} responseData - Response data object
 * @returns {boolean} True if signature is valid
 */
function verify(responseData) {
  const config = getConfig();
  
  // Get the public key certificate from response
  const signPubKeyCert = responseData[PARAM.SIGN_PUB_KEY_CERT];
  
  if (!signPubKeyCert) {
    if (config.debug) {
      console.log('[AcpService] No signPubKeyCert in response, skipping verification');
    }
    // Some responses may not have signature (e.g., error responses)
    return true;
  }
  
  const isValid = secureUtil.verifySignature(responseData, signPubKeyCert);
  
  if (config.debug) {
    console.log(`[AcpService] Response signature verification: ${isValid ? 'PASSED' : 'FAILED'}`);
  }
  
  return isValid;
}

/**
 * Send HTTP POST request to UnionPay
 * 发送HTTP POST请求到银联
 * 
 * @param {string} url - API endpoint URL
 * @param {Object} params - Request parameters (will be signed)
 * @returns {Promise<Object>} Parsed response
 */
async function post(url, params) {
  const config = getConfig();
  
  // Generate request ID for tracking
  const requestId = `REQ-${Date.now()}-${Math.random().toString(36).substr(2, 6).toUpperCase()}`;
  const startTime = Date.now();
  
  // Sign the request
  const signedParams = sign({ ...params });
  
  // Build form data
  const formData = sdkUtil.buildQueryString(signedParams);
  
  if (config.debug) {
    console.log(`\n${'='.repeat(60)}`);
    console.log(`[AcpService][${requestId}] REQUEST`);
    console.log(`${'='.repeat(60)}`);
    console.log(`[AcpService][${requestId}] URL: ${url}`);
    console.log(`[AcpService][${requestId}] Method: POST`);
    console.log(`[AcpService][${requestId}] Timestamp: ${new Date().toISOString()}`);
    console.log(`[AcpService][${requestId}] Parameters:`);
    // Log params but mask sensitive data
    const logParams = { ...signedParams };
    if (logParams.signature) logParams.signature = logParams.signature.substring(0, 20) + '...';
    if (logParams.accNo) logParams.accNo = sdkUtil.maskSensitiveData(logParams.accNo);
    console.log(JSON.stringify(logParams, null, 2));
  }
  
  try {
    const response = await axios.post(url, formData, {
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
      },
      timeout: config.timeout,
      // Don't parse response as JSON
      transformResponse: [(data) => data],
    });
    
    const duration = Date.now() - startTime;
    
    // Parse response
    const responseData = sdkUtil.parseQueryString(response.data);
    
    // Get response code info
    const respCodeInfo = getResponseCodeInfo(responseData.respCode);
    
    if (config.debug) {
      console.log(`\n${'='.repeat(60)}`);
      console.log(`[AcpService][${requestId}] RESPONSE (${duration}ms)`);
      console.log(`${'='.repeat(60)}`);
      console.log(`[AcpService][${requestId}] HTTP Status: ${response.status}`);
      console.log(`[AcpService][${requestId}] Response Code: ${responseData.respCode}`);
      console.log(`[AcpService][${requestId}] Response Msg: ${responseData.respMsg}`);
      console.log(`[AcpService][${requestId}] Code Info: ${respCodeInfo.formatted}`);
      console.log(`[AcpService][${requestId}] Category: ${respCodeInfo.category}`);
    }
    
    // Verify response signature
    const isValid = verify(responseData);
    if (!isValid) {
      console.warn(`[AcpService][${requestId}] WARNING: Response signature verification failed!`);
      console.warn(`[AcpService][${requestId}] This could indicate a tampered response or certificate issue.`);
    }
    
    // If not success, log detailed warning
    if (responseData.respCode !== RESP_CODE.SUCCESS) {
      console.warn(`\n${'!'.repeat(60)}`);
      console.warn(`[AcpService][${requestId}] NON-SUCCESS RESPONSE`);
      console.warn(`${'!'.repeat(60)}`);
      console.warn(`[AcpService][${requestId}] Code: ${responseData.respCode}`);
      console.warn(`[AcpService][${requestId}] Message: ${responseData.respMsg}`);
      console.warn(`[AcpService][${requestId}] Description: ${respCodeInfo.formatted}`);
      console.warn(`[AcpService][${requestId}] Category: ${respCodeInfo.category}`);
      console.warn(`[AcpService][${requestId}] Full Response:`, JSON.stringify(responseData, null, 2));
      console.warn(`${'!'.repeat(60)}\n`);
    }
    
    return {
      success: responseData.respCode === RESP_CODE.SUCCESS,
      data: responseData,
      verified: isValid,
      requestId,
      duration,
      respCodeInfo,
    };
  } catch (error) {
    const duration = Date.now() - startTime;
    
    console.error(`\n${'X'.repeat(60)}`);
    console.error(`[AcpService][${requestId}] REQUEST FAILED (${duration}ms)`);
    console.error(`${'X'.repeat(60)}`);
    console.error(`[AcpService][${requestId}] Error Type: ${error.name}`);
    console.error(`[AcpService][${requestId}] Error Message: ${error.message}`);
    
    if (error.response) {
      console.error(`[AcpService][${requestId}] HTTP Status: ${error.response.status}`);
      console.error(`[AcpService][${requestId}] Response Data: ${error.response.data}`);
    } else if (error.code) {
      console.error(`[AcpService][${requestId}] Error Code: ${error.code}`);
    }
    
    if (error.code === 'ECONNREFUSED') {
      console.error(`[AcpService][${requestId}] Connection refused - UnionPay gateway may be unreachable`);
    } else if (error.code === 'ETIMEDOUT' || error.code === 'ECONNABORTED') {
      console.error(`[AcpService][${requestId}] Request timed out after ${config.timeout}ms`);
    }
    
    console.error(`${'X'.repeat(60)}\n`);
    
    throw error;
  }
}

/**
 * Front-end consume (payment) transaction
 * 前台消费交易（跳转到银联页面）
 * 
 * Returns HTML form that auto-submits to UnionPay payment page
 * 
 * @param {Object} options - Transaction options
 * @param {string} options.orderId - Order ID (unique)
 * @param {number|string} options.txnAmt - Amount in yuan (will be converted to cents)
 * @param {string} [options.orderDesc] - Order description
 * @param {string} [options.frontUrl] - Front callback URL (user redirect after payment)
 * @param {string} [options.backUrl] - Back callback URL (server notification)
 * @returns {string} HTML form string
 */
function frontConsume(options) {
  const config = getConfig();
  
  const {
    orderId = sdkUtil.generateOrderId(),
    txnAmt,
    orderDesc = '',
    frontUrl = config.frontUrl,
    backUrl = config.backUrl,
    channelType = CHANNEL_TYPE.PC,
  } = options;
  
  if (!txnAmt) {
    throw new Error('txnAmt is required');
  }
  
  // Generate txnTime
  const txnTime = sdkUtil.getTxnTime();
  
  // Build request parameters
  const params = {
    ...sdkUtil.getCommonParams({ [PARAM.TXN_TIME]: txnTime }),
    [PARAM.TXN_TYPE]: TXN_TYPE.CONSUME,
    [PARAM.TXN_SUB_TYPE]: TXN_SUB_TYPE.CONSUME,
    [PARAM.BIZ_TYPE]: BIZ_TYPE.B2C,
    [PARAM.CHANNEL_TYPE]: channelType,
    [PARAM.ORDER_ID]: orderId,
    [PARAM.TXN_AMT]: sdkUtil.formatAmount(txnAmt),
    [PARAM.FRONT_URL]: frontUrl,
    [PARAM.BACK_URL]: backUrl,
  };
  
  if (orderDesc) {
    params[PARAM.ORDER_DESC] = orderDesc;
  }
  
  // Sign the request
  const signedParams = sign(params);
  
  if (config.debug) {
    console.log('[AcpService] Front consume transaction:');
    console.log(`  - Order ID: ${orderId}`);
    console.log(`  - Amount: ¥${txnAmt}`);
    console.log(`  - Front URL: ${frontUrl}`);
    console.log(`  - Back URL: ${backUrl}`);
  }
  
  // Build auto-submit HTML form
  const html = sdkUtil.buildAutoSubmitForm(config.frontTransUrl, signedParams);
  
  // Return both html and txnTime for storage/query purposes
  return {
    html,
    orderId,
    txnTime,
    txnAmt: sdkUtil.formatAmount(txnAmt),
  };
}

/**
 * Query transaction status
 * 查询交易状态
 * 
 * @param {Object} options - Query options
 * @param {string} options.orderId - Original order ID
 * @param {string} options.txnTime - Original transaction time (YYYYMMDDHHmmss)
 * @returns {Promise<Object>} Query result
 */
async function query(options) {
  const config = getConfig();
  
  const { orderId, txnTime } = options;
  
  if (!orderId || !txnTime) {
    throw new Error('orderId and txnTime are required');
  }
  
  const params = {
    ...sdkUtil.getCommonParams(),
    [PARAM.TXN_TYPE]: TXN_TYPE.QUERY,
    [PARAM.TXN_SUB_TYPE]: TXN_SUB_TYPE.QUERY,
    [PARAM.BIZ_TYPE]: BIZ_TYPE.B2C,
    [PARAM.ORDER_ID]: orderId,
    [PARAM.TXN_TIME]: txnTime,
  };
  
  if (config.debug) {
    console.log('[AcpService] Query transaction:');
    console.log(`  - Order ID: ${orderId}`);
    console.log(`  - Txn Time: ${txnTime}`);
  }
  
  return post(config.queryTransUrl, params);
}

/**
 * Refund transaction
 * 退货交易
 * 
 * @param {Object} options - Refund options
 * @param {string} options.orderId - New refund order ID (unique)
 * @param {string} options.origQryId - Original transaction query ID (from payment response)
 * @param {number|string} options.txnAmt - Refund amount in yuan
 * @param {string} [options.backUrl] - Callback URL for refund notification
 * @returns {Promise<Object>} Refund result
 */
async function refund(options) {
  const config = getConfig();
  
  const {
    orderId = sdkUtil.generateOrderId('RF'),
    origQryId,
    txnAmt,
    backUrl = config.backUrl,
  } = options;
  
  if (!origQryId || !txnAmt) {
    throw new Error('origQryId and txnAmt are required');
  }
  
  const params = {
    ...sdkUtil.getCommonParams(),
    [PARAM.TXN_TYPE]: TXN_TYPE.REFUND,
    [PARAM.TXN_SUB_TYPE]: TXN_SUB_TYPE.DEFAULT,
    [PARAM.BIZ_TYPE]: BIZ_TYPE.B2C,
    [PARAM.CHANNEL_TYPE]: CHANNEL_TYPE.PC,
    [PARAM.ORDER_ID]: orderId,
    [PARAM.ORIG_QRY_ID]: origQryId,
    [PARAM.TXN_AMT]: sdkUtil.formatAmount(txnAmt),
    [PARAM.BACK_URL]: backUrl,
  };
  
  if (config.debug) {
    console.log('[AcpService] Refund transaction:');
    console.log(`  - Refund Order ID: ${orderId}`);
    console.log(`  - Original Query ID: ${origQryId}`);
    console.log(`  - Amount: ¥${txnAmt}`);
  }
  
  return post(config.backTransUrl, params);
}

/**
 * Consume undo (void/cancel transaction)
 * 消费撤销
 * 
 * @param {Object} options - Undo options
 * @param {string} options.orderId - New undo order ID (unique)
 * @param {string} options.origQryId - Original transaction query ID
 * @param {number|string} options.txnAmt - Transaction amount in yuan
 * @param {string} [options.backUrl] - Callback URL
 * @returns {Promise<Object>} Undo result
 */
async function consumeUndo(options) {
  const config = getConfig();
  
  const {
    orderId = sdkUtil.generateOrderId('UD'),
    origQryId,
    txnAmt,
    backUrl = config.backUrl,
  } = options;
  
  if (!origQryId || !txnAmt) {
    throw new Error('origQryId and txnAmt are required');
  }
  
  const params = {
    ...sdkUtil.getCommonParams(),
    [PARAM.TXN_TYPE]: TXN_TYPE.CONSUME_UNDO,
    [PARAM.TXN_SUB_TYPE]: TXN_SUB_TYPE.DEFAULT,
    [PARAM.BIZ_TYPE]: BIZ_TYPE.B2C,
    [PARAM.CHANNEL_TYPE]: CHANNEL_TYPE.PC,
    [PARAM.ORDER_ID]: orderId,
    [PARAM.ORIG_QRY_ID]: origQryId,
    [PARAM.TXN_AMT]: sdkUtil.formatAmount(txnAmt),
    [PARAM.BACK_URL]: backUrl,
  };
  
  if (config.debug) {
    console.log('[AcpService] Consume undo transaction:');
    console.log(`  - Undo Order ID: ${orderId}`);
    console.log(`  - Original Query ID: ${origQryId}`);
    console.log(`  - Amount: ¥${txnAmt}`);
  }
  
  return post(config.backTransUrl, params);
}

/**
 * Parse and verify callback notification
 * 解析并验证回调通知
 * 
 * Use this to handle both frontUrl and backUrl callbacks
 * 
 * @param {Object|string} data - Callback data (object or query string)
 * @returns {Object} Parsed and verified result
 */
function parseNotification(data) {
  const config = getConfig();
  
  // Parse if string
  const params = typeof data === 'string' ? sdkUtil.parseQueryString(data) : data;
  
  if (config.debug) {
    console.log('[AcpService] Received notification:');
    console.log(JSON.stringify(params, null, 2));
  }
  
  // Verify signature
  const isValid = verify(params);
  
  const result = {
    verified: isValid,
    success: params.respCode === RESP_CODE.SUCCESS,
    pending: sdkUtil.isResponsePending(params),
    data: params,
    orderId: params.orderId,
    queryId: params.queryId,
    respCode: params.respCode,
    respMsg: params.respMsg,
  };
  
  if (params.txnAmt) {
    result.txnAmt = sdkUtil.parseAmount(params.txnAmt);
  }
  
  return result;
}

/**
 * Get response message from response code
 * 根据响应码获取响应信息
 * 
 * @param {string} respCode - Response code
 * @param {string} [format='full'] - Output format: 'full', 'en', 'zh', 'object'
 * @returns {string|Object} Response message
 */
function getResponseMessage(respCode, format = 'full') {
  const info = getResponseCodeInfo(respCode);
  
  switch (format) {
    case 'en':
      return info.en;
    case 'zh':
      return info.zh;
    case 'object':
      return info;
    case 'full':
    default:
      return info.formatted;
  }
}

// Export all functions
module.exports = {
  // Core functions
  sign,
  verify,
  post,
  
  // Transaction functions
  frontConsume,
  query,
  refund,
  consumeUndo,
  
  // Callback handling
  parseNotification,
  
  // Utilities
  getResponseMessage,
  
  // Re-export utilities for convenience
  utils: sdkUtil,
  certs: certUtil,
  secure: secureUtil,
  constants: require('./constants'),
};
