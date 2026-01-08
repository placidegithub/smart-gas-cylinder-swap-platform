# GitHub Push Guide
## Step-by-Step Instructions to Push Your Project to GitHub

---

## ⚠️ IMPORTANT: Before You Start

I've created a `.gitignore` file that will **exclude sensitive files** like:
- `src/config.php` (contains your Twilio credentials and database passwords)
- Log files
- Test files
- Generated QR codes

I've also created `src/config.example.php` as a template that others can use.

---

## Step 1: Check if Git is Installed

Open PowerShell or Command Prompt and run:
```bash
git --version
```

If you see a version number, Git is installed. If not, download it from: https://git-scm.com/download/win

---

## Step 2: Navigate to Your Project Directory

```bash
cd "C:\xampp\htdocs\Smart gas cylinder and water bottle exchange system"
```

---

## Step 3: Initialize Git Repository (if not already done)

```bash
git init
```

---

## Step 4: Add All Files (except those in .gitignore)

```bash
git add .
```

This will add all files except those listed in `.gitignore`.

---

## Step 5: Make Your First Commit

```bash
git commit -m "Initial commit: Smart Gas Cylinder Swap Platform"
```

Or use a more descriptive message:
```bash
git commit -m "Initial commit: Blockchain-based gas cylinder swap platform for Rwanda

- Multi-company support (SP, Oryx, Tahacel, Kigaligas, Hash, Meru, Jibu)
- QR code voucher system
- Blockchain integration with smart contracts
- SMS/Email notifications
- Complete MVC architecture
- All 30 districts of Rwanda supported"
```

---

## Step 6: Add Your GitHub Repository as Remote

Replace `YOUR_USERNAME` and `YOUR_REPOSITORY_NAME` with your actual GitHub username and repository name:

```bash
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY_NAME.git
```

**Example:**
```bash
git remote add origin https://github.com/yourusername/smart-gas-cylinder-swap.git
```

---

## Step 7: Rename Branch to Main (if needed)

GitHub uses `main` as the default branch name. If your branch is named `master`, rename it:

```bash
git branch -M main
```

---

## Step 8: Push to GitHub

```bash
git push -u origin main
```

You'll be prompted for your GitHub username and password (or personal access token).

**Note:** If you're using two-factor authentication, you'll need to use a **Personal Access Token** instead of your password.

---

## Step 9: Verify Upload

Go to your GitHub repository page and verify that all files are uploaded (except those in `.gitignore`).

---

## 🔐 Setting Up Personal Access Token (if needed)

If GitHub asks for authentication:

1. Go to: https://github.com/settings/tokens
2. Click **"Generate new token"** → **"Generate new token (classic)"**
3. Give it a name (e.g., "Smart Gas Cylinder Project")
4. Select scopes: **repo** (full control of private repositories)
5. Click **"Generate token"**
6. **Copy the token immediately** (you won't see it again!)
7. Use this token as your password when pushing

---

## 📝 Quick Command Summary

```bash
# Navigate to project
cd "C:\xampp\htdocs\Smart gas cylinder and water bottle exchange system"

# Initialize (if needed)
git init

# Add files
git add .

# Commit
git commit -m "Initial commit: Smart Gas Cylinder Swap Platform"

# Add remote (replace with your repository URL)
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY_NAME.git

# Rename branch to main
git branch -M main

# Push to GitHub
git push -u origin main
```

---

## 🔄 Future Updates

After making changes to your project:

```bash
git add .
git commit -m "Description of your changes"
git push
```

---

## ✅ What Will Be Excluded (Protected by .gitignore)

- ✅ `src/config.php` - Your sensitive credentials
- ✅ Log files (`logs/*.log`)
- ✅ Test files (`test_*.php`, `debug_*.php`)
- ✅ Generated QR codes (`public/qr_codes/*.png`)
- ✅ Temporary SQL files

## ✅ What Will Be Included

- ✅ All source code
- ✅ Documentation files
- ✅ Database schema (`database_schema.sql`)
- ✅ Smart contract (`CylinderSwapContract.sol`)
- ✅ `src/config.example.php` (template for others)
- ✅ README.md and all documentation

---

## 🆘 Troubleshooting

### Error: "remote origin already exists"
```bash
git remote remove origin
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY_NAME.git
```

### Error: "failed to push some refs"
```bash
git pull origin main --allow-unrelated-histories
git push -u origin main
```

### Error: Authentication failed
- Make sure you're using a Personal Access Token (not password)
- Check that your token has `repo` scope

---

**Good luck with your push! 🚀**

