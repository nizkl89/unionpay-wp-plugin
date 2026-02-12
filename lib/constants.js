/**
 * UnionPay SDK Constants
 * 银联SDK常量定义
 */

// Field names (参数名称)
const PARAM = {
  // Request parameters
  VERSION: 'version',
  ENCODING: 'encoding',
  SIGN_METHOD: 'signMethod',
  SIGNATURE: 'signature',
  TXN_TYPE: 'txnType',
  TXN_SUB_TYPE: 'txnSubType',
  BIZ_TYPE: 'bizType',
  ACCESS_TYPE: 'accessType',
  MER_ID: 'merId',
  MER_ABBR: 'merAbbr',
  MER_CAT_CODE: 'merCatCode',
  MER_NAME: 'merName',
  ACCT_NO: 'accNo',
  ACCT_TYPE: 'accType',
  TXN_TIME: 'txnTime',
  TXN_AMT: 'txnAmt',
  CURRENCY_CODE: 'currencyCode',
  ORDER_ID: 'orderId',
  ORDER_DESC: 'orderDesc',
  QUERY_ID: 'queryId',
  ORIG_QRY_ID: 'origQryId',
  REQ_RESERVED: 'reqReserved',
  RESERVED: 'reserved',
  FRONT_URL: 'frontUrl',
  BACK_URL: 'backUrl',
  CHANNEL_TYPE: 'channelType',
  CERT_ID: 'certId',
  CERT_TYPE: 'certType',
  ENCRYPT_CERT_ID: 'encryptCertId',
  
  // Response parameters
  RESP_CODE: 'respCode',
  RESP_MSG: 'respMsg',
  SIGN_PUB_KEY_CERT: 'signPubKeyCert',
  
  // Customer info
  CUSTOMER_INFO: 'customerInfo',
  CUSTOMER_NM: 'customerNm',
  CERT_IF_TP: 'certifTp',
  CERT_IF_ID: 'certifId',
  SMS_CODE: 'smsCode',
  PIN: 'pin',
  CVN2: 'cvn2',
  EXPIRED: 'expired',
  PHONE_NO: 'phoneNo',
  
  // Encryption
  ENCRYPT_DATA: 'encryptData',
  ACCT_NO_ENC: 'accNoEnc',
};

// Transaction types (交易类型)
const TXN_TYPE = {
  CONSUME: '01',          // 消费
  PRE_AUTH: '02',         // 预授权
  PRE_AUTH_FINISH: '03',  // 预授权完成
  REFUND: '04',           // 退货
  CONSUME_UNDO: '31',     // 消费撤销
  PRE_AUTH_UNDO: '32',    // 预授权撤销
  PRE_AUTH_FINISH_UNDO: '33', // 预授权完成撤销
  FILE_TRANSFER: '76',    // 文件传输
  QUERY: '00',            // 查询
};

// Transaction sub types (交易子类)
const TXN_SUB_TYPE = {
  DEFAULT: '00',
  CONSUME: '01',    // 自助消费
  QUERY: '00',      // 查询
  BY_ID: '01',      // 按订单号查询
};

// Business types (业务类型)
const BIZ_TYPE = {
  B2C: '000201',           // B2C网关支付
  B2B: '000202',           // B2B网关支付
  TOKEN: '000301',         // 认证支付(Token)
  QR_CODE: '000000',       // 二维码
  BATCH_TRANSFER: '000501', // 批量代付
};

// Access types (接入类型)
const ACCESS_TYPE = {
  MERCHANT: '0',           // 商户直连
  ACQUIRER: '1',           // 收单机构
  PLATFORM: '2',           // 平台商户
};

// Channel types (渠道类型)
const CHANNEL_TYPE = {
  PC: '07',    // PC/平板
  MOBILE: '08', // 手机
};

// Currency codes (货币代码)
const CURRENCY_CODE = {
  HKD: '344',  // 港币 (Hong Kong Dollar)
  CNY: '156',  // 人民币
};

// Account types (账户类型)
const ACCT_TYPE = {
  BANK_CARD: '01',  // 银行卡
  PASSBOOK: '02',   // 存折
};

// Response codes (应答码)
const RESP_CODE = {
  SUCCESS: '00',           // 成功
  PENDING: '03',           // 订单处理中
  PENDING_CONFIRM: '04',   // 确认中
  PENDING_SETTLE: '05',    // 待结算
};

