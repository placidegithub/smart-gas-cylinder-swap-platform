# Quick Database Setup - Step by Step

## Problem: "Unknown database 'gas_swap_system'"

This means the database doesn't exist yet. Follow these steps:

---

## Step 1: Create the Database

### Method A: Using phpMyAdmin (Easiest)

1. **Open phpMyAdmin**: `http://localhost/phpmyadmin`

2. **Create Database**:
   - Click "New" button (left sidebar)
   - Database name: `gas_swap_system`
   - Collation: `utf8mb4_unicode_ci` (or `utf8mb4_general_ci`)
   - Click "Create" button

3. **Done!** Database is created.

---

### Method B: Using SQL File

1. **Open phpMyAdmin**: `http://localhost/phpmyadmin`

2. **Click "SQL" tab** (at the top)

3. **Copy and paste this**:
   ```sql
   CREATE DATABASE IF NOT EXISTS gas_swap_system 
   CHARACTER SET utf8mb4 
   COLLATE utf8mb4_unicode_ci;
   ```

4. **Click "Go"**

5. **Select the database**: Click `gas_swap_system` in left sidebar

---

## Step 2: Import Database Schema

1. **Make sure** `gas_swap_system` database is selected (left sidebar)

2. **Click "Import" tab** (at the top)

3. **Click "Choose File"**

4. **Select**: `database_schema.sql` (from your project folder)

5. **Click "Go"** at bottom

6. **Wait** for import to complete (should see "Import has been successfully finished")

---

## Step 3: Add Districts

1. **Make sure** `gas_swap_system` database is selected

2. **Click "SQL" tab**

3. **Open file**: `add_districts_to_existing_db.sql`

4. **Copy ALL the SQL code** from that file

5. **Paste** into SQL box

6. **Click "Go"**

---

## Step 4: Create Sample Cylinders

1. **Open in browser**:
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/setup_sample_data.php
   ```

2. **You should see**: "Successfully created XXX sample cylinders!"

---

## Step 5: Test the System

1. **Go to**: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/index.php`

2. **Login**:
   - Phone: `+250788000000`
   - Password: `Admin@123`

3. **Create a voucher** - should work now!

---

## Troubleshooting

### "Access denied" error
- Make sure MySQL is running in XAMPP
- Check MySQL is started (green in XAMPP Control Panel)

### "Table already exists" error
- This is OK - means some tables already exist
- Continue with import

### Still getting "Unknown database" error
- Make sure you **created** the database first (Step 1)
- Check database name is exactly: `gas_swap_system` (no spaces, lowercase)

---

**Follow Step 1 first, then continue with the rest!**

