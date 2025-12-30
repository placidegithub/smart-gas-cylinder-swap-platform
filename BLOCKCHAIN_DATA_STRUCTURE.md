# Blockchain Data Structure - What's Stored On-Chain vs Off-Chain

## 📊 Overview

This document shows **exactly what data is stored on the blockchain** (smart contract) versus what's stored in the **MySQL database** (off-chain).

---

## 🔗 ON-CHAIN (Blockchain Smart Contract)

### What Gets Stored on Blockchain:

The blockchain stores **minimal, essential data** for **auditability and trust**. It does **NOT** store personal customer information (privacy).

### 1. **Cylinder Registration** (when cylinder enters system)

```solidity
struct Cylinder {
    uint256 tokenId;           // e.g., 12345 (unique ID)
    uint256 companyId;         // e.g., 1 (Kigaligas)
    uint256 cylinderTypeId;   // e.g., 2 (12kg)
    string serialNumber;       // e.g., "KIG-001-1234"
    bool isRegistered;         // true
    uint256 registeredAt;      // Unix timestamp
}
```

**Example Record:**
```
tokenId: 12345
companyId: 1 (Kigaligas)
cylinderTypeId: 2 (12kg)
serialNumber: "KIG-001-1234"
isRegistered: true
registeredAt: 1703847600
```

---

### 2. **Deposit Record** (when voucher is created)

```solidity
struct SwapDeposit {
    string voucherId;          // e.g., "faaca946-e8b8-4a6f-aac1-f207659f6224"
    uint256 tokenId;           // e.g., 12345 (cylinder being deposited)
    uint256 companyId;         // e.g., 1 (Kigaligas)
    uint256 branchId;          // e.g., 5 (Kigali Branch)
    address customerAddress;   // e.g., "0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb" (hash of phone)
    uint256 timestamp;         // Unix timestamp
}
```

**Example Record:**
```
voucherId: "faaca946-e8b8-4a6f-aac1-f207659f6224"
tokenId: 12345
companyId: 1
branchId: 5
customerAddress: "0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb"
timestamp: 1703847600
```

**Transaction Hash:** `0xabc123def456...` (stored in database)

---

### 3. **Redemption Record** (when voucher is used)

```solidity
struct SwapRedemption {
    string voucherId;          // Same voucher ID
    uint256 tokenId;          // e.g., 12350 (NEW cylinder given)
    uint256 companyId;         // e.g., 1 (Kigaligas)
    uint256 branchId;          // e.g., 8 (Musanze Branch)
    address customerAddress;   // Same customer address
    uint256 timestamp;         // Unix timestamp
}
```

**Example Record:**
```
voucherId: "faaca946-e8b8-4a6f-aac1-f207659f6224"
tokenId: 12350 (different cylinder - new one given)
companyId: 1
branchId: 8
customerAddress: "0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb"
timestamp: 1703934000
```

**Transaction Hash:** `0xdef789ghi012...` (stored in database)

---

### 4. **Company Balance** (aggregated stats)

```solidity
struct CompanyBalance {
    uint256 totalDeposits;     // e.g., 150
    uint256 totalRedemptions;  // e.g., 120
    uint256 netBalance;        // e.g., 30 (deposits - redemptions)
}
```

**Example for Kigaligas (companyId: 1):**
```
totalDeposits: 150
totalRedemptions: 120
netBalance: 30
```

---

### 5. **Events** (Emitted for each transaction)

Events are **immutable logs** on blockchain:

```solidity
event DepositRecorded(
    string indexed voucherId,
    uint256 indexed tokenId,
    uint256 indexed companyId,
    uint256 branchId,
    address customerAddress,
    uint256 timestamp
);
```

**Example Event:**
```
Event: DepositRecorded
voucherId: "faaca946-e8b8-4a6f-aac1-f207659f6224"
tokenId: 12345
companyId: 1
branchId: 5
customerAddress: "0x742d35Cc6634C0532925a3b844Bc9e7595f0bEb"
timestamp: 1703847600
Block Number: 12345678
Transaction Hash: "0xabc123def456..."
```

---

## 💾 OFF-CHAIN (MySQL Database)

### What Gets Stored in Database:

The database stores **all detailed information** including customer personal data, QR codes, notifications, etc.

### 1. **swap_vouchers** Table

```sql
id: "faaca946-e8b8-4a6f-aac1-f207659f6224"
user_id: 10 (customer)
company_id: 1
cylinder_type_id: 2
source_branch_id: 5
deposited_cylinder_id: 12345
qr_code_path: "/public/qr_codes/faaca946.png"
qr_code_data: "faaca946-e8b8-4a6f-aac1-f207659f6224"
status: "created"
expires_at: "2025-01-28 10:00:00"
created_at: "2024-12-29 10:00:00"
```

**Contains:** Full voucher details, QR code paths, expiry dates, customer links

---

### 2. **swap_transactions** Table

```sql
id: 1
swap_voucher_id: "faaca946-e8b8-4a6f-aac1-f207659f6224"
action: "deposit"
branch_id: 5
cylinder_id: 12345
user_id: 10
performed_by_user_id: 2 (staff)
blockchain_tx_hash: "0xabc123def456..."  ← Links to blockchain!
timestamp: "2024-12-29 10:00:00"
```