// Comprehensive response code messages (应答码详细说明)
// Source: UnionPay official documentation
const RESP_CODE_MESSAGES = {
  // Success codes (成功类)
  '00': { en: 'Success', zh: '成功', category: 'success' },
  
  // Processing codes (处理中类)
  '03': { en: 'Transaction processing', zh: '交易处理中，请稍后查询', category: 'pending' },
  '04': { en: 'Pending confirmation', zh: '交易待确认', category: 'pending' },
  '05': { en: 'Pending settlement', zh: '交易待结算', category: 'pending' },
  
  // System errors (系统错误类)
  '01': { en: 'Transaction failed', zh: '交易失败，请联系发卡行', category: 'error' },
  '02': { en: 'System not open or under maintenance', zh: '系统未开放或暂时关闭，请稍后再试', category: 'error' },
  '06': { en: 'System busy', zh: '系统繁忙，请稍后再试', category: 'error' },
  
  // Message format errors (报文格式错误类)
  '10': { en: 'Invalid message format', zh: '报文格式错误', category: 'error' },
  '11': { en: 'Signature verification failed', zh: '验证签名失败', category: 'error' },
  '12': { en: 'Duplicate transaction', zh: '重复交易', category: 'error' },
  '13': { en: 'Missing required fields', zh: '报文交易要素缺失', category: 'error' },
  '14': { en: 'Invalid card number', zh: '无效卡号', category: 'error' },
  '15': { en: 'Invalid merchant', zh: '此商户不支持该交易', category: 'error' },
  '16': { en: 'Amount limit exceeded', zh: '金额超限', category: 'error' },
  '17': { en: 'Merchant not authorized', zh: '商户未开通此业务权限', category: 'error' },
  '18': { en: 'Merchant status abnormal', zh: '商户状态异常', category: 'error' },
  '19': { en: 'Transaction not allowed', zh: '交易不允许', category: 'error' },
  
  // Transaction errors (交易错误类)
  '30': { en: 'Transaction format error', zh: '交易格式错误', category: 'error' },
  '31': { en: 'Merchant status incorrect', zh: '商户状态不正确', category: 'error' },
  '32': { en: 'No such merchant', zh: '无此商户', category: 'error' },
  '33': { en: 'Original transaction not found or status incorrect', zh: '原交易不存在或状态不正确', category: 'error' },
  '34': { en: 'Order timeout', zh: '订单超时，请重新发起交易', category: 'error' },
  '35': { en: 'Refund amount exceeds original', zh: '退货金额超限', category: 'error' },
  '36': { en: 'Order already processed', zh: '订单已处理', category: 'error' },
  '37': { en: 'Original transaction has been reversed', zh: '原交易已被撤销', category: 'error' },
  '38': { en: 'Original transaction has been refunded', zh: '原交易已被退货', category: 'error' },
  '39': { en: 'Transaction rejected', zh: '交易被拒绝', category: 'error' },
  
  // Certificate errors (证书错误类)
  '40': { en: 'Certificate error', zh: '证书错误', category: 'error' },
  '41': { en: 'Invalid request - check message format and signature', zh: '请求无效，请检查报文格式和签名', category: 'error' },
  '42': { en: 'Merchant certificate mismatch', zh: '商户证书不匹配', category: 'error' },
  '43': { en: 'Certificate expired', zh: '证书已过期', category: 'error' },
  '44': { en: 'Certificate not yet valid', zh: '证书尚未生效', category: 'error' },
  '45': { en: 'Certificate revoked', zh: '证书已吊销', category: 'error' },
  
  // Card errors (银行卡错误类)
  '51': { en: 'Insufficient funds', zh: '余额不足', category: 'error' },
  '54': { en: 'Card expired', zh: '卡片已过期', category: 'error' },
  '55': { en: 'Incorrect PIN', zh: '密码错误', category: 'error' },
  '57': { en: 'Transaction not permitted for this card', zh: '不允许此卡交易', category: 'error' },
  '58': { en: 'Transaction not permitted for terminal', zh: '终端无此交易权限', category: 'error' },
  '59': { en: 'Suspected fraud', zh: '涉嫌欺诈', category: 'error' },
  
  // Timeout errors (超时错误类)
  '60': { en: 'Transaction timeout', zh: '交易超时，请查询后再决定是否重新发起', category: 'error' },
  '61': { en: 'Card limit exceeded', zh: '超出卡片限额', category: 'error' },
  '62': { en: 'Restricted card', zh: '受限卡', category: 'error' },
  '63': { en: 'Security violation', zh: '安全违规', category: 'error' },
  '64': { en: 'Invalid amount', zh: '交易金额与原交易不符', category: 'error' },
  '65': { en: 'Exceeded frequency limit', zh: '超出交易频率限制', category: 'error' },
  '66': { en: 'Acquirer declined', zh: '收单行不支持该交易', category: 'error' },
  '67': { en: 'Card captured', zh: '卡片被没收', category: 'error' },
  '68': { en: 'Response received too late', zh: '应答超时', category: 'error' },
  
  // Verification errors (验证错误类)
  '70': { en: 'CVN2 verification failed', zh: 'CVN2校验失败', category: 'error' },
  '71': { en: 'Expiry date verification failed', zh: '有效期校验失败', category: 'error' },
  '72': { en: 'Phone number verification failed', zh: '手机号校验失败', category: 'error' },
  '73': { en: 'ID verification failed', zh: '身份证号校验失败', category: 'error' },
  '74': { en: 'Cardholder name verification failed', zh: '持卡人姓名校验失败', category: 'error' },
  '75': { en: 'Allowed PIN tries exceeded', zh: '密码输入次数超限', category: 'error' },
  '76': { en: 'Invalid verification code', zh: '验证码错误', category: 'error' },
  '77': { en: 'Verification code expired', zh: '验证码已过期', category: 'error' },
  
  // Other errors (其他错误)
  '96': { en: 'System error', zh: '系统异常', category: 'error' },
  '97': { en: 'Security module error', zh: '安全模块故障', category: 'error' },
  '98': { en: 'Timeout waiting for response', zh: '等待响应超时', category: 'error' },
  '99': { en: 'PIN key sync error', zh: 'PIN格式错误', category: 'error' },
  
  // File transfer codes
  '76': { en: 'File not available', zh: '文件无效或不存在', category: 'error' },
  '77': { en: 'File download failed', zh: '文件下载失败', category: 'error' },
  
  // Acquirer specific
  'A0': { en: 'Acquirer processing error', zh: '收单机构处理错误', category: 'error' },
  'A1': { en: 'Declined - contact card issuer', zh: '交易拒绝，请联系发卡行', category: 'error' },
  'A2': { en: 'Declined - insufficient funds', zh: '交易拒绝，余额不足', category: 'error' },
  'A3': { en: 'Declined - card expired', zh: '交易拒绝，卡片过期', category: 'error' },
  'A4': { en: 'Declined - card restricted', zh: '交易拒绝，受限卡', category: 'error' },
  'A5': { en: 'Declined - exceeds limit', zh: '交易拒绝，超出限额', category: 'error' },
  'A6': { en: 'Declined - PIN error', zh: '交易拒绝，密码错误', category: 'error' },
  'A7': { en: 'Declined - refer to issuer', zh: '交易拒绝，请联系发卡行', category: 'error' },
};

