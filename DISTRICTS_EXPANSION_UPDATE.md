# All Districts Expansion - Feature Update

## Overview
All 7 gas companies now have branches in all 30 districts of Rwanda. This enables customers to create vouchers and redeem them in any district across the country.

## Changes Made

### 1. Database Updates
- **File**: `add_branches_all_districts.sql`
- **What it does**: Creates 210 branches total (7 companies × 30 districts)
- **Execution**: Run this SQL script on your database to add all branches
  ```sql
  -- Run this file in your MySQL database
  source add_branches_all_districts.sql;
  ```
- **Verification**: After running, each company should have exactly 30 branches (one per district)

### 2. Branch Model Enhancements
- **File**: `src/Models/Branch.php`
- **New Method**: `findByCompanyAndDistrict(int $companyId, string $district)`
- **Updated Method**: `findByCompany()` now orders by district first, then by name

### 3. Create Voucher Form Improvements
- **File**: `views/vouchers/create.php`
- **Enhancement**: Branches are now grouped by district in the dropdown using `<optgroup>` tags
- **User Experience**: When selecting a company, you'll see branches organized by district, making it easier to find branches in specific districts
- **Example**: 
  ```
  Gasabo District
    - Hash Gas Gasabo
  Kicukiro District
    - Hash Gas Kicukiro
  ...

### 4. Redeem Voucher Form - Major Updates
- **File**: `views/vouchers/redeem.php`
- **Key Changes**:
  1. **Dynamic Branch Loading**: When you enter a voucher ID, the system:
     - Validates the voucher
     - Checks if it's expired or already used
     - Automatically loads only branches from the voucher's company
     - Shows voucher information (company, expiry date)
  
  2. **District Filtering**: 
     - Filter branches by district using the dropdown
     - Shows all 30 districts organized by province
     - Only shows branches from the voucher's company
  
  3. **Smart Validation**:
     - Prevents selecting invalid branches
     - Only enables the submit button after voucher is validated
     - Shows clear error messages for invalid/expired vouchers

### 5. API Endpoint
- **Route**: `/api/vouchers/details`
- **File**: `src/Controllers/VoucherController.php` - `getVoucherDetails()` method
- **File**: `index.php` - Route registration
- **Purpose**: Fetches voucher details and company branches for the redeem form
- **Returns**: JSON with voucher info and all branches for that company

## How It Works

### Creating a Voucher (Source Branch)
1. Select a gas company
2. Select a source branch from any of the 30 districts
   - Branches are grouped by district for easy selection
   - All 30 districts are available for each company
3. Complete the rest of the form
4. Voucher is created for that company

### Redeeming a Voucher (Destination Branch)
1. Enter the voucher ID (or scan QR code)
2. System automatically:
   - Validates the voucher
   - Shows voucher company and expiry date
   - Loads only branches from the voucher's company
3. (Optional) Filter branches by district
4. Select destination branch from any of the 30 districts (same company)
5. Redeem the voucher

## Benefits

✅ **National Coverage**: Every company operates in all 30 districts  
✅ **Flexible Redemption**: Customers can redeem vouchers in any district  
✅ **Better UX**: District grouping makes branch selection easier  
✅ **Smart Validation**: Prevents invalid branch selections  
✅ **Clear Feedback**: Shows voucher status and company information  

## Testing

### Step 1: Run the SQL Script
```bash
mysql -u root -p gas_swap_system < add_branches_all_districts.sql
```

Or in MySQL:
```sql
source add_branches_all_districts.sql;
```

### Step 2: Verify Branches
```sql
SELECT 
    c.name as company_name,
    COUNT(*) as branch_count,
    GROUP_CONCAT(DISTINCT b.district ORDER BY b.district SEPARATOR ', ') as districts
FROM branches b
JOIN companies c ON b.company_id = c.id
WHERE b.is_active = 1
GROUP BY c.id
ORDER BY c.name;
```

Expected: Each company should have 30 branches, covering all districts.

### Step 3: Test Create Voucher
1. Go to "Create Voucher"
2. Select any company (e.g., "Hash Gas")
3. Verify you see branches grouped by all 30 districts
4. Select a branch from any district
5. Create voucher

### Step 4: Test Redeem Voucher
1. Go to "Redeem Voucher"
2. Enter a voucher ID from step 3
3. Verify:
   - Voucher details appear (company, expiry)
   - Only branches from that company are shown
   - District filter works
   - Can select any branch from any district (same company)
4. Redeem voucher

## All 30 Districts Covered

### Kigali City (3 districts)
- Nyarugenge, Gasabo, Kicukiro

### Northern Province (5 districts)
- Musanze, Burera, Gicumbi, Rulindo, Gakenke

### Southern Province (8 districts)
- Nyanza, Muhanga, Kamonyi, Ruhango, Huye, Nyamagabe, Nyaruguru, Gisagara

### Eastern Province (7 districts)
- Rwamagana, Nyagatare, Gatsibo, Kayonza, Kirehe, Ngoma, Bugesera

### Western Province (7 districts)
- Rubavu, Rutsiro, Nyabihu, Ngororero, Karongi, Rusizi, Nyamasheke

## Companies with Full Coverage

1. **Société Pétrolière (SP)** - All 30 districts
2. **Oryx Energies Rwanda** - All 30 districts
3. **Tahacel Ltd** - All 30 districts
4. **Kigaligas** - All 30 districts
5. **Hash Gas** - All 30 districts
6. **Meru Gas** - All 30 districts
7. **Jibu Gas** - All 30 districts

## Files Modified

1. `add_branches_all_districts.sql` - New file (SQL script)
2. `src/Models/Branch.php` - Added `findByCompanyAndDistrict()` method
3. `src/Controllers/VoucherController.php` - Added `getVoucherDetails()` API method
4. `index.php` - Added API route
5. `views/vouchers/create.php` - Enhanced branch display with district grouping
6. `views/vouchers/redeem.php` - Complete rewrite with dynamic loading and filtering

## Next Steps

1. ✅ Run the SQL script to add all branches
2. ✅ Test creating vouchers in different districts
3. ✅ Test redeeming vouchers across districts
4. ✅ Verify all 30 districts appear for each company

## Notes

- The system still enforces same-company swaps (voucher company must match destination branch company)
- Customers can deposit in any district and redeem in any other district (same company)
- This solves the transportation problem across all of Rwanda
- Perfect for capstone demonstration showing national coverage