**Contains:** Links to blockchain via `blockchain_tx_hash`, staff who performed action, timestamps

---

### 3. **users** Table

```sql
id: 10
full_name: "John Doe"
phone: "+250786183686"
email: "john@example.com"
national_id: "1234567890123456"
role: "customer"
```

**Contains:** Customer personal information (NOT on blockchain for privacy)

---

### 4. **cylinders** Table

```sql
id: 12345
company_id: 1
cylinder_type_id: 2
serial_number: "KIG-001-1234"
current_branch_id: 5
status: "reserved"
blockchain_token_id: "12345"  ← Links to blockchain!
```

**Contains:** Full cylinder inventory, current location, status

---

### 5. **notifications** Table

```sql
id: 1
user_id: 10
swap_voucher_id: "faaca946-e8b8-4a6f-aac1-f207659f6224"
channel: "sms"
recipient: "+250786183686"
message: "Hello! Your gas cylinder swap voucher is ready..."
status: "sent"
sent_at: "2024-12-29 10:00:05"
```

**Contains:** SMS/Email notification records

---

## 🔄 How They Connect

### The Link Between Blockchain and Database:

1. **When voucher is created:**
   - Database: Creates `swap_vouchers` record
   - Database: Creates `swap_transactions` record (action: "deposit")
   - Blockchain: Calls `recordDeposit()` → stores deposit struct
   - Database: Saves `blockchain_tx_hash` in `swap_transactions` table

2. **When voucher is redeemed:**
   - Database: Updates `swap_vouchers` status to "used"
   - Database: Creates `swap_transactions` record (action: "redemption")
   - Blockchain: Calls `recordRedemption()` → stores redemption struct
   - Database: Saves `blockchain_tx_hash` in `swap_transactions` table

### Example Flow:

```
1. Staff creates voucher
   ↓
2. Database: INSERT INTO swap_vouchers (...)
   ↓
3. Database: INSERT INTO swap_transactions (action='deposit', ...)
   ↓
4. Blockchain: recordDeposit() → Returns txHash "0xabc123..."
   ↓
5. Database: UPDATE swap_transactions SET blockchain_tx_hash = "0xabc123..."
```

---

## 📋 Summary Table

| Data Type | Stored On Blockchain? | Stored In Database? | Why? |
|-----------|----------------------|---------------------|------|
| Voucher ID | ✅ Yes | ✅ Yes | Links both systems |
| Cylinder Token ID | ✅ Yes | ✅ Yes | Links both systems |
| Company ID | ✅ Yes | ✅ Yes | For balance tracking |
| Branch ID | ✅ Yes | ✅ Yes | Location tracking |
| Customer Address (hash) | ✅ Yes | ❌ No | Privacy - only hash on-chain |
| Customer Phone | ❌ No | ✅ Yes | Privacy - never on-chain |
| Customer Name | ❌ No | ✅ Yes | Privacy - never on-chain |
| Customer Email | ❌ No | ✅ Yes | Privacy - never on-chain |
| QR Code Image | ❌ No | ✅ Yes | Too large for blockchain |
| Transaction Hash | ❌ No | ✅ Yes | Stored in database for reference |
| Timestamps | ✅ Yes | ✅ Yes | Both need timestamps |
| Company Balances | ✅ Yes | ✅ Yes | Calculated from blockchain |

---

## 🎯 Key Points

1. **Blockchain = Immutable Audit Trail**
   - Cannot be changed or deleted
   - Proves swaps happened
   - Trust between companies

2. **Database = Full Details**
   - Customer information (private)
   - QR codes, images
   - Staff actions
   - Notifications

3. **They Work Together**
   - Database handles business logic
   - Blockchain provides trust layer
   - Linked via `blockchain_tx_hash`

---

## 🔍 How to View Blockchain Records

### In Your Current System (Mock):

Check `logs/blockchain.log`:
```
[2024-12-29 10:00:00] DEPOSIT - Voucher: faaca946-e8b8-4a6f-aac1-f207659f6224, TxHash: 0xabc123...
[2024-12-29 11:00:00] REDEMPTION - Voucher: faaca946-e8b8-4a6f-aac1-f207659f6224, TxHash: 0xdef789...
```

### In Real Blockchain (Ethereum):

1. Go to Etherscan (or your blockchain explorer)
2. Search for transaction hash: `0xabc123...`
3. See:
   - Block number
   - Gas used
   - Event logs
   - Contract address

---

## 💡 For Your Capstone Presentation

**You can say:**

> "The blockchain stores minimal, essential data for auditability:
> - Voucher IDs
> - Cylinder token IDs
> - Company and branch IDs
> - Customer address hash (not personal info)
> - Timestamps
> 
> All customer personal information (phone, name, email) stays in the database for privacy compliance.
> 
> The two systems are linked via transaction hashes stored in the database, allowing full traceability while maintaining privacy."

This shows you understand:
- ✅ Privacy (no personal data on-chain)
- ✅ Immutability (blockchain audit trail)
- ✅ Efficiency (minimal on-chain data)
- ✅ Integration (database + blockchain working together)

