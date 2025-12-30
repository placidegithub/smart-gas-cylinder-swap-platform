# Smart Gas Cylinder Swap Platform - System Design Document

## Overview
A blockchain-based platform enabling customers to swap gas cylinders across districts in Rwanda without carrying cylinders on buses. Supports multiple gas companies (Kigaligas, Hash Gas, Meru Gas, Jibu Gas, etc.) and different cylinder sizes (6kg, 12kg, 15kg, etc.).

---

## 1. Problem Statement
In Rwanda, it is **illegal** to transport gas cylinders on buses between districts. This creates a major inconvenience for people moving between districts who own gas cylinders.

**Solution**: Customers deposit their cylinder at a source branch, receive a QR code voucher, travel without the cylinder, and redeem the voucher at a destination branch to receive an equivalent cylinder.

---

## 2. Supported Companies & Cylinder Types

### Companies
- **Kigaligas** (Code: KIGALIGAS)
- **Hash Gas** (Code: HASH)
- **Meru Gas** (Code: MERU)
- **Jibu Gas** (Code: JIBU)
- *Other companies can be added*

### Cylinder Sizes (per company)
- **6kg LPG** - Small cylinder
- **12kg LPG** - Medium cylinder (most common)
- **15kg LPG** - Large cylinder (if available)

**Note**: Each company may offer different sizes. The system tracks cylinder types per company.

---

## 3. Swap Logic & Rules

### 3.1 Same-Company Swap (Primary Use Case)
**Scenario**: Customer has a **Kigaligas 12kg** cylinder and wants to move from Kigali to Musanze.

**Process**:
1. Customer goes to **Kigaligas Kigali Branch** with their cylinder
2. Staff registers the deposit:
   - Scans/enters cylinder serial number
   - Verifies it's a valid Kigaligas 12kg cylinder
   - System locks the cylinder in database
3. System creates a **Swap Voucher**:
   - Voucher is valid for **any Kigaligas branch** in Rwanda
   - Customer can specify destination branch (optional)
   - Voucher expires in **30 days** (configurable)
4. QR code is generated and sent via SMS/Email
5. Customer travels with only the QR code
6. At destination, customer goes to **Kigaligas Musanze Branch**
7. Staff scans QR code:
   - System verifies voucher is valid, unused, not expired
   - System assigns an available **Kigaligas 12kg** cylinder from that branch
   - Marks voucher as used
   - Records transaction on blockchain

**Rule**: Customer must swap **same company, same size** (e.g., Kigaligas 12kg → Kigaligas 12kg)

---

### 3.2 Cross-Company Swap (Optional Feature)
**Scenario**: Customer has a **Hash Gas 6kg** but destination only has **Kigaligas 6kg** branches.

**Two Approaches**:

#### Approach A: Direct Cross-Company Swap (Requires Business Agreement)
- Companies agree to accept each other's cylinders
- Customer deposits Hash Gas 6kg at Kigali
- Receives voucher valid for **any company** (6kg size)
- Redeems at Kigaligas Musanze branch
- Companies settle cylinder balance monthly

#### Approach B: Company-Specific Only (Simpler Implementation)
- Customer can **only** swap within the same company
- If destination has no branches of their company, they must:
  - Return to source branch and cancel voucher, OR
  - Wait until their company opens a branch there

**Recommendation for Capstone**: Implement **Approach B** (same-company only) as the core feature. Document Approach A as future enhancement.

---

## 4. Database Schema Overview

### Key Tables

1. **`companies`** - Gas companies (Kigaligas, Hash Gas, etc.)
2. **`cylinder_types`** - Cylinder sizes per company (6kg, 12kg, etc.)
3. **`branches`** - Physical locations of each company
4. **`cylinders`** - Individual physical cylinders with serial numbers
5. **`users`** - Customers, staff, admins
6. **`swap_vouchers`** - QR code vouchers (core of the system)
7. **`swap_transactions`** - Audit trail of deposits/redemptions
8. **`notifications`** - SMS/Email records

