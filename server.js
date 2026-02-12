/**
 * UnionPay Test Server
 * 银联支付测试服务器
 * 
 * Run: node server.js
 * Open: http://localhost:3000
 */

const express = require('express');
const path = require('path');
const acpService = require('./lib/acpService');
const sdkUtil = require('./lib/sdkUtil');
const { getConfig } = require('./config/acp_sdk');

const app = express();
const PORT = 3000;

// Parse URL-encoded bodies (for UnionPay callbacks)
app.use(express.urlencoded({ extended: true }));
app.use(express.json());

// Serve static files
app.use(express.static(path.join(__dirname, 'public')));

// Store transactions in memory (for demo purposes)
const transactions = new Map();

/**
 * Home page
 */
app.get('/', (req, res) => {
  res.sendFile(path.join(__dirname, 'public', 'index.html'));
});

/**
 * Get current config info
 */
app.get('/api/config', (req, res) => {
  try {
    const config = getConfig();
    res.json({
      success: true,
      data: {
        environment: config.environment,
        merId: config.merId,
        frontUrl: config.frontUrl,
        backUrl: config.backUrl,
      }
    });
  } catch (error) {
    res.json({ success: false, error: error.message });
  }
});

/**
 * Create payment - returns HTML form that auto-submits to UnionPay
 */
app.post('/api/pay', async (req, res) => {
  try {
    const { amount, orderId } = req.body;
    
    // Amount in yuan, convert to cents
    const amountInCents = Math.round(parseFloat(amount) * 100);
    
    if (isNaN(amountInCents) || amountInCents < 1) {
      return res.json({ 
        success: false, 
        error: 'Invalid amount',
        errorCode: 'INVALID_AMOUNT',
        details: `Received amount: ${amount}, converted to cents: ${amountInCents}`
      });
    }

    const config = getConfig();
    
    // Generate order ID if not provided
    const finalOrderId = orderId || sdkUtil.generateOrderId();
    
    console.log(`\n${'='.repeat(60)}`);
    console.log(`[Payment] Creating payment request`);
    console.log(`${'='.repeat(60)}`);
    console.log(`  Order ID: ${finalOrderId}`);
    console.log(`  Amount: ¥${amount} (${amountInCents} cents)`);
    console.log(`  Environment: ${config.environment}`);
    console.log(`  Merchant ID: ${config.merId}`);
    console.log(`  Front URL: ${config.frontUrl}`);
    console.log(`  Back URL: ${config.backUrl}`);
    
    // Create front consume request
    const result = acpService.frontConsume({
      orderId: finalOrderId,
      txnAmt: amountInCents,
      orderDesc: 'Test Payment 测试支付',
    });
    
    // Store transaction with txnTime from result
    transactions.set(result.orderId, {
      orderId: result.orderId,
      amount: amount,
      amountInCents: amountInCents,
      txnTime: result.txnTime,
      status: 'pending',
      createdAt: new Date().toISOString(),
      environment: config.environment,
      merId: config.merId,
    });
    
    console.log(`  Txn Time: ${result.txnTime}`);
    console.log(`  Status: Request created successfully`);
    console.log(`${'='.repeat(60)}\n`);
    
    res.json({
      success: true,
      data: {
        orderId: result.orderId,
        txnTime: result.txnTime,
        html: result.html,
        // Additional info for debugging
        environment: config.environment,
        merId: config.merId,
        frontTransUrl: config.frontTransUrl,
      }
    });
    
  } catch (error) {
    console.error(`\n${'X'.repeat(60)}`);
    console.error('[Payment] ERROR');
    console.error(`${'X'.repeat(60)}`);
    console.error(`  Error Type: ${error.name}`);
    console.error(`  Error Message: ${error.message}`);
    console.error(`  Stack: ${error.stack}`);
    console.error(`${'X'.repeat(60)}\n`);
    
    res.json({ 
      success: false, 
      error: error.message,
      errorCode: error.code || 'PAYMENT_ERROR',
      errorType: error.name,
    });
  }
});

