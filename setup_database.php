<?php
require_once 'config/database.php';

echo "<h2>Database Setup and Fix</h2>";

try {
    $db = getDB();
    if ($db) {
        echo "<p>✅ Database connection successful</p>";
        
        // Run the fix_views.sql content
        echo "<h3>Fixing database views...</h3>";
        
        // Drop existing views if they exist
        $db->exec("DROP VIEW IF EXISTS v_fund_status");
        $db->exec("DROP VIEW IF EXISTS v_today_summary");
        $db->exec("DROP VIEW IF EXISTS v_category_totals_today");
        echo "<p>✅ Dropped existing views</p>";
        
        // Create corrected view for current fund status
        $sql = "CREATE VIEW v_fund_status AS
                SELECT 
                    fs.id,
                    fs.name,
                    fs.budget,
                    fs.allocated as used_amount,
                    (fs.budget - fs.allocated) as remaining_budget,
                    CASE 
                        WHEN fs.budget > 0 THEN ROUND((fs.allocated / fs.budget) * 100, 2)
                        ELSE 0 
                    END as utilization_rate
                FROM funding_sources fs
                WHERE fs.status = 'Active'";
        $db->exec($sql);
        echo "<p>✅ Created v_fund_status view</p>";
        
        // Create corrected view for today's summary
        $sql = "CREATE VIEW v_today_summary AS
                SELECT 
                    CURDATE() as summary_date,
                    COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                    COALESCE(COUNT(ar.id), 0) as total_requests,
                    COALESCE(SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END), 0) as approved_requests,
                    COALESCE(SUM(CASE WHEN ar.status = 'disbursed' THEN 1 ELSE 0 END), 0) as disbursed_requests
                FROM assistance_requests ar
                WHERE ar.request_date = CURDATE()";
        $db->exec($sql);
        echo "<p>✅ Created v_today_summary view</p>";
        
        // Create corrected view for category totals today
        $sql = "CREATE VIEW v_category_totals_today AS
                SELECT 
                    ac.name as category_name,
                    ac.max_amount,
                    COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                    COALESCE(COUNT(ar.id), 0) as request_count,
                    ac.color_class,
                    ac.icon
                FROM assistance_categories ac
                LEFT JOIN assistance_requests ar ON ac.id = ar.category_id 
                    AND ar.request_date = CURDATE() 
                    AND ar.status IN ('approved', 'disbursed')
                WHERE ac.is_active = TRUE
                GROUP BY ac.id, ac.name, ac.max_amount, ac.color_class, ac.icon";
        $db->exec($sql);
        echo "<p>✅ Created v_category_totals_today view</p>";
        
        // Insert sample data if tables are empty
        echo "<h3>Inserting sample data...</h3>";
        
        $sql = "INSERT IGNORE INTO assistance_categories (name, description, max_amount, icon, color_class) VALUES
                ('Medicine', 'Medical assistance and medicine costs', 5000.00, 'fa-pills', 'bg-blue-100 text-blue-700'),
                ('Hospitalization', 'Hospital bills and medical procedures', 15000.00, 'fa-hospital', 'bg-red-100 text-red-700'),
                ('Educational', 'School fees and educational expenses', 8000.00, 'fa-graduation-cap', 'bg-green-100 text-green-700'),
                ('Burial', 'Funeral and burial expenses', 10000.00, 'fa-cross', 'bg-gray-100 text-gray-700'),
                ('Subsistence', 'Food and basic living expenses', 3000.00, 'fa-utensils', 'bg-yellow-100 text-yellow-700')";
        $db->exec($sql);
        echo "<p>✅ Inserted assistance categories</p>";
        
        // Insert sample funding source if none exists
        $sql = "INSERT IGNORE INTO funding_sources (name, budget, allocated, remaining, status, description) VALUES
                ('General Fund', 10000000.00, 0.00, 10000000.00, 'Active', 'Main funding source for assistance programs')";
        $db->exec($sql);
        echo "<p>✅ Inserted funding source</p>";
        
        // Insert daily ceiling setting if none exists
        $sql = "INSERT IGNORE INTO daily_ceiling_settings (ceiling_amount, reset_frequency, is_active) VALUES
                (50000.00, 'daily', TRUE)";
        $db->exec($sql);
        echo "<p>✅ Inserted daily ceiling setting</p>";
        
        echo "<h3>Testing views...</h3>";
        
        // Test the views
        $result = fetchAll("SELECT * FROM v_fund_status");
        echo "<p>✅ v_fund_status view: " . count($result) . " records</p>";
        
        $result = fetchAll("SELECT * FROM v_category_totals_today");
        echo "<p>✅ v_category_totals_today view: " . count($result) . " records</p>";
        
        $result = fetchOne("SELECT * FROM v_today_summary");
        echo "<p>✅ v_today_summary view: " . ($result ? 'working' : 'no data') . "</p>";
        
        echo "<h3>🎉 Database setup completed successfully!</h3>";
        echo "<p><a href='index.php'>Click here to go to the dashboard</a></p>";
        
    } else {
        echo "<p>❌ Database connection failed</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