### Important Fields

**`swap_vouchers` table**:
- `company_id` - Company of deposited cylinder
- `cylinder_type_id` - Size (6kg, 12kg, etc.)
- `destination_company_id` - NULL = same company, or different company for cross-company
- `status` - 'created', 'used', 'expired', 'cancelled'

**`cylinders` table**:
- `serial_number` - Unique identifier on physical cylinder
- `company_id` - Which company owns it
- `cylinder_type_id` - Size
- `current_branch_id` - Where it is now (NULL if with customer)
- `status` - 'in_branch', 'with_customer', 'reserved', etc.

---

## 5. User Registration & QR Code Generation

### 5.1 Registration Flow

**Option 1: On-Branch Registration (Primary)**
1. Customer arrives at branch with cylinder
2. Staff asks for:
   - **Phone number** (required, unique)
   - **Full name** (required)
   - **Email** (optional, for email notifications)
   - **National ID** (optional, for verification)
3. System creates user account automatically
4. Staff proceeds with cylinder deposit

**Option 2: Pre-Registration Online (Optional)**
1. Customer visits website/app
2. Signs up with phone + password (or OTP)
3. At branch, staff finds customer by phone number
4. Links cylinder to existing account

**Recommendation**: Start with **Option 1** (on-branch registration) for simplicity.

---

### 5.2 QR Code Generation

**QR Code Content**:
- Format: `https://swap.rw/voucher/{UUID}`
- Or just: `{UUID}` (e.g., `d6a8e3b2-4f1a-9c8e-2b5d-1a3f7e9c4d2b`)

**Generation Process**:
1. When staff confirms deposit, system:
   - Creates `swap_voucher` record with UUID
   - Generates QR code image (using library like `phpqrcode` or `qrcode.js`)
   - Saves QR image to server (`/uploads/qr-codes/{UUID}.png`)
   - Stores path in `swap_vouchers.qr_code_path`
2. QR code is displayed on screen and sent to customer

**Security**:
- QR code contains only UUID (not sensitive data)
- UUID is cryptographically random
- Voucher expires after 30 days
- One-time use only

---

### 5.3 Sending QR Code via SMS & Email

**SMS Format**:
```
Hello [Name]! Your gas cylinder swap voucher is ready.
Voucher ID: [UUID]
Valid until: [Date]
View QR: https://swap.rw/voucher/[UUID]
Or show this message at destination branch.
```

**Email Format**:
- Subject: "Your Gas Cylinder Swap Voucher - [Company Name]"
- Body: Includes QR code image attachment + link
- Link: `https://swap.rw/voucher/[UUID]`

**Implementation**:
- **SMS**: Use SMS gateway (e.g., Twilio, local Rwandan provider like MTN Rwanda API)
- **Email**: Use SMTP (Gmail, SendGrid, etc.) or PHP `mail()` function

**Fallback**: If SMS/Email fails, customer can:
- Take screenshot of QR code at branch
- Receive printed QR code receipt
- Access voucher via website using phone number

---

## 6. Blockchain Integration

### 6.1 Why Blockchain?

**Problem**: Without blockchain, a single company could manipulate records. With blockchain:
- **Immutability**: Swap history cannot be altered
- **Transparency**: All companies can verify transactions
- **Trust**: Regulators can audit cylinder movements
- **Multi-company**: Shared ledger for cross-company swaps

### 6.2 Blockchain Architecture

**Technology**: Private Ethereum network (Ganache for development) or Hyperledger Fabric

**Smart Contract Functions**:

