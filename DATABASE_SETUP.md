# Database Setup Guide
## Financial Assistance Disbursement Tracker
### The City Government of Valencia, Bukidnon

This guide will help you set up the MySQL database for the Financial Assistance Disbursement Tracker application.

## Prerequisites

- XAMPP installed and running
- MySQL service started
- phpMyAdmin access (optional but recommended)

## Step 1: Start XAMPP Services

1. Open XAMPP Control Panel
2. Start **Apache** service
3. Start **MySQL** service
4. Ensure both services show green status

## Step 2: Access phpMyAdmin

1. Open your web browser
2. Navigate to: `http://localhost/phpmyadmin`
3. Login with:
   - Username: `root`
   - Password: `` (empty by default)

## Step 3: Create Database

### Option A: Using phpMyAdmin (Recommended)

1. In phpMyAdmin, click **"New"** on the left sidebar
2. Enter database name: `assistance_tracker`
3. Select collation: `utf8mb4_unicode_ci`
4. Click **"Create"**

### Option B: Using SQL Command

1. In phpMyAdmin, click **"SQL"** tab
2. Enter the following command:
```sql
CREATE DATABASE assistance_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
3. Click **"Go"**

## Step 4: Import Database Structure

### Option A: Using phpMyAdmin Import

1. Select the `assistance_tracker` database from the left sidebar
2. Click **"Import"** tab
3. Click **"Choose File"** and select `database_setup.sql`
4. Click **"Go"** to execute the import

### Option B: Using SQL Tab

1. Select the `assistance_tracker` database
2. Click **"SQL"** tab
3. Copy and paste the entire content of `database_setup.sql`
4. Click **"Go"** to execute

## Step 5: Verify Database Setup

After successful import, you should see:

### Tables Created:
- `assistance_categories` - Assistance categories (Medicine, Hospitalization, etc.)
- `assistance_requests` - Individual assistance requests
- `audit_log` - System audit trail
- `category_daily_totals` - Daily totals by category
- `daily_ceiling_settings` - Daily spending limits
- `daily_summaries` - Daily summary statistics
- `disbursements` - Disbursement records
- `fund_daily_totals` - Daily totals by funding source
- `funding_sources` - GAD Fund, CMO Fund, etc.
- `system_settings` - Application configuration

### Views Created:
- `v_category_totals_today` - Today's category totals
- `v_fund_status` - Current funding source status
- `v_today_summary` - Today's summary

### Stored Procedures:
- `ApproveAssistanceRequest` - Approve assistance requests
- `ResetDailyTotals` - Reset daily totals

### Sample Data:
- Default funding sources (GAD Fund: ₱500,000, CMO Fund: ₱300,000)
- Default assistance categories with limits
- Sample assistance requests and disbursements

## Step 6: Test Database Connection

1. Open your application in the browser
2. Navigate to: `http://localhost/assistance/`
3. Check if data loads from the database instead of localStorage
4. Verify that the dashboard shows real-time data

## Database Configuration

The application uses the following default database settings:

```php
// config/database.php
private $host = 'localhost';
private $db_name = 'assistance_tracker';
private $username = 'root';
private $password = '';
```

### To Change Database Settings:

1. Edit `config/database.php`
2. Update the connection parameters:
   ```php
   private $host = 'your_host';
   private $db_name = 'your_database_name';
   private $username = 'your_username';
   private $password = 'your_password';
   ```

## Database Schema Overview

### Core Tables

#### `funding_sources`
- Stores GAD Fund, CMO Fund, and other funding sources
- Tracks budget, used amount, and remaining balance
- Supports active/inactive status

#### `assistance_categories`
- Defines assistance types (Medicine, Hospitalization, etc.)
- Sets maximum amounts per category
- Includes UI styling information (colors, icons)

#### `assistance_requests`
- Stores individual assistance requests
- Links beneficiaries to categories and funding sources
- Tracks request status (pending, approved, rejected, disbursed)

#### `disbursements`
- Records actual disbursement transactions
- Links to assistance requests
- Includes receipt numbers and disbursement details

### Reporting Tables

#### `daily_summaries`
- Daily totals for approved amounts, requests, etc.
- Ceiling utilization tracking
- Auto-generated daily

#### `category_daily_totals`
- Daily breakdown by assistance category
- Request counts and amounts per category

#### `fund_daily_totals`
- Daily funding source utilization
- Remaining budget calculations

## Troubleshooting

### Common Issues

#### 1. Connection Error
```
Connection error: SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost'
```
**Solution:** Check if MySQL service is running and verify credentials

#### 2. Database Not Found
```
SQLSTATE[HY000] [1049] Unknown database 'assistance_tracker'
```
**Solution:** Ensure database was created successfully

#### 3. Import Errors
```
#1064 - You have an error in your SQL syntax
```
**Solution:** Check if the SQL file was copied completely and correctly

#### 4. Permission Issues
```
#1044 - Access denied for user 'root'@'localhost' to database 'assistance_tracker'
```
**Solution:** Ensure user has proper permissions on the database

### Reset Database

If you need to start fresh:

1. Drop the existing database:
   ```sql
   DROP DATABASE assistance_tracker;
   ```
2. Recreate and reimport following the steps above

## Performance Optimization

The database includes several optimizations:

### Indexes
- Primary keys on all tables
- Indexes on frequently queried fields (dates, status, categories)
- Composite indexes for common query patterns

### Views
- Pre-calculated summaries for dashboard display
- Optimized queries for common operations

### Stored Procedures
- Complex business logic (approval process)
- Transaction management for data integrity

## Backup and Maintenance

### Regular Backups
```sql
-- Export database
mysqldump -u root -p assistance_tracker > backup_$(date +%Y%m%d).sql

-- Import backup
mysql -u root -p assistance_tracker < backup_file.sql
```

### Daily Maintenance
The system automatically:
- Creates daily summary records
- Resets daily totals
- Maintains audit logs

## Security Considerations

1. **Change Default Password**: Update the root password in production
2. **User Permissions**: Create dedicated database user with minimal required permissions
3. **Connection Security**: Use SSL connections in production environments
4. **Input Validation**: All user inputs are validated and sanitized

## Support

If you encounter issues:

1. Check XAMPP error logs
2. Verify MySQL service status
3. Test database connection manually
4. Review the application error logs

## Next Steps

After successful database setup:

1. Test the application functionality
2. Review and customize the default data
3. Set up regular backup procedures
4. Configure production database settings if needed

---

**Note**: This database setup is designed for development and testing. For production use, ensure proper security measures, regular backups, and performance monitoring are in place.
