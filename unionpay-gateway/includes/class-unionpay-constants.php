<?php
/**
 * UnionPay SDK Constants
 * 银联SDK常量定义
 *
 * @package UnionPay_Gateway
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * UnionPay Constants Class
 */
class UnionPay_Constants {

    /**
     * Field names (参数名称)
     */
    const PARAM = array(
        // Request parameters
        'VERSION'           => 'version',
        'ENCODING'          => 'encoding',
        'SIGN_METHOD'       => 'signMethod',
        'SIGNATURE'         => 'signature',
        'TXN_TYPE'          => 'txnType',
        'TXN_SUB_TYPE'      => 'txnSubType',
        'BIZ_TYPE'          => 'bizType',
        'ACCESS_TYPE'       => 'accessType',
        'MER_ID'            => 'merId',
        'MER_ABBR'          => 'merAbbr',
        'MER_CAT_CODE'      => 'merCatCode',
        'MER_NAME'          => 'merName',
        'ACCT_NO'           => 'accNo',
        'ACCT_TYPE'         => 'accType',
        'TXN_TIME'          => 'txnTime',
        'TXN_AMT'           => 'txnAmt',
        'CURRENCY_CODE'     => 'currencyCode',
        'ORDER_ID'          => 'orderId',
        'ORDER_DESC'        => 'orderDesc',
        'QUERY_ID'          => 'queryId',
        'ORIG_QRY_ID'       => 'origQryId',
        'REQ_RESERVED'      => 'reqReserved',
        'RESERVED'          => 'reserved',
        'FRONT_URL'         => 'frontUrl',
        'BACK_URL'          => 'backUrl',
        'CHANNEL_TYPE'      => 'channelType',
        'CERT_ID'           => 'certId',
        'CERT_TYPE'         => 'certType',
        'ENCRYPT_CERT_ID'   => 'encryptCertId',

        // Response parameters
        'RESP_CODE'         => 'respCode',
        'RESP_MSG'          => 'respMsg',
        'SIGN_PUB_KEY_CERT' => 'signPubKeyCert',

        // Customer info
        'CUSTOMER_INFO'     => 'customerInfo',
        'CUSTOMER_NM'       => 'customerNm',
        'CERT_IF_TP'        => 'certifTp',
        'CERT_IF_ID'        => 'certifId',
        'SMS_CODE'          => 'smsCode',
        'PIN'               => 'pin',
        'CVN2'              => 'cvn2',
        'EXPIRED'           => 'expired',
        'PHONE_NO'          => 'phoneNo',

        // Encryption
        'ENCRYPT_DATA'      => 'encryptData',
        'ACCT_NO_ENC'       => 'accNoEnc',
    );

    /**
     * Transaction types (交易类型)
     */
    const TXN_TYPE = array(
        'CONSUME'               => '01', // 消费
        'PRE_AUTH'              => '02', // 预授权
        'PRE_AUTH_FINISH'       => '03', // 预授权完成
        'REFUND'                => '04', // 退货
        'CONSUME_UNDO'          => '31', // 消费撤销
        'PRE_AUTH_UNDO'         => '32', // 预授权撤销
        'PRE_AUTH_FINISH_UNDO'  => '33', // 预授权完成撤销
        'FILE_TRANSFER'         => '76', // 文件传输
        'QUERY'                 => '00', // 查询
    );

    /**
     * Transaction sub types (交易子类)
     */
    const TXN_SUB_TYPE = array(
        'DEFAULT' => '00',
        'CONSUME' => '01', // 自助消费
        'QUERY'   => '00', // 查询
        'BY_ID'   => '01', // 按订单号查询
    );

    /**
     * Business types (业务类型)
     */
    const BIZ_TYPE = array(
        'B2C'            => '000201', // B2C网关支付
        'B2B'            => '000202', // B2B网关支付
        'TOKEN'          => '000301', // 认证支付(Token)
        'QR_CODE'        => '000000', // 二维码
        'BATCH_TRANSFER' => '000501', // 批量代付
    );

    /**
     * Access types (接入类型)
     */
    const ACCESS_TYPE = array(
        'MERCHANT' => '0', // 商户直连
        'ACQUIRER' => '1', // 收单机构
        'PLATFORM' => '2', // 平台商户
    );

    /**
     * Channel types (渠道类型)
     */
    const CHANNEL_TYPE = array(
        'PC'     => '07', // PC/平板
        'MOBILE' => '08', // 手机
    );

