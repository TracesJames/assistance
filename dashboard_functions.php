<?php
require_once 'config/database.php';

// Get dashboard data
function getDashboardData() {
    $data = [];
    
    try {
        // Test database connection first
        $pdo = getDB();
        
        // Get funding sources with real-time transaction data
        try {
            $sql = "SELECT * FROM v_fund_status";
            $fundingSources = fetchAll($sql);
        } catch (Exception $e) {
            // Enhanced fallback query with real-time transaction calculations
            try {
                $sql = "SELECT 
                            fs.id, 
                            fs.name, 
                            fs.budget,
                            COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0) as used_amount,
                            (fs.budget - COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0)) as remaining_budget,
                            CASE 
                                WHEN fs.budget > 0 THEN ROUND((COALESCE(SUM(CASE WHEN ar.status IN ('Approved', 'Processed', 'Disbursed') THEN ar.amount ELSE 0 END), 0) / fs.budget) * 100, 2)
                                ELSE 0 
                            END as utilization_rate,
                            COUNT(ar.request_id) as total_requests,
                            SUM(CASE WHEN ar.status = 'Approved' THEN 1 ELSE 0 END) as approved_requests,
                            SUM(CASE WHEN ar.status = 'Pending' THEN 1 ELSE 0 END) as pending_requests
                        FROM funding_sources fs
                        LEFT JOIN assistance_requests ar ON ar.budget_id = fs.id
                        WHERE fs.status = 'Active'
                        GROUP BY fs.id, fs.name, fs.budget
                        ORDER BY fs.name";
                $fundingSources = fetchAll($sql);
            } catch (Exception $e2) {
                // If tables don't exist, return empty data with proper structure
                error_log("Dashboard data error: " . $e2->getMessage());
                $fundingSources = [];
            }
        }
        
        // Transform funding sources data to match dashboard view expectations
        $data['funding_sources'] = [];
        if ($fundingSources) {
            foreach ($fundingSources as $source) {
                // Ensure numeric values with proper defaults
                $budget = floatval($source['budget'] ?? 0);
                $used = floatval($source['used_amount'] ?? $source['allocated'] ?? 0);
                $remaining = floatval($source['remaining_budget'] ?? ($budget - $used));
                $utilization = floatval($source['utilization_rate'] ?? 0);
                
                $data['funding_sources'][] = [
                    'id' => intval($source['id'] ?? 0),
                    'name' => $source['name'] ?? 'Unknown',
                    'budget' => $budget,
                    'used' => $used,
                    'remaining' => $remaining,
                    'utilization' => $utilization,
                    'status' => 'Active',
                    'total_requests' => intval($source['total_requests'] ?? 0),
                    'approved_requests' => intval($source['approved_requests'] ?? 0),
                    'pending_requests' => intval($source['pending_requests'] ?? 0),
                    'last_updated' => date('Y-m-d H:i:s')
                ];
            }
        }
        
        // Get categories with today's totals - try view first, fallback to direct query
        try {
            $sql = "SELECT * FROM v_category_totals_today";
            $categories = fetchAll($sql);
        } catch (Exception $e) {
            // Fallback to direct query if view doesn't exist
            $sql = "SELECT 
                        ac.id as assistance_type_id, ac.name as category_name, ac.max_amount,
                        COALESCE(SUM(ar.amount), 0) as total_approved,
                        COALESCE(COUNT(ar.request_id), 0) as request_count,
                        ac.color_class, ac.icon
                    FROM assistance_categories ac
                    LEFT JOIN assistance_requests ar ON ac.id = ar.assistance_type_id 
                        AND DATE(ar.created_at) = CURDATE() 
                        AND ar.status IN ('approved', 'disbursed')
                    WHERE ac.is_active = TRUE
                    GROUP BY ac.id, ac.name, ac.max_amount, ac.color_class, ac.icon";
            $categories = fetchAll($sql);
        }
        
        // Transform categories data to match dashboard view expectations
        $data['assistance_categories'] = [];
        if ($categories) {
            foreach ($categories as $category) {
                $categoryName = strtolower($category['category_name']);
                $data['assistance_categories'][$categoryName] = [
                    'id' => $category['assistance_type_id'],
                    'name' => $category['category_name'],
                    'amount' => $category['total_approved'],
                    'icon' => $category['icon'] ?? 'fas fa-circle',
                    'color' => $category['color_class'] ?? 'text-gray-600',
                    'max_amount' => $category['max_amount'],
                    'request_count' => $category['request_count']
                ];
            }
        }
        
        // Ensure all expected categories exist with default values
        $defaultCategories = [
            'medicine' => ['name' => 'Medicine', 'icon' => 'fas fa-pills', 'color' => 'text-blue-600'],
            'hospitalization' => ['name' => 'Hospitalization', 'icon' => 'fas fa-hospital', 'color' => 'text-green-600'],
            'educational' => ['name' => 'Educational', 'icon' => 'fas fa-graduation-cap', 'color' => 'text-yellow-600'],
            'burial' => ['name' => 'Burial', 'icon' => 'fas fa-cross', 'color' => 'text-gray-600'],
            'subsistence' => ['name' => 'Subsistence', 'icon' => 'fas fa-home', 'color' => 'text-orange-600']
        ];
        
        foreach ($defaultCategories as $key => $default) {
            if (!isset($data['assistance_categories'][$key])) {
                $data['assistance_categories'][$key] = [
                    'id' => 0,
                    'name' => $default['name'],
                    'amount' => 0.00,
                    'icon' => $default['icon'],
                    'color' => $default['color'],
                    'max_amount' => 0.00,
                    'request_count' => 0
                ];
            }
        }
        
        // Get daily summary - try view first, fallback to direct query
        try {
            $sql = "SELECT * FROM v_today_summary";
            $summary = fetchOne($sql);
        } catch (Exception $e) {
            // Fallback to direct query if view doesn't exist
            $sql = "SELECT 
                        CURDATE() as summary_date,
                        COALESCE(SUM(ar.amount), 0) as total_approved,
                        COALESCE(COUNT(ar.request_id), 0) as total_requests,
                        COALESCE(SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END), 0) as approved_requests,
                        COALESCE(SUM(CASE WHEN ar.status = 'disbursed' THEN 1 ELSE 0 END), 0) as disbursed_requests
                    FROM assistance_requests ar
                    WHERE DATE(ar.created_at) = CURDATE()";
            $summary = fetchOne($sql);
        }
        
        if (!$summary) {
            $summary = [
                'total_approved' => 0.00,
                'total_requests' => 0,
                'approved_requests' => 0,
                'disbursed_requests' => 0
            ];
        }
        
        // Get ceiling info
        $ceilingSql = "SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
        $ceiling = fetchOne($ceilingSql);
        $summary['ceiling_amount'] = $ceiling ? $ceiling['ceiling_amount'] : 0.00;
        $summary['ceiling_utilization'] = $summary['ceiling_amount'] > 0 ? 
            round(($summary['total_approved'] / $summary['ceiling_amount']) * 100, 2) : 0.00;
        
        // Calculate available funds from funding sources with proper numeric handling
        $totalBudget = 0;
        $totalUsed = 0;
        
        foreach ($data['funding_sources'] as $source) {
            $totalBudget += floatval($source['budget'] ?? 0);
            $totalUsed += floatval($source['used'] ?? 0);
        }
        
        // Calculate grand total from assistance categories (today's approved amounts)
        $grandTotal = 0;
        foreach ($data['assistance_categories'] as $category) {
            $grandTotal += floatval($category['amount'] ?? 0);
        }
        
        // Available funds = Total Budget - Grand Total (today's approved amounts)
        $summary['available_funds'] = $totalBudget - $grandTotal;
        $summary['utilization_rate'] = $totalBudget > 0 ? round(($grandTotal / $totalBudget) * 100, 2) : 0.00;
        
        // Ensure all summary values are properly formatted
        $summary['total_approved'] = floatval($summary['total_approved'] ?? 0);
        $summary['total_requests'] = intval($summary['total_requests'] ?? 0);
        $summary['approved_requests'] = intval($summary['approved_requests'] ?? 0);
        $summary['disbursed_requests'] = intval($summary['disbursed_requests'] ?? 0);
        $summary['ceiling_amount'] = floatval($summary['ceiling_amount'] ?? 0);
        $summary['ceiling_utilization'] = floatval($summary['ceiling_utilization'] ?? 0);
        
        $data['daily_summary'] = $summary;
        
        // Add daily ceiling data structure
        $data['daily_ceiling'] = [
            'current_ceiling' => $summary['ceiling_amount'],
            'recommended_ceiling' => $summary['ceiling_amount'] * 0.02, // 2% of current ceiling
            'utilization_percentage' => $summary['ceiling_utilization']
        ];
        
        // Get recent requests
        $sql = "SELECT ar.*, ac.name as category_name, fs.name as fund_source_name
                FROM assistance_requests ar
                JOIN assistance_categories ac ON ar.assistance_type_id = ac.id
                JOIN funding_sources fs ON ar.budget_id = fs.id
                ORDER BY ar.created_at DESC
                LIMIT 10";
        $data['recent_requests'] = fetchAll($sql);
        
        // Get stats
        $sql = "SELECT 
                    COUNT(*) as total_requests,
                    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                    COUNT(CASE WHEN status = 'disbursed' THEN 1 END) as disbursed_requests,
                    COALESCE(AVG(amount), 0) as avg_amount
                FROM assistance_requests
                WHERE DATE(created_at) = CURDATE()";
        $data['stats'] = fetchOne($sql);
        
    } catch (Exception $e) {
        // If there's an error, provide default data
        error_log("Dashboard data error: " . $e->getMessage());
        $data['funding_sources'] = [];
        $data['assistance_categories'] = [
            'medicine' => ['id' => 1, 'name' => 'Medicine', 'amount' => 0.00, 'icon' => 'fas fa-pills', 'color' => 'text-blue-600', 'max_amount' => 0.00, 'request_count' => 0],
            'hospitalization' => ['id' => 2, 'name' => 'Hospitalization', 'amount' => 0.00, 'icon' => 'fas fa-hospital', 'color' => 'text-green-600', 'max_amount' => 0.00, 'request_count' => 0],
            'educational' => ['id' => 3, 'name' => 'Educational', 'amount' => 0.00, 'icon' => 'fas fa-graduation-cap', 'color' => 'text-yellow-600', 'max_amount' => 0.00, 'request_count' => 0],
            'burial' => ['id' => 4, 'name' => 'Burial', 'amount' => 0.00, 'icon' => 'fas fa-cross', 'color' => 'text-gray-600', 'max_amount' => 0.00, 'request_count' => 0],
            'subsistence' => ['id' => 5, 'name' => 'Subsistence', 'amount' => 0.00, 'icon' => 'fas fa-home', 'color' => 'text-orange-600', 'max_amount' => 0.00, 'request_count' => 0]
        ];
        $data['daily_summary'] = [
            'total_approved' => 0.00,
            'total_requests' => 0,
            'approved_requests' => 0,
            'disbursed_requests' => 0,
            'ceiling_amount' => 0.00,
            'ceiling_utilization' => 0.00,
            'available_funds' => 0.00,
            'utilization_rate' => 0.00
        ];
        $data['daily_ceiling'] = [
            'current_ceiling' => 0.00,
            'recommended_ceiling' => 0.00,
            'utilization_percentage' => 0.00
        ];
        $data['recent_requests'] = [];
        $data['stats'] = [
            'total_requests' => 0,
            'approved_requests' => 0,
            'disbursed_requests' => 0,
            'avg_amount' => 0.00
        ];
    }
    
    return $data;
}
