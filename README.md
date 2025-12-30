# Smart Gas Cylinder and Water Bottle Swap Platform

A blockchain-based platform enabling customers to swap gas cylinders across districts in Rwanda without carrying cylinders on buses.

## 🎯 Problem Statement

In Rwanda, it is **illegal** to transport gas cylinders on buses between districts. This system allows customers to:
1. Deposit their cylinder at a source branch
2. Receive a QR code voucher
3. Travel without the cylinder
4. Redeem the voucher at a destination branch to receive an equivalent cylinder

## 🏢 Supported Companies

- **Kigaligas** (Code: KIGALIGAS)
- **Hash Gas** (Code: HASH)
- **Meru Gas** (Code: MERU)
- **Jibu Gas** (Code: JIBU)
- *Other companies can be added*

## 📦 Cylinder Sizes

Each company supports different cylinder sizes:
- **6kg LPG** - Small cylinder
- **12kg LPG** - Medium cylinder (most common)
- **15kg LPG** - Large cylinder (if available)

## 📁 Project Structure

```
Smart gas cylinder and water bottle exchange system/
│
├── database_schema.sql          # Complete MySQL database schema
├── SYSTEM_DESIGN.md             # Comprehensive system design document
├── CylinderSwapContract.sol     # Solidity smart contract
├── blockchain_integration.md    # Blockchain integration guide
└── README.md                    # This file
```

## 🗄️ Database Schema

The database includes:

- **`companies`** - Gas companies (Kigaligas, Hash Gas, etc.)
- **`cylinder_types`** - Cylinder sizes per company (6kg, 12kg, etc.)
- **`branches`** - Physical locations of each company
- **`cylinders`** - Individual physical cylinders with serial numbers
- **`users`** - Customers, staff, admins
- **`swap_vouchers`** - QR code vouchers (core of the system)
- **`swap_transactions`** - Audit trail of deposits/redemptions
- **`notifications`** - SMS/Email records

### Setup Database

1. Open XAMPP and start MySQL
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database: `gas_swap_system`
4. Import `database_schema.sql`

```sql
CREATE DATABASE gas_swap_system;
USE gas_swap_system;
SOURCE database_schema.sql;
```

## 🔗 Blockchain Integration

### Smart Contract

The `CylinderSwapContract.sol` provides:
- Cylinder registration
- Deposit recording (when voucher created)
- Redemption recording (when voucher used)
- Company balance tracking

### Setup Blockchain (Development)

1. **Install Ganache**: https://trufflesuite.com/ganache/
2. **Start Ganache**: `ganache-cli --port 7545`
3. **Deploy Contract**: Use Remix IDE (https://remix.ethereum.org/)
   - Copy `CylinderSwapContract.sol` to Remix
   - Compile and deploy to Ganache network
   - Save contract address

See `blockchain_integration.md` for detailed integration guide.

## 🔄 How It Works

### Flow 1: Customer Deposits Cylinder

1. Customer arrives at **Kigaligas Kigali Branch** with **Kigaligas 12kg** cylinder
2. Staff registers customer (phone + name) if new
3. Staff scans cylinder serial number
4. System creates swap voucher with QR code
5. QR code sent via SMS/Email
6. Transaction recorded on blockchain
7. Customer leaves with QR code

### Flow 2: Customer Redeems Voucher

1. Customer arrives at **Kigaligas Musanze Branch**
2. Customer shows QR code
3. Staff scans QR code
4. System validates voucher (not expired, not used)
5. System assigns available cylinder
6. Transaction recorded on blockchain
7. Customer receives new cylinder

## 🔐 Swap Rules

### Same-Company Swap (Primary)

- Customer must swap **same company, same size**
- Example: Kigaligas 12kg → Kigaligas 12kg
- Voucher valid for **any branch** of the same company
- Voucher expires in **30 days**

### Cross-Company Swap (Future)

- Optional feature for companies with agreements
- Allows swapping between different companies
- Requires business settlement logic

## 📱 Features

### Must-Have Features ✅
- Multi-company support
- Multiple cylinder sizes
- Branch management
- Customer registration (phone-based)
- Cylinder deposit & voucher creation
- QR code generation
- QR code redemption
- SMS/Email notifications
- Blockchain transaction logging
- Admin dashboard

### Nice-to-Have Features 🎁
- Customer web portal
- Mobile app
- Map view (find nearest branches)
- Cross-company swap support
- Payment integration
- Cylinder tracking

## 🛠️ Technology Stack

- **Backend**: PHP (XAMPP) or Node.js
- **Database**: MySQL (via XAMPP)
- **Frontend**: HTML/CSS/JavaScript or React/Vue.js
- **Blockchain**: Ethereum (Ganache for testing) + Solidity
- **QR Code**: `phpqrcode` library or `qrcode.js`
- **SMS**: Twilio or local Rwandan SMS API
- **Email**: PHPMailer or SendGrid

## 📚 Documentation

- **`SYSTEM_DESIGN.md`** - Complete system design, user flows, database queries
- **`blockchain_integration.md`** - How to integrate blockchain with backend
- **`database_schema.sql`** - SQL schema with sample data

## 🚀 Next Steps

1. ✅ Review database schema (`database_schema.sql`)
2. ✅ Review system design (`SYSTEM_DESIGN.md`)
3. ⏭️ Set up development environment (XAMPP, Ganache)
4. ⏭️ Implement backend API (voucher creation/redemption)
5. ⏭️ Implement QR code generation
6. ⏭️ Integrate SMS/Email notifications
7. ⏭️ Deploy smart contract and integrate blockchain
8. ⏭️ Build frontend (staff dashboard, customer portal)
9. ⏭️ Test end-to-end flows
10. ⏭️ Deploy to production

## 📝 Key Design Decisions

1. **Multi-Company Support**: Database designed to handle multiple gas companies
2. **Cylinder Types**: Each company can have different cylinder sizes
3. **Same-Company Swaps**: Primary use case (simpler to implement)
4. **Blockchain**: Used for audit trail, not replacing database
5. **QR Codes**: Contain only UUID, not sensitive data
6. **Phone-Based Registration**: Simple, no email required
7. **30-Day Expiry**: Prevents voucher abuse

## 🔍 Example Queries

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
SELECT sv.*, b1.name as source_branch, b2.name as dest_branch, comp.name as company_name
FROM swap_vouchers sv
JOIN branches b1 ON sv.source_branch_id = b1.id
JOIN branches b2 ON sv.redeemed_branch_id = b2.id
JOIN companies comp ON sv.company_id = comp.id
WHERE sv.user_id = 10
ORDER BY sv.created_at DESC;
```

## 📞 Support

For questions or issues, refer to:
- `SYSTEM_DESIGN.md` for system architecture
- `blockchain_integration.md` for blockchain setup
- `database_schema.sql` for database structure

## 📄 License

This is a capstone project for academic purposes.

---

**Built with ❤️ for solving Rwanda's gas cylinder transportation challenge**

