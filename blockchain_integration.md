# Blockchain Integration Guide

## Overview
This document explains how to integrate the Solidity smart contract (`CylinderSwapContract.sol`) with your PHP/Node.js backend application.

---

## 1. Setup Blockchain Environment

### Option A: Ganache (Recommended for Development)

**Ganache** is a local Ethereum blockchain for testing.

1. **Install Ganache**:
   - Download from: https://trufflesuite.com/ganache/
   - Or install via npm: `npm install -g ganache-cli`

2. **Start Ganache**:
   ```bash
   ganache-cli --port 7545
   ```
   - Creates 10 test accounts with 100 ETH each
   - Network: `http://localhost:7545`

3. **Deploy Contract**:
   - Use Remix IDE (https://remix.ethereum.org/) or Truffle
   - Copy `CylinderSwapContract.sol` to Remix
   - Compile and deploy to Ganache network
   - Save the contract address (e.g., `0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb`)

---

### Option B: Public Testnet (Rinkeby/Goerli)

For production-like testing:
1. Get testnet ETH from faucet
2. Deploy contract to testnet
3. Use MetaMask to connect

---

## 2. Backend Integration (PHP Example)

### Install Web3.php Library

```bash
composer require web3p/web3.php
```

### Create Blockchain Service Class

**File: `includes/BlockchainService.php`**

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Web3\Web3;
use Web3\Contract;
use Web3\Providers\HttpProvider;
use Web3\RequestManagers\HttpRequestManager;

class BlockchainService {
    private $web3;
    private $contract;
    private $contractAddress;
    private $accountAddress;
    private $privateKey;
    
    public function __construct() {
        // Ganache connection
        $provider = new HttpProvider(new HttpRequestManager('http://localhost:7545', 10));
        $this->web3 = new Web3($provider);
        
        // Contract address (from deployment)
        $this->contractAddress = '0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb';
        
        // Account with ETH (from Ganache)
        $this->accountAddress = '0x...'; // Your account address
        $this->privateKey = '0x...'; // Your private key
        
        // Load contract ABI (from Remix compilation)
        $abi = file_get_contents(__DIR__ . '/../contracts/CylinderSwapContract.json');
        $this->contract = new Contract($provider, $abi);
        $this->contract->at($this->contractAddress);
    }
    
    /**
     * Record cylinder deposit on blockchain
     */
    public function recordDeposit($voucherId, $tokenId, $companyId, $branchId, $customerAddress) {
        try {
            $this->contract->send('recordDeposit', 
                $voucherId,
                $tokenId,
                $companyId,
                $branchId,
                $customerAddress,
                [
                    'from' => $this->accountAddress,
                    'gas' => '0x200b20' // 2100000 gas
                ],
                function ($err, $result) use ($voucherId) {
                    if ($err !== null) {
                        error_log("Blockchain deposit error: " . $err->getMessage());
                        return null;
                    }
                    
                    // Save transaction hash to database
                    $this->saveTransactionHash($voucherId, $result);
                    return $result; // Transaction hash
                }
            );
        } catch (Exception $e) {
            error_log("Blockchain error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Record cylinder redemption on blockchain
     */
    public function recordRedemption($voucherId, $tokenId, $companyId, $branchId, $customerAddress) {
        try {
            $this->contract->send('recordRedemption',
                $voucherId,
                $tokenId,
                $companyId,
                $branchId,
                $customerAddress,
                [
                    'from' => $this->accountAddress,
                    'gas' => '0x200b20'
                ],
                function ($err, $result) use ($voucherId) {
                    if ($err !== null) {
                        error_log("Blockchain redemption error: " . $err->getMessage());
                        return null;
                    }
                    
                    $this->saveTransactionHash($voucherId, $result);
                    return $result;
                }
            );
        } catch (Exception $e) {
            error_log("Blockchain error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Check if voucher is deposited on blockchain
     */
    public function isVoucherDeposited($voucherId) {
        $result = null;
        $this->contract->call('isVoucherDeposited', $voucherId, function ($err, $data) use (&$result) {
            if ($err !== null) {
                return false;
            }
            $result = $data[0];
        });
        return $result;
    }
    
    /**
     * Get company balance from blockchain
     */
    public function getCompanyBalance($companyId) {
        $balance = null;
        $this->contract->call('getCompanyBalance', $companyId, function ($err, $data) use (&$balance) {
            if ($err !== null) {
                return null;
            }
            $balance = [
                'totalDeposits' => $data[0]->toString(),
                'totalRedemptions' => $data[1]->toString(),
                'netBalance' => $data[2]->toString()
            ];
        });
        return $balance;
    }
    
    /**
     * Save transaction hash to database
     */
    private function saveTransactionHash($voucherId, $txHash) {
        global $conn;
        $stmt = $conn->prepare("
            UPDATE swap_transactions 
            SET blockchain_tx_hash = ? 
            WHERE swap_voucher_id = ? 
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->bind_param("ss", $txHash, $voucherId);
        $stmt->execute();
    }
}
```

---

## 3. Integration in Voucher Creation Flow

**File: `api/create_voucher.php`**

```php
<?php
require_once __DIR__ . '/../includes/BlockchainService.php';
require_once __DIR__ . '/../includes/Database.php';

// ... (existing code to create voucher in database)

// After voucher is created in database:
$blockchain = new BlockchainService();

// Convert customer phone to address (simple hash)
$customerAddress = '0x' . substr(hash('sha256', $userPhone), 0, 40);

// Record deposit on blockchain
$txHash = $blockchain->recordDeposit(
    $voucherId,           // UUID voucher ID
    $cylinderTokenId,     // Blockchain token ID of cylinder
    $companyId,           // Company ID
    $branchId,           // Branch ID
    $customerAddress      // Customer address (hash of phone)
);

if ($txHash) {
    // Save transaction hash to database
    $stmt = $conn->prepare("
        INSERT INTO swap_transactions 
        (swap_voucher_id, action, branch_id, cylinder_id, user_id, performed_by_user_id, blockchain_tx_hash)
        VALUES (?, 'deposit', ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("siiiss", $voucherId, $branchId, $cylinderId, $userId, $staffId, $txHash);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'txHash' => $txHash]);
} else {
    // Blockchain failed, but database record exists
    // Log error, but don't fail the operation
    error_log("Blockchain deposit failed for voucher: " . $voucherId);
    echo json_encode(['success' => true, 'warning' => 'Blockchain transaction pending']);
}
```

---

## 4. Integration in Voucher Redemption Flow

**File: `api/redeem_voucher.php`**

```php
<?php
require_once __DIR__ . '/../includes/BlockchainService.php';
require_once __DIR__ . '/../includes/Database.php';

// ... (existing code to validate and redeem voucher)

// After voucher is redeemed in database:
$blockchain = new BlockchainService();

$customerAddress = '0x' . substr(hash('sha256', $userPhone), 0, 40);

// Record redemption on blockchain
$txHash = $blockchain->recordRedemption(
    $voucherId,
    $newCylinderTokenId,  // Token ID of new cylinder given
    $companyId,
    $branchId,
    $customerAddress
);

if ($txHash) {
    $stmt = $conn->prepare("
        INSERT INTO swap_transactions 
        (swap_voucher_id, action, branch_id, cylinder_id, user_id, performed_by_user_id, blockchain_tx_hash)
        VALUES (?, 'redemption', ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("siiiss", $voucherId, $branchId, $newCylinderId, $userId, $staffId, $txHash);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'txHash' => $txHash]);
} else {
    error_log("Blockchain redemption failed for voucher: " . $voucherId);
    echo json_encode(['success' => true, 'warning' => 'Blockchain transaction pending']);
}
```

---

## 5. Alternative: Node.js Integration

If using Node.js backend:

**Install dependencies**:
```bash
npm install web3
```

**File: `services/blockchain.js`**

```javascript
const Web3 = require('web3');
const contractABI = require('../contracts/CylinderSwapContract.json');

const web3 = new Web3('http://localhost:7545');
const contractAddress = '0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb';
const contract = new web3.eth.Contract(contractABI, contractAddress);
const accountAddress = '0x...'; // Your account
const privateKey = '0x...'; // Your private key

async function recordDeposit(voucherId, tokenId, companyId, branchId, customerAddress) {
    try {
        const tx = contract.methods.recordDeposit(
            voucherId,
            tokenId,
            companyId,
            branchId,
            customerAddress
        );
        
        const gas = await tx.estimateGas({ from: accountAddress });
        const gasPrice = await web3.eth.getGasPrice();
        
        const signedTx = await web3.eth.accounts.signTransaction({
            to: contractAddress,
            data: tx.encodeABI(),
            gas: gas,
            gasPrice: gasPrice
        }, privateKey);
        
        const receipt = await web3.eth.sendSignedTransaction(signedTx.rawTransaction);
        return receipt.transactionHash;
    } catch (error) {
        console.error('Blockchain deposit error:', error);
        return null;
    }
}

async function recordRedemption(voucherId, tokenId, companyId, branchId, customerAddress) {
    try {
        const tx = contract.methods.recordRedemption(
            voucherId,
            tokenId,
            companyId,
            branchId,
            customerAddress
        );
        
        const gas = await tx.estimateGas({ from: accountAddress });
        const gasPrice = await web3.eth.getGasPrice();
        
        const signedTx = await web3.eth.accounts.signTransaction({
            to: contractAddress,
            data: tx.encodeABI(),
            gas: gas,
            gasPrice: gasPrice
        }, privateKey);
        
        const receipt = await web3.eth.sendSignedTransaction(signedTx.rawTransaction);
        return receipt.transactionHash;
    } catch (error) {
        console.error('Blockchain redemption error:', error);
        return null;
    }
}

module.exports = { recordDeposit, recordRedemption };
```

---

## 6. Testing Blockchain Integration

### Test Script (PHP)

**File: `test_blockchain.php`**

```php
<?php
require_once 'includes/BlockchainService.php';

$blockchain = new BlockchainService();

// Test deposit
$voucherId = 'test-voucher-123';
$tokenId = 1;
$companyId = 1; // Kigaligas
$branchId = 1;
$customerAddress = '0x' . substr(hash('sha256', '+250788123456'), 0, 40);

echo "Recording deposit...\n";
$txHash = $blockchain->recordDeposit($voucherId, $tokenId, $companyId, $branchId, $customerAddress);
echo "Transaction Hash: " . $txHash . "\n";

// Check if deposited
$isDeposited = $blockchain->isVoucherDeposited($voucherId);
echo "Is deposited: " . ($isDeposited ? 'Yes' : 'No') . "\n";

// Get company balance
$balance = $blockchain->getCompanyBalance($companyId);
echo "Company Balance:\n";
print_r($balance);
```

---

## 7. Important Notes

1. **Gas Costs**: Each blockchain transaction costs gas (ETH). In production, you'll need to fund the account.

2. **Error Handling**: Always handle blockchain failures gracefully. If blockchain is down, the database should still work.

3. **Customer Address**: Since customers don't have wallets, use a hash of their phone number as their "address".

4. **Token IDs**: Each physical cylinder needs a unique token ID on blockchain. Map `cylinders.id` from database to blockchain token IDs.

5. **Async Operations**: Blockchain transactions are asynchronous. Consider using queues (Redis/RabbitMQ) for reliability.

6. **Privacy**: Only store minimal data on-chain. Customer details stay in database.

---

## 8. Production Considerations

- Use a **private/permissioned blockchain** (Hyperledger Fabric) for better control
- Implement **transaction retry logic** for failed transactions
- Monitor **gas prices** and adjust accordingly
- Set up **blockchain node monitoring** (health checks)
- Consider **batch transactions** to reduce gas costs

---

## Summary

The blockchain integration provides:
- ✅ Immutable audit trail of swaps
- ✅ Trust between companies
- ✅ Regulatory compliance
- ✅ Transparent cylinder movement tracking

The database handles all business logic, while blockchain provides the trust layer.

