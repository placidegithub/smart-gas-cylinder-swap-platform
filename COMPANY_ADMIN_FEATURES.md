# Company Admin Features - Complete Guide

## Overview

Company administrators have full control over their own company's operations. They can only manage their assigned company and cannot access other companies' data.

## Access Control

- **Role**: `company_admin`
- **Company Assignment**: Each company admin is linked to ONE company via `company_id` in the `users` table
- **Isolation**: Company admins can ONLY see and manage data for their assigned company

## Features Available to Company Admin

### 1. Company Dashboard (`/company/dashboard`)

**What it shows:**
- Total branches count
- Total staff members count
- Total vouchers created
- Redeemed vouchers count
- Total unique customers
- Recent vouchers (last 5)

**Quick Actions:**
- Add New Branch
- Add Staff Member
- Edit Company Profile

### 2. Branch Management (`/company/branches`)

**Features:**
- ✅ **View all branches** - See all branches belonging to their company
- ✅ **Add new branch** - Create new branch locations
- ✅ **Edit branch** - Update branch details (name, district, address, phone)
- ✅ **Delete branch** - Soft delete (sets `is_active = 0`)

**Branch Fields:**
- Name (required)
- District (required, from Rwanda's 30 districts)
- Address (optional)
- Contact Phone (optional)

**Access Control:**
- Can only view/edit/delete branches that belong to their company
- Cannot access other companies' branches

### 3. Staff Management (`/company/staff`)

**Features:**
- ✅ **View all staff** - See all staff members in their company
- ✅ **Add staff member** - Create new staff accounts
- ✅ **Edit staff member** - Update staff information
- ✅ **Assign staff to branches** - Link staff to specific branches via `branch_staff` table
- ✅ **Enable/Disable staff** - Activate or deactivate staff accounts

**Staff Fields:**
- Full Name (required)
- Phone Number (required, format: +2507XXXXXXXX)
- Email (optional)
- National ID (optional)
- Assigned Branch (optional - can assign to specific branch)
- Position/Title (optional - e.g., Manager, Clerk, Operator)
- Password (required for new staff, optional when editing)

**Branch Assignment:**
- Staff can be assigned to a specific branch
- Uses `branch_staff` table to link staff to branches
- Staff can be reassigned to different branches
- Position/title is stored with branch assignment

**Access Control:**
- Can only view/edit staff that belong to their company
- Cannot access other companies' staff

### 4. Company Profile (`/company/profile`)

**Features:**
- ✅ **View company information**
- ✅ **Edit company profile** - Update company details

**Editable Fields:**
- Company Name (required)
- Contact Phone (optional)
- Contact Email (optional)
- Description (optional)

**Access Control:**
- Can only edit their own company's profile
- Cannot edit other companies

### 5. Customer Management (`/company/customers`)

**Features:**
- ✅ **View all customers** - See all customers who have used vouchers from their company
- ✅ **Customer statistics** - See voucher counts per customer
- ✅ **Customer activity** - View last voucher date per customer

**Information Shown:**
- Customer ID
- Full Name
- Phone Number
- Email Address
- Total Vouchers (from this company)
- Redeemed Vouchers
- Last Activity Date

**Access Control:**
- Can only see customers who have used vouchers from their company's branches
- Cannot see other companies' customers

## Navigation

Company admins see a **"Company"** dropdown menu in the navigation bar with:
- Dashboard
- Branches
- Staff
- Customers
- Company Profile

## Routes

All company admin routes are prefixed with `/company/`:

- `/company/dashboard` - Company dashboard
- `/company/branches` - List branches
- `/company/branches/create` - Add branch form
- `/company/branches/edit?id=X` - Edit branch form
- `/company/branches/delete?id=X` - Delete branch
- `/company/staff` - List staff
- `/company/staff/create` - Add staff form
- `/company/staff/edit?id=X` - Edit staff form
- `/company/staff/toggle?id=X` - Enable/disable staff
- `/company/customers` - List customers
- `/company/profile` - Company profile (view/edit)

## Security Features

1. **Role Verification**: Every method checks `requireCompanyAdmin()` which verifies:
   - User is logged in
   - User role is `company_admin`
   - User has a `company_id` assigned

2. **Company Isolation**: All queries filter by `company_id`:
   - Branches: `WHERE company_id = :company_id`
   - Staff: `WHERE company_id = :company_id AND role = 'staff'`
   - Customers: Only those who used vouchers from company's branches
   - Vouchers: Only from company's branches

3. **Branch Ownership Verification**: When editing/deleting branches:
   - Verifies branch belongs to admin's company
   - Prevents access to other companies' branches

4. **Staff Ownership Verification**: When editing staff:
   - Verifies staff belongs to admin's company
   - Prevents access to other companies' staff

## Database Structure

### Staff-Branch Linking

Uses `branch_staff` table (many-to-many relationship):
- `user_id` - Staff member ID
- `branch_id` - Branch ID
- `position` - Staff position at that branch
- `is_active` - Whether assignment is active

This allows:
- Staff to be assigned to multiple branches (if needed)
- Staff to be reassigned to different branches
- Tracking staff position at each branch

## Testing Checklist

To verify company admin features work:

1. **Login as company admin**
   - Should redirect to `/company/dashboard` (not main dashboard)

2. **Branch Management**
   - Create a new branch
   - Edit the branch
   - Delete the branch
   - Verify you can only see your company's branches

3. **Staff Management**
   - Create a new staff member
   - Assign staff to a branch
   - Edit staff information
   - Enable/disable staff
   - Verify you can only see your company's staff

4. **Company Profile**
   - Edit company name, contact info, description
   - Verify changes are saved

5. **Customer View**
   - View customers list
   - Verify you only see customers who used your company's vouchers

6. **Access Control**
   - Try to access another company's data (should be blocked)
   - Verify all queries are filtered by company_id

## Notes

- Company admins **cannot** create other company admins (only platform admin can)
- Company admins **cannot** delete their own company (only platform admin can)
- Company admins **cannot** access platform admin features
- All company admin actions are scoped to their assigned company only

