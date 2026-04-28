# LoanIQ — AI Loan Scoring System v2.0

## Installation Steps

### 1. Install XAMPP
Download from https://www.apachefriends.org and install.

### 2. Start Services
- Open XAMPP Control Panel
- Start **Apache** ✅
- Start **MySQL** ✅

### 3. Copy Project Files
Place the entire `loaniq` folder in:
```
C:\xampp\htdocs\loaniq\
```

### 4. Import Database
1. Open browser: `http://localhost/phpmyadmin`
2. Click "Import" tab at the top
3. Choose file: `loaniq_db.sql` (in project root)
4. Click "Go" — database `loaniq_db` will be created with all tables

### 5. Open Application
Browser: `http://localhost/loaniq/`

### 6. Login
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@loaniq.com | admin123 |
| Officer | officer@loaniq.com | officer123 |

### 7. Load Training Dataset (Optional, Admin Only)
1. Login as Admin
2. Go to "Training Dataset" in sidebar
3. Click "Import / Refresh" button
4. 1,000 records will be loaded from `data/loaniq_dataset.csv`

---

## Folder Structure
```
loaniq/
├── index.php              Login page
├── dashboard.php          Main dashboard (live counts)
├── applications.php       List with Approve/Reject/Edit/Delete
├── customers.php          Customer management
├── new-application.php    3-step form + AI scoring
├── score-result.php       Score gauge + decision panel
├── employees.php          ADMIN ONLY: HR module
├── settings.php           ADMIN ONLY: Predictor config
├── dataset.php            ADMIN ONLY: View/import training data
├── logout.php
├── loaniq_db.sql          Database schema + demo data
├── data/
│   └── loaniq_dataset.csv 1,000 training records
├── includes/
│   ├── auth.php           Login/role checks + scoring engine
│   ├── db.php             MySQL connection
│   ├── sidebar.php        Role-based navigation
│   └── topbar.php
└── assets/
    ├── css/style.css
    └── js/main.js
```

---

## Role-Based Access

### Officer Can Do:
- View Dashboard with live counts
- View/Search Applications
- Approve / Reject / Review / Edit / Delete applications
- View Customers (cannot delete)
- Submit New Applications

### Officer CANNOT See:
- Employees module (Admin only)
- Predictor Settings (Admin only)
- Training Dataset (Admin only)
- Admin Panel (Admin only)

### Admin Can Do EVERYTHING:
- All Officer features
- Manage Employees (Add/Edit/Delete)
- Customize Predictor Settings (weights, thresholds, bonuses)
- View/Import Training Dataset
- Delete customers

---

## AI Scoring Formula

Total = (Income points × Income weight) + (Credit × Credit weight) +
        (Employment × Employment weight) + (Age/Exp × Age weight) +
        (Loan Ratio × Ratio weight) + Bonuses - Penalties

### Default Weights:
- Income: 25 / Credit: 25 / Employment: 20 / Age & Exp: 15 / Ratio: 15

### Default Decision:
- ≥ 75 → Approve
- ≥ 50 → Review
- < 50 → Reject

All these can be customized from Settings page (Admin only).

---

## Demo Workflow

1. Login as Officer
2. Click "New Application" → Fill 3-step form → Submit
3. AI calculates score (0–100) using current scoring config
4. Score Result page shows gauge + factor breakdown
5. Officer clicks Approve / Reject / Review
6. Application MOVES to corresponding section automatically
7. Dashboard counts update LIVE

8. Login as Admin
9. Go to Settings → Adjust weights/thresholds → Save
10. Future applications use NEW scoring config
11. Manage employees via Employees page

---

## Troubleshooting

**"DB Error: Access denied"** → Start MySQL in XAMPP

**"Database loaniq_db doesn't exist"** → Re-import `loaniq_db.sql`

**"Page not found"** → Check files are in `C:\xampp\htdocs\loaniq\`

**"Apache port 80 busy"** → Close Skype or change Apache port to 8080