```solidity
// Register a cylinder on blockchain
function registerCylinder(
    uint256 tokenId,
    uint256 companyId,
    uint256 cylinderTypeId,
    string memory serialNumber
) public;

// Record cylinder deposit (when voucher created)
function recordDeposit(
    string memory voucherId,
    uint256 tokenId,
    uint256 companyId,
    uint256 branchId,
    address customerAddress
) public returns (bytes32 txHash);

// Record cylinder redemption (when voucher used)
function recordRedemption(
    string memory voucherId,
    uint256 tokenId,
    uint256 companyId,
    uint256 branchId,
    address customerAddress
) public returns (bytes32 txHash);
```

### 6.3 Integration Flow

**When Voucher is Created**:
1. Database: Create `swap_voucher` record
2. Blockchain: Call `recordDeposit()` smart contract
3. Database: Save `blockchain_tx_hash` in `swap_transactions` table

**When Voucher is Redeemed**:
1. Database: Update `swap_voucher` status to 'used'
2. Blockchain: Call `recordRedemption()` smart contract
3. Database: Save `blockchain_tx_hash` in `swap_transactions` table

**Data Stored On-Chain**:
- Minimal data: voucher ID, cylinder token ID, company ID, branch ID, timestamp
- **Not stored**: Customer phone, email, name (privacy)

**Data Stored Off-Chain (Database)**:
- All customer details
- QR code images
- Full transaction history
- Branch inventory

---

## 7. System Architecture

```
┌─────────────────┐
│   Web Frontend  │ (React/Vue.js or PHP)
│  (Customer App) │
└────────┬────────┘
         │
┌────────▼─────────────────────────────────┐
│         Backend API (PHP/Node.js)       │
│  ┌──────────────────────────────────┐   │
│  │  Business Logic Layer            │   │
│  │  - User Management               │   │
│  │  - Voucher Creation/Redemption   │   │
│  │  - QR Code Generation            │   │
│  └──────────────────────────────────┘   │
│  ┌──────────────────────────────────┐   │
│  │  Database Layer (MySQL)          │   │
│  │  - Users, Companies, Branches    │   │
│  │  - Cylinders, Vouchers           │   │
│  └──────────────────────────────────┘   │
│  ┌──────────────────────────────────┐   │
│  │  Blockchain Integration          │   │
│  │  - Smart Contract Calls          │   │
│  │  - Transaction Hashing           │   │
│  └──────────────────────────────────┘   │
│  ┌──────────────────────────────────┐   │
│  │  Notification Service            │   │
│  │  - SMS Gateway                   │   │
│  │  - Email Service                 │   │
│  └──────────────────────────────────┘   │
└─────────────────────────────────────────┘
         │
┌────────▼────────┐
│  Blockchain     │ (Ethereum/Hyperledger)
│  Network        │
└─────────────────┘
```

---

## 8. Key Features

### Must-Have Features
1. ✅ Multi-company support (Kigaligas, Hash Gas, Meru Gas, Jibu Gas)
2. ✅ Multiple cylinder sizes (6kg, 12kg, 15kg)
3. ✅ Branch management per company
4. ✅ Customer registration (phone-based)
5. ✅ Cylinder deposit & voucher creation
6. ✅ QR code generation
7. ✅ QR code redemption at destination
8. ✅ SMS/Email notifications
9. ✅ Blockchain transaction logging
10. ✅ Admin dashboard (view swaps, statistics)

### Nice-to-Have Features
1. Customer web portal (view swap history)
2. Mobile app (scan QR codes)
3. Map view (find nearest branches)
4. Cross-company swap support
5. Payment integration (deposit/refund)
6. Cylinder tracking (where is my cylinder now?)
7. Analytics dashboard (swaps per company/district)

---

## 9. User Flows

### Flow 1: Customer Deposits Cylinder
1. Customer arrives at **Kigaligas Kigali Branch** with **Kigaligas 12kg** cylinder
2. Staff asks: "Phone number?" → Customer: "+250788123456"
3. System checks: User exists? If not, create account
4. Staff scans cylinder serial number (or enters manually)
5. System verifies: Valid Kigaligas 12kg cylinder?
6. System creates voucher:
   - Generates UUID
   - Sets expiry: 30 days from now
   - Links to customer account
