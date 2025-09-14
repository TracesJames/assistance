# 🚀 How to Run the Application

## Quick Start Guide

### Step 1: Start XAMPP
1. Open **XAMPP Control Panel**
2. Start **Apache** service
3. Start **MySQL** service
4. Ensure both show green status

### Step 2: Set Up Database
1. Open browser: `http://localhost/phpmyadmin`
2. Create database: `assistance_tracker`
3. Import: `database_setup.sql`
4. Verify tables are created

### Step 3: Run Application
1. Open browser: `http://localhost/assistance/index.php`
2. You should see the dashboard with real data!

## 📁 File Structure
```
assistance/
├── index.php              # Main application (START HERE)
├── config/
│   └── database.php       # Database connection
├── api/
│   └── assistance_api.php # API endpoints
├── database_setup.sql     # Database structure
├── DATABASE_SETUP.md      # Detailed DB setup
└── RUN_APPLICATION.md     # Setup instructions
```

## 🎯 What You'll See

### Dashboard Features:
- ✅ **Real-time data** from MySQL database
- ✅ **Funding sources** (GAD Fund, CMO Fund)
- ✅ **Assistance categories** with limits
- ✅ **Today's requests** and approvals
- ✅ **Daily summary** with utilization rates
- ✅ **Recent activity** feed

### Sample Data Included:
- GAD Fund: ₱500,000 budget
- CMO Fund: ₱300,000 budget
- 5 assistance categories (Medicine, Hospitalization, etc.)
- Sample requests and disbursements
- Daily ceiling: ₱50,000

## 🔧 Troubleshooting

### If you see "Connection error":
1. Check if MySQL is running in XAMPP
2. Verify database `assistance_tracker` exists
3. Check `config/database.php` settings

### If you see empty data:
1. Import `database_setup.sql` again
2. Check if sample data was inserted
3. Verify database connection

### If page doesn't load:
1. Check if Apache is running
2. Verify file path: `http://localhost/assistance/dashboard.php`
3. Check PHP error logs

## 📊 Database Status Check

Visit these URLs to verify setup:

- **Dashboard**: `http://localhost/assistance/index.php`
- **API Test**: `http://localhost/assistance/api/assistance_api.php?action=dashboard_data`
- **phpMyAdmin**: `http://localhost/phpmyadmin`

## 🎉 Success Indicators

You'll know it's working when you see:
- ✅ Dashboard loads with real data
- ✅ Funding sources show budgets and utilization
- ✅ Categories display with amounts
- ✅ Recent activity shows sample requests
- ✅ No error messages

## 🔄 Next Steps

After successful setup:
1. **Create new requests** via the dashboard
2. **View reports** and analytics
3. **Customize settings** and budgets
4. **Export data** for backup

---

**Need Help?** Check the `DATABASE_SETUP.md` file for detailed database setup instructions.
