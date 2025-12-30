# How to Update Your Database

## Option 1: Re-import Full Database Schema (Recommended - Gets Everything)

This will **replace** your current database with the updated version (includes real companies + all 30 districts).

### Steps:

1. **Open phpMyAdmin**:
   - Go to: `http://localhost/phpmyadmin`
   - Make sure XAMPP MySQL is running

2. **Backup Your Current Data** (Optional but recommended):
   - Select database: `gas_swap_system`
   - Click "Export" tab
   - Click "Go" to download backup

3. **Drop Existing Database**:
   - Select database: `gas_swap_system`
   - Click "Operations" tab
   - Click "Drop the database (DROP)" button
   - Confirm deletion

4. **Create New Database**:
   - Click "New" in left sidebar
   - Database name: `gas_swap_system`
   - Collation: `utf8mb4_general_ci`
   - Click "Create"

5. **Import Updated Schema**:
   - Select database: `gas_swap_system`
   - Click "Import" tab
   - Click "Choose File"
   - Select: `database_schema.sql`
   - Click "Go" at bottom

6. **Run Sample Data Script**:
   - Go to: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/setup_sample_data.php`
   - This creates sample cylinders for testing

7. **Add Districts** (if not already in schema):
   - In phpMyAdmin, select `gas_swap_system`
   - Click "SQL" tab
   - Copy contents of `add_districts_to_existing_db.sql`
   - Paste and click "Go"

**Done!** Your database now has:
- ✅ Real companies (SP, Oryx, Tahacel, etc.)
- ✅ All 30 districts
- ✅ Sample branches
- ✅ Sample cylinders

---

## Option 2: Just Add Districts (Keep Existing Data)

If you want to **keep your existing vouchers and data**, just add districts:

### Steps:

1. **Open phpMyAdmin**:
   - Go to: `http://localhost/phpmyadmin`
   - Select database: `gas_swap_system`

2. **Add Districts Table**:
   - Click "SQL" tab
   - Open file: `add_districts_to_existing_db.sql`
   - Copy **ALL** the SQL code
   - Paste into SQL tab
   - Click "Go"

3. **Update Companies** (Optional - to get real company names):
   - Click "SQL" tab
   - Run this SQL:

```sql
-- Update or add real companies
INSERT INTO companies (name, code, description, contact_phone, contact_email) VALUES
('Société Pétrolière (SP)', 'SP', 'Leading oil marketing company in Rwanda, established 1967. Operates 63 service stations and major LPG distributor.', '+250788123456', 'info@sp.rw'),
('Oryx Energies Rwanda', 'ORYX', 'Operating since 2015, supplies LPG and hydrocarbon products. 17 service stations nationwide.', '+250788234567', 'info@oryxenergies.rw'),
('Tahacel Ltd', 'TAHACEL', 'LPG cooking gas distributor, founded 2018. Focuses on affordable LPG solutions.', '+250788345678', 'info@tahacel.rw')
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description);
```

**Done!** Districts are added, existing data is preserved.

---

## Option 3: Quick Test (Without Re-importing)

If you just want to **test quickly**:

1. **Keep your current database** (don't change anything)
2. **Just test the system** - it already works!
3. The companies you see are fine for testing

---

## Which Option Should You Choose?

- **Option 1**: If you want everything fresh with real companies ✅ **Recommended**
- **Option 2**: If you have important test data you want to keep
- **Option 3**: If you just want to test the system works

---

## After Updating - Test It!

1. **Login**: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/index.php`
   - Phone: `+250788000000`
   - Password: `Admin@123`

2. **Create Voucher**:
   - Click "Create Voucher"
   - You should see: **Société Pétrolière (SP)**, **Oryx Energies**, **Tahacel**, etc.

3. **Redeem Voucher**:
   - Click "Redeem Voucher"
   - You should see district filter dropdown with all 30 districts!

---

## Troubleshooting

### "Table already exists" error
- This means districts table already exists
- Skip that part, continue with rest

### "Duplicate entry" error
- This means data already exists
- That's OK, continue

### Companies not showing
- Make sure you imported `database_schema.sql` completely
- Check `companies` table has 7 companies

---

**Need help?** Tell me which option you chose and what error (if any) you see!