    /**
     * Currency codes (货币代码)
     */
    const CURRENCY_CODE = array(
        'HKD' => '344', // 港币 (Hong Kong Dollar)
        'CNY' => '156', // 人民币 (Chinese Yuan)
        'USD' => '840', // 美元 (US Dollar)
        'EUR' => '978', // 欧元 (Euro)
        'GBP' => '826', // 英镑 (British Pound)
        'JPY' => '392', // 日元 (Japanese Yen)
        'SGD' => '702', // 新加坡元 (Singapore Dollar)
        'AUD' => '036', // 澳元 (Australian Dollar)
    );

    /**
     * Response codes (应答码)
     */
    const RESP_CODE = array(
        'SUCCESS'         => '00', // 成功
        'PENDING'         => '03', // 订单处理中
        'PENDING_CONFIRM' => '04', // 确认中
        'PENDING_SETTLE'  => '05', // 待结算
    );

    /**
     * Signature methods (签名方式)
     */
    const SIGN_METHOD = array(
        'RSA' => '01', // RSA-SHA256
        'SM2' => '12', // SM2
        'SM3' => '13', // SM3
    );

    /**
     * API version
     */
    const VERSION = '5.1.0';

    /**
     * Encoding
     */
    const ENCODING = 'UTF-8';

    /**
     * Test environment URLs
     */
    const TEST_URLS = array(
        'front_trans' => 'https://gateway.test.95516.com/gateway/api/frontTransReq.do',
        'back_trans'  => 'https://gateway.test.95516.com/gateway/api/backTransReq.do',
        'query_trans' => 'https://gateway.test.95516.com/gateway/api/queryTrans.do',
        'file_trans'  => 'https://filedownload.test.95516.com/',
    );

    /**
     * Production environment URLs
     */
    const PROD_URLS = array(
        'front_trans' => 'https://gateway.95516.com/gateway/api/frontTransReq.do',
        'back_trans'  => 'https://gateway.95516.com/gateway/api/backTransReq.do',
        'query_trans' => 'https://gateway.95516.com/gateway/api/queryTrans.do',
        'file_trans'  => 'https://filedownload.95516.com/',
    );

    /**
     * Test merchant ID
     */
    const TEST_MERCHANT_ID = '777290058110048';

    /**
     * Test certificate password
     */
    const TEST_CERT_PASSWORD = '000000';

