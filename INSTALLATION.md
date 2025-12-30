# Installation Guide

## Prerequisites

- XAMPP (Apache + MySQL + PHP 8.0+)
- Web browser

## Step 1: Database Setup

1. Start XAMPP (Apache and MySQL)

2. Open phpMyAdmin: `http://localhost/phpmyadmin`

3. Create database:
   ```sql
   CREATE DATABASE gas_swap_system;
   ```

4. Import schema:
   - Select `gas_swap_system` database
   - Click "Import" tab
   - Choose file: `database_schema.sql`
   - Click "Go"

## Step 2: Configure Application

1. Open `src/config.php`
2. Verify database settings match your XAMPP configuration:
   ```php
   DB_HOST = '127.0.0.1'
   DB_NAME = 'gas_swap_system'
   DB_USER = 'root'
   DB_PASS = ''  // Empty for XAMPP default
   ```

3. Verify BASE_URL matches your project path:
   ```php
   BASE_URL = '/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system'
   ```

## Step 3: Setup Sample Data

1. Open in browser:
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/setup_sample_data.php
   ```

2. This will create sample cylinders for testing

## Step 4: Access Application

1. Open in browser:
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/index.php
   ```

2. Login with default admin:
   - **Phone**: `+250788000000`
   - **Password**: `Admin@123`

## Step 5: Test the System

1. **Create a Voucher**:
   - Go to "Create Voucher"
   - Select company (e.g., Kigaligas)
   - Select branch
   - Select cylinder type (6kg or 12kg)
   - Enter customer phone: `+250788123456`
   - Click "Create Voucher"

2. **Redeem a Voucher**:
   - Go to "Redeem Voucher"
   - Enter voucher ID (from created voucher)
   - Select destination branch
   - Click "Redeem Voucher"

## Features

✅ Multi-company support (Kigaligas, Hash Gas, Meru Gas, Jibu Gas)
✅ Multiple cylinder sizes (6kg, 12kg, 15kg)
✅ Voucher creation with QR code generation
✅ Voucher redemption
✅ Blockchain transaction logging (mock implementation)
✅ SMS/Email notifications (mock implementation)
✅ Admin dashboard with statistics

## File Structure

```
Smart gas cylinder and water bottle exchange system/
├── index.php                 # Front controller
├── .htaccess                # URL rewriting
├── database_schema.sql      # Database schema
├── setup_sample_data.php    # Sample data script
├── src/
│   ├── bootstrap.php        # Autoloader
│   ├── config.php           # Configuration
│   ├── Core/
│   │   ├── Database.php     # Database connection
│   │   └── Router.php        # Routing
│   ├── Controllers/         # Controllers
│   ├── Models/              # Data models
│   └── Services/            # Services (QR, Blockchain, Notifications)
├── views/                   # View templates
├── public/                  # Public assets
│   └── qr_codes/            # Generated QR codes
└── logs/                    # Application logs
```

## Troubleshooting

### 404 Not Found
- Check `.htaccess` file exists
- Verify Apache mod_rewrite is enabled
- Check BASE_URL in `src/config.php`

### Database Connection Error
- Verify MySQL is running in XAMPP
- Check database credentials in `src/config.php`
- Ensure database `gas_swap_system` exists

### QR Code Not Generating
- Check `public/qr_codes/` folder exists and is writable
- Verify internet connection (uses Google Charts API)

## Next Steps

1. **Blockchain Integration**: Replace mock `BlockchainService` with real Web3/Ethereum integration
2. **SMS Integration**: Configure Twilio or local SMS gateway in `NotificationService`
3. **Email Integration**: Configure SMTP in `NotificationService`
4. **Production Deployment**: Update BASE_URL, database credentials, enable HTTPS

## Support

For issues or questions, refer to:
- `SYSTEM_DESIGN.md` - System architecture
- `blockchain_integration.md` - Blockchain setup guide
- `README.md` - Project overview