7. System generates QR code image
8. System sends SMS: "Your voucher: [link]"
9. System sends Email (if provided): QR code attachment
10. System calls blockchain: `recordDeposit(...)`
11. Staff prints receipt with QR code (backup)
12. Customer leaves with QR code on phone

### Flow 2: Customer Redeems Voucher
1. Customer arrives at **Kigaligas Musanze Branch**
2. Customer shows QR code (on phone or printed)
3. Staff scans QR code
4. System validates:
   - Voucher exists?
   - Status = 'created'?
   - Not expired?
   - Same company (Kigaligas)?
5. System finds available **Kigaligas 12kg** cylinder at branch
6. System updates:
   - Voucher status = 'used'
   - Assigns cylinder to customer
   - Records transaction
7. System calls blockchain: `recordRedemption(...)`
8. Staff gives cylinder to customer
9. Customer leaves with new cylinder

---

## 10. Implementation Recommendations

### Technology Stack
- **Backend**: PHP (XAMPP) or Node.js
- **Database**: MySQL (via XAMPP)
- **Frontend**: HTML/CSS/JavaScript or React/Vue.js
- **Blockchain**: Ethereum (Ganache for testing) + Solidity
- **QR Code**: `phpqrcode` library or `qrcode.js`
- **SMS**: Twilio or local Rwandan SMS API
- **Email**: PHPMailer or SendGrid

### Development Phases

**Phase 1: Core Database & Backend**
- Create database schema
- Implement user registration
- Implement voucher creation
- Implement voucher redemption

**Phase 2: QR Code & Notifications**
- Generate QR codes
- Send SMS notifications
- Send Email notifications

**Phase 3: Blockchain Integration**
- Set up Ganache (local blockchain)
- Write Solidity smart contract
- Integrate contract calls from backend

**Phase 4: Frontend & UI**
- Customer registration form
- Staff dashboard (create/redeem vouchers)
- Admin dashboard (statistics)

**Phase 5: Testing & Deployment**
- Test all flows
- Deploy to server
- Demo to stakeholders

---

## 11. Example Queries

### Find Available Cylinders at Branch
```sql
SELECT c.*, ct.name as type_name, ct.capacity_kg
FROM cylinders c
JOIN cylinder_types ct ON c.cylinder_type_id = ct.id
WHERE c.current_branch_id = 5
  AND c.company_id = 1
  AND c.cylinder_type_id = 2  -- 12kg
  AND c.status = 'in_branch';
```

### Get Customer Swap History
```sql
SELECT sv.*, c1.name as source_branch, c2.name as dest_branch, comp.name as company_name
FROM swap_vouchers sv
JOIN branches b1 ON sv.source_branch_id = b1.id
JOIN branches b2 ON sv.redeemed_branch_id = b2.id
JOIN companies comp ON sv.company_id = comp.id
WHERE sv.user_id = 10
ORDER BY sv.created_at DESC;
```

### Count Swaps per Company
```sql
SELECT c.name, COUNT(*) as total_swaps
FROM swap_vouchers sv
JOIN companies c ON sv.company_id = c.id
WHERE sv.status = 'used'
GROUP BY c.id;
```

---

## 12. Security Considerations

1. **QR Code Security**: UUIDs are random and unguessable
2. **Voucher Expiry**: 30-day limit prevents abuse
3. **One-Time Use**: Voucher status prevents reuse
4. **Blockchain Immutability**: Prevents record tampering
5. **Phone Verification**: Optional OTP verification for registration
6. **Staff Authentication**: Staff must login to create/redeem vouchers

---

## Conclusion

This system enables seamless gas cylinder swaps across Rwanda while complying with transportation laws. The blockchain component provides trust and auditability, especially important for multi-company operations.

**Next Steps**:
1. Review and approve database schema
2. Set up development environment (XAMPP, Ganache)
3. Begin Phase 1 implementation