/**
 * Query transaction status
 */
app.post('/api/query', async (req, res) => {
  try {
    const { orderId, txnTime } = req.body;
    
    if (!orderId || !txnTime) {
      return res.json({ success: false, error: 'orderId and txnTime are required' });
    }
    
    console.log(`\n[Query] Querying transaction:`);
    console.log(`  Order ID: ${orderId}`);
    console.log(`  Txn Time: ${txnTime}`);
    
    const result = await acpService.query({ orderId, txnTime });
    
    // Get detailed response info
    const respCodeInfo = acpService.getResponseMessage(result.data.respCode, 'object');
    const origRespCodeInfo = result.data.origRespCode 
      ? acpService.getResponseMessage(result.data.origRespCode, 'object')
      : null;
    
    console.log(`  Response Code: ${result.data.respCode} - ${respCodeInfo.en}`);
    console.log(`  Response Msg: ${result.data.respMsg}`);
    if (origRespCodeInfo) {
      console.log(`  Orig Response Code: ${result.data.origRespCode} - ${origRespCodeInfo.en}`);
    }
    
    res.json({
      success: true,
      data: {
        ...result.data,
        // Add human-readable descriptions
        respCodeDesc: respCodeInfo.formatted,
        respCodeDescEn: respCodeInfo.en,
        respCodeDescZh: respCodeInfo.zh,
        respCodeCategory: respCodeInfo.category,
        origRespCodeDesc: origRespCodeInfo?.formatted || null,
        origRespCodeDescEn: origRespCodeInfo?.en || null,
        origRespCodeDescZh: origRespCodeInfo?.zh || null,
        // Add metadata
        requestId: result.requestId,
        duration: result.duration,
        verified: result.verified,
      }
    });
    
  } catch (error) {
    console.error('[Query] Error:', error.message);
    console.error('[Query] Stack:', error.stack);
    res.json({ 
      success: false, 
      error: error.message,
      errorCode: error.code || 'UNKNOWN_ERROR',
      errorType: error.name,
    });
  }
});

/**
 * Front notify - User is redirected here after payment
 * This is a GET/POST from user's browser
 */