    /**
     * Comprehensive response code messages (应答码详细说明)
     */
    private static $resp_code_messages = array(
        // Success codes (成功类)
        '00' => array( 'en' => 'Success', 'zh' => '成功', 'category' => 'success' ),

        // Processing codes (处理中类)
        '03' => array( 'en' => 'Transaction processing', 'zh' => '交易处理中，请稍后查询', 'category' => 'pending' ),
        '04' => array( 'en' => 'Pending confirmation', 'zh' => '交易待确认', 'category' => 'pending' ),
        '05' => array( 'en' => 'Pending settlement', 'zh' => '交易待结算', 'category' => 'pending' ),

        // System errors (系统错误类)
        '01' => array( 'en' => 'Transaction failed', 'zh' => '交易失败，请联系发卡行', 'category' => 'error' ),
        '02' => array( 'en' => 'System not open or under maintenance', 'zh' => '系统未开放或暂时关闭，请稍后再试', 'category' => 'error' ),
        '06' => array( 'en' => 'System busy', 'zh' => '系统繁忙，请稍后再试', 'category' => 'error' ),

        // Message format errors (报文格式错误类)
        '10' => array( 'en' => 'Invalid message format', 'zh' => '报文格式错误', 'category' => 'error' ),
        '11' => array( 'en' => 'Signature verification failed', 'zh' => '验证签名失败', 'category' => 'error' ),
        '12' => array( 'en' => 'Duplicate transaction', 'zh' => '重复交易', 'category' => 'error' ),
        '13' => array( 'en' => 'Missing required fields', 'zh' => '报文交易要素缺失', 'category' => 'error' ),
        '14' => array( 'en' => 'Invalid card number', 'zh' => '无效卡号', 'category' => 'error' ),
        '15' => array( 'en' => 'Invalid merchant', 'zh' => '此商户不支持该交易', 'category' => 'error' ),
        '16' => array( 'en' => 'Amount limit exceeded', 'zh' => '金额超限', 'category' => 'error' ),
        '17' => array( 'en' => 'Merchant not authorized', 'zh' => '商户未开通此业务权限', 'category' => 'error' ),
        '18' => array( 'en' => 'Merchant status abnormal', 'zh' => '商户状态异常', 'category' => 'error' ),
        '19' => array( 'en' => 'Transaction not allowed', 'zh' => '交易不允许', 'category' => 'error' ),

        // Transaction errors (交易错误类)
        '30' => array( 'en' => 'Transaction format error', 'zh' => '交易格式错误', 'category' => 'error' ),
        '31' => array( 'en' => 'Merchant status incorrect', 'zh' => '商户状态不正确', 'category' => 'error' ),
        '32' => array( 'en' => 'No such merchant', 'zh' => '无此商户', 'category' => 'error' ),
        '33' => array( 'en' => 'Original transaction not found or status incorrect', 'zh' => '原交易不存在或状态不正确', 'category' => 'error' ),
        '34' => array( 'en' => 'Order timeout', 'zh' => '订单超时，请重新发起交易', 'category' => 'error' ),
        '35' => array( 'en' => 'Refund amount exceeds original', 'zh' => '退货金额超限', 'category' => 'error' ),
        '36' => array( 'en' => 'Order already processed', 'zh' => '订单已处理', 'category' => 'error' ),
        '37' => array( 'en' => 'Original transaction has been reversed', 'zh' => '原交易已被撤销', 'category' => 'error' ),
        '38' => array( 'en' => 'Original transaction has been refunded', 'zh' => '原交易已被退货', 'category' => 'error' ),
        '39' => array( 'en' => 'Transaction rejected', 'zh' => '交易被拒绝', 'category' => 'error' ),

        // Certificate errors (证书错误类)
        '40' => array( 'en' => 'Certificate error', 'zh' => '证书错误', 'category' => 'error' ),
        '41' => array( 'en' => 'Invalid request - check message format and signature', 'zh' => '请求无效，请检查报文格式和签名', 'category' => 'error' ),
        '42' => array( 'en' => 'Merchant certificate mismatch', 'zh' => '商户证书不匹配', 'category' => 'error' ),
        '43' => array( 'en' => 'Certificate expired', 'zh' => '证书已过期', 'category' => 'error' ),
        '44' => array( 'en' => 'Certificate not yet valid', 'zh' => '证书尚未生效', 'category' => 'error' ),
        '45' => array( 'en' => 'Certificate revoked', 'zh' => '证书已吊销', 'category' => 'error' ),

        // Card errors (银行卡错误类)
        '51' => array( 'en' => 'Insufficient funds', 'zh' => '余额不足', 'category' => 'error' ),
        '54' => array( 'en' => 'Card expired', 'zh' => '卡片已过期', 'category' => 'error' ),
        '55' => array( 'en' => 'Incorrect PIN', 'zh' => '密码错误', 'category' => 'error' ),
        '57' => array( 'en' => 'Transaction not permitted for this card', 'zh' => '不允许此卡交易', 'category' => 'error' ),
        '58' => array( 'en' => 'Transaction not permitted for terminal', 'zh' => '终端无此交易权限', 'category' => 'error' ),
        '59' => array( 'en' => 'Suspected fraud', 'zh' => '涉嫌欺诈', 'category' => 'error' ),

        // Timeout errors (超时错误类)
        '60' => array( 'en' => 'Transaction timeout', 'zh' => '交易超时，请查询后再决定是否重新发起', 'category' => 'error' ),
        '61' => array( 'en' => 'Card limit exceeded', 'zh' => '超出卡片限额', 'category' => 'error' ),
        '62' => array( 'en' => 'Restricted card', 'zh' => '受限卡', 'category' => 'error' ),
        '63' => array( 'en' => 'Security violation', 'zh' => '安全违规', 'category' => 'error' ),
        '64' => array( 'en' => 'Invalid amount', 'zh' => '交易金额与原交易不符', 'category' => 'error' ),
        '65' => array( 'en' => 'Exceeded frequency limit', 'zh' => '超出交易频率限制', 'category' => 'error' ),
        '66' => array( 'en' => 'Acquirer declined', 'zh' => '收单行不支持该交易', 'category' => 'error' ),
        '67' => array( 'en' => 'Card captured', 'zh' => '卡片被没收', 'category' => 'error' ),
        '68' => array( 'en' => 'Response received too late', 'zh' => '应答超时', 'category' => 'error' ),

        // Verification errors (验证错误类)
        '70' => array( 'en' => 'CVN2 verification failed', 'zh' => 'CVN2校验失败', 'category' => 'error' ),
        '71' => array( 'en' => 'Expiry date verification failed', 'zh' => '有效期校验失败', 'category' => 'error' ),
        '72' => array( 'en' => 'Phone number verification failed', 'zh' => '手机号校验失败', 'category' => 'error' ),
        '73' => array( 'en' => 'ID verification failed', 'zh' => '身份证号校验失败', 'category' => 'error' ),
        '74' => array( 'en' => 'Cardholder name verification failed', 'zh' => '持卡人姓名校验失败', 'category' => 'error' ),
        '75' => array( 'en' => 'Allowed PIN tries exceeded', 'zh' => '密码输入次数超限', 'category' => 'error' ),
        '76' => array( 'en' => 'Invalid verification code', 'zh' => '验证码错误', 'category' => 'error' ),
        '77' => array( 'en' => 'Verification code expired', 'zh' => '验证码已过期', 'category' => 'error' ),

        // Other errors (其他错误)
        '96' => array( 'en' => 'System error', 'zh' => '系统异常', 'category' => 'error' ),
        '97' => array( 'en' => 'Security module error', 'zh' => '安全模块故障', 'category' => 'error' ),
        '98' => array( 'en' => 'Timeout waiting for response', 'zh' => '等待响应超时', 'category' => 'error' ),
        '99' => array( 'en' => 'PIN key sync error', 'zh' => 'PIN格式错误', 'category' => 'error' ),

        // Acquirer specific
        'A0' => array( 'en' => 'Acquirer processing error', 'zh' => '收单机构处理错误', 'category' => 'error' ),
        'A1' => array( 'en' => 'Declined - contact card issuer', 'zh' => '交易拒绝，请联系发卡行', 'category' => 'error' ),
        'A2' => array( 'en' => 'Declined - insufficient funds', 'zh' => '交易拒绝，余额不足', 'category' => 'error' ),
        'A3' => array( 'en' => 'Declined - card expired', 'zh' => '交易拒绝，卡片过期', 'category' => 'error' ),
        'A4' => array( 'en' => 'Declined - card restricted', 'zh' => '交易拒绝，受限卡', 'category' => 'error' ),
        'A5' => array( 'en' => 'Declined - exceeds limit', 'zh' => '交易拒绝，超出限额', 'category' => 'error' ),
        'A6' => array( 'en' => 'Declined - PIN error', 'zh' => '交易拒绝，密码错误', 'category' => 'error' ),
        'A7' => array( 'en' => 'Declined - refer to issuer', 'zh' => '交易拒绝，请联系发卡行', 'category' => 'error' ),
    );

