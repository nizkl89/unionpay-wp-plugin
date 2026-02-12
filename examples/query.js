/**
 * Query Transaction Example - 交易查询示例
 * 
 * This example demonstrates how to query the status of a transaction.
 * 
 * Usage:
 *   node examples/query.js <orderId> <txnTime>
 * 
 * Example:
 *   node examples/query.js 20260212123456ABCDEF 20260212123456
 */

const acpService = require('../lib/acpService');

async function main() {
  const args = process.argv.slice(2);
  
  console.log('========================================');
  console.log('UnionPay Query Transaction Example');
  console.log('银联交易查询示例');
  console.log('========================================\n');

  // Check arguments
  if (args.length < 2) {
    console.log('Usage: node examples/query.js <orderId> <txnTime>\n');
    console.log('Parameters:');
    console.log('  orderId  - The order ID from your payment request');
    console.log('  txnTime  - The transaction time (YYYYMMDDHHmmss format)\n');
    console.log('Example:');
    console.log('  node examples/query.js 20260212123456ABCDEF 20260212123456\n');
    
    // Demo with placeholder values
    console.log('Running demo query with test values...\n');
    
    const demoOrderId = acpService.utils.generateOrderId();
    const demoTxnTime = acpService.utils.getTxnTime();
    
    console.log(`Demo Order ID: ${demoOrderId}`);
    console.log(`Demo Txn Time: ${demoTxnTime}\n`);
    
    try {
      const result = await acpService.query({
        orderId: demoOrderId,
        txnTime: demoTxnTime,
      });
      
      console.log('Query Result:');
      console.log(`  Success: ${result.success}`);
      console.log(`  Verified: ${result.verified}`);
      console.log(`  Response Code: ${result.data.respCode}`);
      console.log(`  Response Message: ${result.data.respMsg || acpService.getResponseMessage(result.data.respCode)}`);
      console.log('');
      console.log('Full Response:');
      console.log(JSON.stringify(result.data, null, 2));
      
    } catch (error) {
      console.error('Query Error:', error.message);
    }
    
    return;
  }

  const [orderId, txnTime] = args;
  
  console.log('Query Parameters:');
  console.log(`  Order ID: ${orderId}`);
  console.log(`  Txn Time: ${txnTime}\n`);
  
  console.log('Sending query request...\n');

  try {
    const result = await acpService.query({
      orderId,
      txnTime,
    });
    
    console.log('Query Result:');
    console.log(`  Success: ${result.success}`);
    console.log(`  Signature Verified: ${result.verified}`);
    console.log(`  Response Code: ${result.data.respCode}`);
    console.log(`  Response Message: ${result.data.respMsg || acpService.getResponseMessage(result.data.respCode)}`);
    
    if (result.success) {
      console.log('\nTransaction Details:');
      console.log(`  Query ID: ${result.data.queryId || 'N/A'}`);
      console.log(`  Order ID: ${result.data.orderId}`);
      console.log(`  Amount: ¥${result.data.txnAmt ? (parseInt(result.data.txnAmt) / 100).toFixed(2) : 'N/A'}`);
      console.log(`  Settlement Amount: ¥${result.data.settleAmt ? (parseInt(result.data.settleAmt) / 100).toFixed(2) : 'N/A'}`);
      console.log(`  Settle Date: ${result.data.settleDate || 'N/A'}`);
      console.log(`  Trace No: ${result.data.traceNo || 'N/A'}`);
      console.log(`  Trace Time: ${result.data.traceTime || 'N/A'}`);
    }
    
    console.log('\nFull Response:');
    console.log(JSON.stringify(result.data, null, 2));

  } catch (error) {
    console.error('Query Error:', error.message);
    process.exit(1);
  }
}

main();