/**
 * Get response message by code
 * 根据应答码获取详细信息
 * 
 * @param {string} respCode - Response code
 * @param {string} [lang='both'] - Language: 'en', 'zh', or 'both'
 * @returns {Object|string} Response message info
 */
function getResponseCodeInfo(respCode, lang = 'both') {
  const info = RESP_CODE_MESSAGES[respCode];
  
  if (!info) {
    return {
      code: respCode,
      en: `Unknown response code: ${respCode}`,
      zh: `未知应答码: ${respCode}`,
      category: 'unknown',
      formatted: `[${respCode}] Unknown / 未知应答码`
    };
  }
  
  const result = {
    code: respCode,
    ...info,
    formatted: `[${respCode}] ${info.en} / ${info.zh}`
  };
  
  if (lang === 'en') return info.en;
  if (lang === 'zh') return info.zh;
  
  return result;
}

// Signature methods (签名方式)
const SIGN_METHOD = {
  RSA: '01',    // RSA-SHA256
  SM2: '12',    // SM2
  SM3: '13',    // SM3
};

// Certificate types (证书类型)  
const CERT_TYPE = {
  RSA: '01',
  SM2: '02',
};

// Encoding
const ENCODING = {
  UTF8: 'UTF-8',
  GBK: 'GBK',
};

module.exports = {
  PARAM,
  TXN_TYPE,
  TXN_SUB_TYPE,
  BIZ_TYPE,
  ACCESS_TYPE,
  CHANNEL_TYPE,
  CURRENCY_CODE,
  ACCT_TYPE,
  RESP_CODE,
  RESP_CODE_MESSAGES,
  getResponseCodeInfo,
  SIGN_METHOD,
  CERT_TYPE,
  ENCODING,
};
