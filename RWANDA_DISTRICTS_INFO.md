# Rwanda Districts - Complete List

## All 30 Districts Supported by the System

The Gas Cylinder Swap Platform supports **all 30 districts** of Rwanda, allowing customers to swap cylinders between any districts.

### Kigali City (3 districts)
1. **Nyarugenge**
2. **Gasabo**
3. **Kicukiro**

### Northern Province (5 districts)
4. **Musanze**
5. **Burera**
6. **Gicumbi**
7. **Rulindo**
8. **Gakenke**

### Southern Province (8 districts)
9. **Nyanza**
10. **Muhanga**
11. **Kamonyi**
12. **Ruhango**
13. **Huye**
14. **Nyamagabe**
15. **Nyaruguru**
16. **Gisagara**

### Eastern Province (7 districts)
17. **Rwamagana**
18. **Nyagatare**
19. **Gatsibo**
20. **Kayonza**
21. **Kirehe**
22. **Ngoma**
23. **Bugesera**

### Western Province (7 districts)
24. **Rubavu**
25. **Rutsiro**
26. **Nyabihu**
27. **Ngororero**
28. **Karongi**
29. **Rusizi**
30. **Nyamasheke**

---

## How It Works

### For Customers:
- **Deposit** cylinder at any branch in **any district**
- **Redeem** voucher at any branch in **any district** (same company)
- System supports swaps between **all 30 districts**

### For Staff:
- When creating voucher: Select branch from any district
- When redeeming voucher: Filter branches by district or select from all districts
- System validates that destination branch belongs to same company

### Example Swaps:
- ✅ Kigali → Musanze (Northern Province)
- ✅ Rubavu → Nyagatare (Western → Eastern)
- ✅ Huye → Kigali (Southern → Kigali City)
- ✅ Any district → Any other district (same company)

---

## Database Structure

The system uses a `districts` table to:
- Store all 30 districts with province information
- Link branches to districts
- Enable filtering and searching by district
- Support future features (district-based analytics, etc.)

---

## Adding New Branches

When adding a new branch:
1. Select the company
2. Enter branch name
3. **Select district** from dropdown (all 30 districts available)
4. Enter sector, cell, address
5. System automatically links branch to district

---

## For Your Capstone Presentation

**You can say:**

> "The system supports all 30 districts of Rwanda, enabling customers to swap gas cylinders between any districts. This solves the transportation problem across the entire country, not just specific regions. Customers can deposit their cylinder in one district and redeem it in any other district where their gas company has a branch."

This demonstrates:
- ✅ National coverage (all 30 districts)
- ✅ Complete solution for Rwanda's transportation restrictions
- ✅ Scalable system (can add branches in any district)