app.all('/unionpay/front-notify', async (req, res) => {
  const params = req.method === 'POST' ? req.body : req.query;
  
  console.log('\n========================================');
  console.log('[Front Notify] Received callback from user browser');
  console.log('========================================');
  console.log('Parameters:', JSON.stringify(params, null, 2));
  
  try {
    // Verify signature
    const isValid = await acpService.verify(params);
    console.log(`[Front Notify] Signature valid: ${isValid}`);
    
    const orderId = params.orderId;
    const respCode = params.respCode;
    const respMsg = params.respMsg;
    const txnAmt = params.txnAmt;
    
    // Update transaction status
    if (transactions.has(orderId)) {
      const txn = transactions.get(orderId);
      txn.status = respCode === '00' ? 'success' : 'failed';
      txn.respCode = respCode;
      txn.respMsg = respMsg;
      txn.signatureValid = isValid;
      txn.frontNotifyAt = new Date().toISOString();
    }
    
    // Show result page
    res.send(`
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Result - 支付结果</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: linear-gradient(135deg, ${respCode === '00' ? '#10b981' : '#ef4444'} 0%, ${respCode === '00' ? '#059669' : '#dc2626'} 100%);
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }
    .card {
      background: white;
      border-radius: 16px;
      padding: 40px;
      max-width: 500px;
      width: 100%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.3);
      text-align: center;
    }
    .icon {
      width: 80px;
      height: 80px;
      border-radius: 50%;
      background: ${respCode === '00' ? '#10b981' : '#ef4444'};
      color: white;
      font-size: 40px;
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 0 auto 20px;
    }
    h1 { color: #1f2937; margin-bottom: 10px; }
    .status { color: ${respCode === '00' ? '#10b981' : '#ef4444'}; font-size: 1.2em; margin-bottom: 20px; }
    .details { background: #f3f4f6; border-radius: 8px; padding: 20px; text-align: left; margin: 20px 0; }
    .details p { margin: 8px 0; color: #4b5563; }
    .details strong { color: #1f2937; }
    .signature { font-size: 0.9em; color: ${isValid ? '#10b981' : '#ef4444'}; margin-top: 15px; }
    .btn {
      display: inline-block;
      background: #3b82f6;
      color: white;
      padding: 12px 30px;
      border-radius: 8px;
      text-decoration: none;
      margin-top: 20px;
      font-weight: 500;
    }
    .btn:hover { background: #2563eb; }
  </style>
</head>
<body>
  <div class="card">
    <div class="icon">${respCode === '00' ? '✓' : '✗'}</div>
    <h1>${respCode === '00' ? 'Payment Successful' : 'Payment Failed'}</h1>
    <p class="status">${respCode === '00' ? '支付成功' : '支付失败'}</p>
    
    <div class="details">
      <p><strong>Order ID:</strong> ${orderId || 'N/A'}</p>
      <p><strong>Amount:</strong> ¥${txnAmt ? (parseInt(txnAmt) / 100).toFixed(2) : 'N/A'}</p>
      <p><strong>Response Code:</strong> ${respCode || 'N/A'}</p>
      <p><strong>Response Message:</strong> ${respMsg || 'N/A'}</p>
    </div>
    
    <p class="signature">Signature Verification: ${isValid ? '✓ Valid' : '✗ Invalid'}</p>
    
    <a href="/" class="btn">Back to Home</a>
  </div>
</body>
</html>
    `);
    
  } catch (error) {
    console.error('[Front Notify] Error:', error.message);
    res.status(500).send(`
      <h1>Error processing payment callback</h1>
      <p>${error.message}</p>
      <a href="/">Back to Home</a>
    `);
  }
});

/**
 * Back notify - UnionPay server sends async notification here
 * This is a POST from UnionPay servers
 */
app.post('/unionpay/back-notify', async (req, res) => {
  const params = req.body;
  
  console.log('\n========================================');
  console.log('[Back Notify] Received async notification from UnionPay');
  console.log('========================================');
  console.log('Parameters:', JSON.stringify(params, null, 2));
  
  try {
    // Verify signature - IMPORTANT for security!
    const isValid = await acpService.verify(params);
    console.log(`[Back Notify] Signature valid: ${isValid}`);
    
    if (!isValid) {
      console.error('[Back Notify] Invalid signature! Potential fraud attempt.');
      return res.send('fail');
    }
    
    const orderId = params.orderId;
    const respCode = params.respCode;
    const queryId = params.queryId;
    
    // Update transaction status
    if (transactions.has(orderId)) {
      const txn = transactions.get(orderId);
      txn.status = respCode === '00' ? 'success' : 'failed';
      txn.respCode = respCode;
      txn.respMsg = params.respMsg;
      txn.queryId = queryId;
      txn.backNotifyAt = new Date().toISOString();
    }
    
    console.log(`[Back Notify] Order ${orderId}: ${respCode === '00' ? 'SUCCESS' : 'FAILED'}`);
    
    // MUST respond with "ok" to acknowledge receipt
    // UnionPay will retry if not acknowledged
    res.send('ok');
    
  } catch (error) {
    console.error('[Back Notify] Error:', error.message);
    res.send('fail');
  }
});

/**
 * Get all transactions (for demo)
 */
app.get('/api/transactions', (req, res) => {
  const txns = Array.from(transactions.values()).reverse();
  res.json({ success: true, data: txns });
});

// Start server
app.listen(PORT, () => {
  const config = getConfig();
  console.log('\n========================================');
  console.log('UnionPay Test Server Started');
  console.log('银联支付测试服务器已启动');
  console.log('========================================');
  console.log(`URL: http://localhost:${PORT}`);
  console.log(`Environment: ${config.environment}`);
  console.log(`Merchant ID: ${config.merId}`);
  console.log('========================================\n');
});