    /**
     * Get response code info
     *
     * @param string $resp_code Response code.
     * @param string $lang      Language: 'en', 'zh', or 'both'.
     * @return array|string Response message info.
     */
    public static function get_response_code_info( $resp_code, $lang = 'both' ) {
        $info = isset( self::$resp_code_messages[ $resp_code ] ) 
            ? self::$resp_code_messages[ $resp_code ] 
            : null;

        if ( ! $info ) {
            return array(
                'code'      => $resp_code,
                'en'        => sprintf( 'Unknown response code: %s', $resp_code ),
                'zh'        => sprintf( '未知应答码: %s', $resp_code ),
                'category'  => 'unknown',
                'formatted' => sprintf( '[%s] Unknown / 未知应答码', $resp_code ),
            );
        }

        $result = array(
            'code'      => $resp_code,
            'en'        => $info['en'],
            'zh'        => $info['zh'],
            'category'  => $info['category'],
            'formatted' => sprintf( '[%s] %s / %s', $resp_code, $info['en'], $info['zh'] ),
        );

        if ( 'en' === $lang ) {
            return $info['en'];
        }
        if ( 'zh' === $lang ) {
            return $info['zh'];
        }

        return $result;
    }

    /**
     * Check if response code indicates success
     *
     * @param string $resp_code Response code.
     * @return bool
     */
    public static function is_success( $resp_code ) {
        return '00' === $resp_code;
    }

    /**
     * Check if response code indicates pending
     *
     * @param string $resp_code Response code.
     * @return bool
     */
    public static function is_pending( $resp_code ) {
        return in_array( $resp_code, array( '03', '04', '05' ), true );
    }
}
