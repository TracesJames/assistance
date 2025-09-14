<?php
require_once __DIR__ . '/../config/database.php';

class ReportsController {
    
    public function index() {
        try {
            $reportsData = $this->getReportsData();
            
            // Ensure we have valid data structure
            if (!isset($reportsData['monthly_summary'])) {
                throw new Exception('Invalid reports data structure');
            }
            
            include __DIR__ . '/../views/reports.php';
        } catch (Exception $e) {
            error_log("ReportsController index error: " . $e->getMessage());
            
            // Provide fallback data
            $reportsData = [
                'monthly_summary' => [
                    'total_requests' => 0,
                    'total_approved' => 0,
                    'approved_requests' => 0,
                    'pending_requests' => 0,
                    'rejected_requests' => 0,
                    'average_amount' => 0,
                    'min_amount' => 0,
                    'max_amount' => 0,
                    'budget_utilization' => 0,
                    'total_budget' => 3750000
                ],
                'category_totals' => [],
                'funding_source_totals' => [],
                'daily_spending' => [],
                'monthly_trends' => [],
                'top_beneficiaries' => [],
                'current_month' => date('F Y'),
                'date_range' => [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t'),
                    'period' => 'current_month'
                ],
                'generated_at' => date('Y-m-d H:i:s'),
                'error' => 'Unable to load report data. Please try again later.'
            ];
            
            include __DIR__ . '/../views/reports.php';
        }
    }
    
    public function exportReport() {
        $format = $_GET['format'] ?? 'pdf';
        $reportType = $_GET['type'] ?? 'monthly';
        
        $data = $this->getReportsData();
        
        switch ($format) {
            case 'pdf':
                $this->exportToPDF($data, $reportType);
                break;
            case 'excel':
                $this->exportToExcel($data, $reportType);
                break;
            case 'csv':
                $this->exportToCSV($data, $reportType);
                break;
            default:
                $this->exportToPDF($data, $reportType);
        }
    }
    
    private function getReportsData() {
        try {
            $db = getDB();
            
            if (!$db) {
                throw new Exception('Database connection failed');
            }
            
            // Get date range parameters
            $period = $_GET['period'] ?? 'current_month';
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
        
        // Set date range based on period
        switch ($period) {
            case 'current_month':
                $start = date('Y-m-01');
                $end = date('Y-m-t');
                break;
            case 'last_month':
                $start = date('Y-m-01', strtotime('first day of last month'));
                $end = date('Y-m-t', strtotime('last day of last month'));
                break;
            case 'current_quarter':
                $quarter = ceil(date('n') / 3);
                $start = date('Y-' . (($quarter - 1) * 3 + 1) . '-01');
                $end = date('Y-m-t', strtotime($start . ' +2 months'));
                break;
            case 'current_year':
                $start = date('Y-01-01');
                $end = date('Y-12-31');
                break;
            case 'custom':
                $start = $startDate ?: date('Y-m-01');
                $end = $endDate ?: date('Y-m-t');
                break;
            default:
                $start = date('Y-m-01');
                $end = date('Y-m-t');
        }
        
        // Get total budget from funding sources
        $budgetQuery = "SELECT SUM(budget) as total_budget FROM funding_sources WHERE status = 'Active'";
        $budgetResult = fetchOne($budgetQuery);
        $totalBudget = $budgetResult ? $budgetResult['total_budget'] : 3750000;
        
        // Get comprehensive summary data
        $summaryQuery = "SELECT 
            COUNT(*) as total_requests,
            SUM(CASE WHEN status = 'approved' THEN approved_amount ELSE 0 END) as total_approved,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_requests,
            AVG(CASE WHEN status = 'approved' THEN approved_amount ELSE NULL END) as average_amount,
            MIN(CASE WHEN status = 'approved' THEN approved_amount ELSE NULL END) as min_amount,
            MAX(CASE WHEN status = 'approved' THEN approved_amount ELSE NULL END) as max_amount,
            (SUM(CASE WHEN status = 'approved' THEN approved_amount ELSE 0 END) / ?) * 100 as budget_utilization,
            ? as total_budget
            FROM assistance_requests 
            WHERE DATE(created_at) BETWEEN ? AND ?";
        
        $summary = fetchOne($summaryQuery, [$totalBudget, $totalBudget, $start, $end]);
        
        // If database query fails, provide fallback data
        if (!$summary) {
            $summary = [
                'total_requests' => 0,
                'total_approved' => 0,
                'approved_requests' => 0,
                'pending_requests' => 0,
                'rejected_requests' => 0,
                'average_amount' => 0,
                'min_amount' => 0,
                'max_amount' => 0,
                'budget_utilization' => 0,
                'total_budget' => $totalBudget
            ];
        }
        
        // Get category totals with enhanced data
        $categoryQuery = "SELECT 
            c.name as category_name,
            c.id as category_id,
            c.max_amount as category_max,
            COUNT(*) as request_count,
            SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN ar.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN ar.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
            SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount,
            AVG(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE NULL END) as average_amount,
            (SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) / c.max_amount) * 100 as category_utilization
            FROM assistance_requests ar
            JOIN assistance_categories c ON ar.category_id = c.id
            WHERE DATE(ar.created_at) BETWEEN ? AND ?
            GROUP BY c.id, c.name, c.max_amount
            ORDER BY total_amount DESC";
        
        $categoryTotals = fetchAll($categoryQuery, [$start, $end]);
        if (!$categoryTotals) {
            $categoryTotals = [];
        }
        
        // Get funding source totals with enhanced data
        $fundingQuery = "SELECT 
            fs.name as source_name,
            fs.id as source_id,
            fs.budget as total_budget,
            fs.allocated as used_amount,
            fs.remaining as remaining_budget,
            fs.utilization as utilization_rate,
            COUNT(*) as request_count,
            SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount
            FROM assistance_requests ar
            JOIN funding_sources fs ON ar.fund_source_id = fs.id
            WHERE DATE(ar.created_at) BETWEEN ? AND ?
            GROUP BY fs.id, fs.name, fs.budget, fs.allocated, fs.remaining, fs.utilization
            ORDER BY total_amount DESC";
        
        $fundingSourceTotals = fetchAll($fundingQuery, [$start, $end]);
        if (!$fundingSourceTotals) {
            $fundingSourceTotals = [];
        }
        
        // Get daily spending data with trends
        $dailyQuery = "SELECT 
            DATE(ar.created_at) as date,
            COUNT(*) as request_count,
            SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount,
            SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
            SUM(CASE WHEN ar.status = 'pending' THEN 1 ELSE 0 END) as pending_count
            FROM assistance_requests ar
            WHERE DATE(ar.created_at) BETWEEN ? AND ?
            GROUP BY DATE(ar.created_at)
            ORDER BY date";
        
        $dailySpending = fetchAll($dailyQuery, [$start, $end]);
        if (!$dailySpending) {
            $dailySpending = [];
        }
        
        // Get monthly trends (last 12 months)
        $trendsQuery = "SELECT 
            DATE_FORMAT(ar.created_at, '%Y-%m') as month,
            COUNT(*) as request_count,
            SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount,
            SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count
            FROM assistance_requests ar
            WHERE ar.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY DATE_FORMAT(ar.created_at, '%Y-%m')
            ORDER BY month";
        
        $monthlyTrends = fetchAll($trendsQuery);
        if (!$monthlyTrends) {
            $monthlyTrends = [];
        }
        
        // Get top beneficiaries
        $beneficiariesQuery = "SELECT 
            ar.beneficiary_name,
            COUNT(*) as request_count,
            SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount,
            MAX(ar.created_at) as last_request_date
            FROM assistance_requests ar
            WHERE DATE(ar.created_at) BETWEEN ? AND ?
            AND ar.beneficiary_name IS NOT NULL
            AND ar.beneficiary_name != ''
            GROUP BY ar.beneficiary_name
            ORDER BY total_amount DESC
            LIMIT 10";
        
        $topBeneficiaries = fetchAll($beneficiariesQuery, [$start, $end]);
        if (!$topBeneficiaries) {
            $topBeneficiaries = [];
        }
        
            return [
                'monthly_summary' => $summary,
                'category_totals' => $categoryTotals,
                'funding_source_totals' => $fundingSourceTotals,
                'daily_spending' => $dailySpending,
                'monthly_trends' => $monthlyTrends,
                'top_beneficiaries' => $topBeneficiaries,
                'current_month' => date('F Y', strtotime($start)),
                'date_range' => [
                    'start' => $start,
                    'end' => $end,
                    'period' => $period
                ],
                'generated_at' => date('Y-m-d H:i:s')
            ];
        } catch (Exception $e) {
            error_log("ReportsController Error: " . $e->getMessage());
            
            // Return fallback data structure
            return [
                'monthly_summary' => [
                    'total_requests' => 0,
                    'total_approved' => 0,
                    'approved_requests' => 0,
                    'pending_requests' => 0,
                    'rejected_requests' => 0,
                    'average_amount' => 0,
                    'min_amount' => 0,
                    'max_amount' => 0,
                    'budget_utilization' => 0,
                    'total_budget' => 3750000
                ],
                'category_totals' => [],
                'funding_source_totals' => [],
                'daily_spending' => [],
                'monthly_trends' => [],
                'top_beneficiaries' => [],
                'current_month' => date('F Y'),
                'date_range' => [
                    'start' => date('Y-m-01'),
                    'end' => date('Y-m-t'),
                    'period' => 'current_month'
                ],
                'generated_at' => date('Y-m-d H:i:s'),
                'error' => 'Unable to load report data. Please try again later.'
            ];
        }
    }
    
    private function exportToPDF($data, $reportType) {
        try {
            require_once __DIR__ . '/../vendor/autoload.php';
            
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->setPaper('A4', 'portrait');
            
            // Set UTF-8 encoding options
            $options = $dompdf->getOptions();
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isPhpEnabled', true);
            $dompdf->setOptions($options);
            
            $html = $this->generatePDFHTML($data, $reportType);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();
            
            $filename = 'Financial_Report_' . date('Y-m-d') . '.pdf';
            
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            // Output PDF
            echo $dompdf->output();
            exit;
        } catch (Exception $e) {
            error_log("PDF Export Error: " . $e->getMessage());
            header('Content-Type: text/html');
            echo '<h1>Export Error</h1><p>Unable to generate PDF. Please try again later.</p>';
            exit;
        }
    }
    
    private function generatePDFHTML($data, $reportType) {
        $summary = $data['monthly_summary'];
        $categoryTotals = $data['category_totals'];
        $fundingSourceTotals = $data['funding_source_totals'];
        $dailySpending = $data['daily_spending'];
        $dateRange = $data['date_range'];
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Financial Assistance Disbursement Tracker - Transaction Report</title>
            <style>
                @page {
                    margin: 0.5in;
                    size: A4;
                }
                
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 0; 
                    padding: 0;
                    line-height: 1.2;
                    color: #000;
                    background: #fff;
                    font-size: 11px;
                }
                
                .header { 
                    text-align: center; 
                    margin-bottom: 20px; 
                    border-bottom: 2px solid #1f4e79;
                    padding-bottom: 15px;
                }
                
                .header h1 { 
                    margin: 0 0 5px 0; 
                    font-size: 18px;
                    font-weight: bold;
                    color: #1f4e79;
                }
                
                .header h2 { 
                    margin: 0 0 5px 0; 
                    font-size: 16px;
                    font-weight: bold;
                    color: #1f4e79;
                }
                
                .header .period { 
                    margin: 0; 
                    font-size: 14px;
                    font-weight: bold;
                    color: #666;
                }
                
                .header .date-range {
                    margin: 5px 0;
                    font-size: 12px;
                    color: #666;
                }
                
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-bottom: 20px; 
                    font-size: 10px;
                }
                
                th { 
                    background: #1f4e79;
                    color: white;
                    padding: 8px 4px; 
                    text-align: left; 
                    font-weight: bold;
                    border: 1px solid #000;
                }
                
                td { 
                    padding: 6px 4px; 
                    border: 1px solid #000;
                    font-size: 10px;
                }
                
                .amount {
                    text-align: right;
                }
                
                .summary-section {
                    margin: 20px 0;
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 5px;
                }
                
                .summary-title {
                    font-weight: bold;
                    margin-bottom: 10px;
                    color: #1f4e79;
                    font-size: 12px;
                }
                
                .summary-item {
                    margin: 2px 0;
                    display: flex;
                    justify-content: space-between;
                }
                
                .signature-section {
                    margin-top: 30px;
                    display: flex;
                    justify-content: space-between;
                }
                
                .signature-line {
                    border-bottom: 1px solid #000;
                    width: 150px;
                    margin-top: 20px;
                }
                
                .footer {
                    margin-top: 30px;
                    text-align: center;
                    font-size: 10px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>City Government of Valencia</h1>
                <h2>Financial Assistance Disbursement Tracker – Transaction Report</h2>
                <div class="period">Report Period: ' . date('F Y', strtotime($dateRange['start'])) . '</div>
                <div class="date-range">From: ' . date('M j, Y', strtotime($dateRange['start'])) . ' To: ' . date('M j, Y', strtotime($dateRange['end'])) . '</div>
                <div class="date-range">Generated: ' . date('M j, Y g:i A') . '</div>
            </div>
            
            <div class="summary-section">
                <div class="summary-title">Executive Summary</div>
                <div class="summary-item">
                    <span>Total Requests:</span>
                    <span>' . number_format($summary['total_requests']) . '</span>
                </div>
                <div class="summary-item">
                    <span>Approved Requests:</span>
                    <span>' . number_format($summary['approved_requests']) . '</span>
                </div>
                <div class="summary-item">
                    <span>Pending Requests:</span>
                    <span>' . number_format($summary['pending_requests']) . '</span>
                </div>
                <div class="summary-item">
                    <span>Total Amount Approved:</span>
                    <span>PHP ' . number_format($summary['total_approved'], 2) . '</span>
                </div>
                <div class="summary-item">
                    <span>Average Amount:</span>
                    <span>PHP ' . number_format($summary['average_amount'], 2) . '</span>
                </div>
                <div class="summary-item">
                    <span>Budget Utilization:</span>
                    <span>' . number_format($summary['budget_utilization'], 2) . '%</span>
                </div>
            </div>
            
            <h3 style="color: #1f4e79; margin-top: 25px;">Category Breakdown</h3>
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Total Requests</th>
                        <th>Approved</th>
                        <th>Pending</th>
                        <th>Total Amount</th>
                        <th>Average Amount</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($categoryTotals as $category) {
            $html .= '<tr>
                <td>' . htmlspecialchars($category['category_name']) . '</td>
                <td>' . number_format($category['request_count']) . '</td>
                <td>' . number_format($category['approved_count']) . '</td>
                <td>' . number_format($category['pending_count']) . '</td>
                <td class="amount">PHP ' . number_format($category['total_amount'], 2) . '</td>
                <td class="amount">PHP ' . number_format($category['average_amount'], 2) . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
            
            <h3 style="color: #1f4e79; margin-top: 25px;">Funding Source Utilization</h3>
            <table>
                <thead>
                    <tr>
                        <th>Funding Source</th>
                        <th>Total Budget</th>
                        <th>Used Amount</th>
                        <th>Remaining</th>
                        <th>Utilization %</th>
                    </tr>
                </thead>
                <tbody>';
        
        foreach ($fundingSourceTotals as $source) {
            $html .= '<tr>
                <td>' . htmlspecialchars($source['source_name']) . '</td>
                <td class="amount">PHP ' . number_format($source['total_budget'], 2) . '</td>
                <td class="amount">PHP ' . number_format($source['used_amount'], 2) . '</td>
                <td class="amount">PHP ' . number_format($source['remaining_budget'], 2) . '</td>
                <td class="amount">' . number_format($source['utilization_rate'], 2) . '%</td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
            
            <div class="signature-section">
                <div>
                    <div>Prepared by:</div>
                    <div class="signature-line"></div>
                    <div style="margin-top: 5px; font-size: 10px;">System Administrator</div>
                </div>
                <div>
                    <div>Approved by:</div>
                    <div class="signature-line"></div>
                    <div style="margin-top: 5px; font-size: 10px;">City Mayor</div>
                </div>
            </div>
            
            <div class="footer">
                <p>This report was generated automatically by the Financial Assistance Disbursement Tracker System</p>
                <p>City Government of Valencia, Bukidnon</p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    private function exportToExcel($data, $reportType) {
        try {
            // Simple CSV export for Excel compatibility
            $filename = 'Financial_Report_' . date('Y-m-d') . '.csv';
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            $output = fopen('php://output', 'w');
            
            // Summary data
            fputcsv($output, ['Financial Assistance Report Summary']);
            fputcsv($output, ['Generated', date('Y-m-d H:i:s')]);
            fputcsv($output, []);
            
            $summary = $data['monthly_summary'];
            fputcsv($output, ['Metric', 'Value']);
            fputcsv($output, ['Total Requests', $summary['total_requests']]);
            fputcsv($output, ['Approved Requests', $summary['approved_requests']]);
            fputcsv($output, ['Pending Requests', $summary['pending_requests']]);
            fputcsv($output, ['Total Amount Approved', $summary['total_approved']]);
            fputcsv($output, ['Average Amount', $summary['average_amount']]);
            fputcsv($output, ['Budget Utilization %', $summary['budget_utilization']]);
            fputcsv($output, []);
            
            // Category data
            fputcsv($output, ['Category Breakdown']);
            fputcsv($output, ['Category', 'Total Requests', 'Approved', 'Pending', 'Total Amount', 'Average Amount']);
            
            foreach ($data['category_totals'] as $category) {
                fputcsv($output, [
                    $category['category_name'],
                    $category['request_count'],
                    $category['approved_count'],
                    $category['pending_count'],
                    $category['total_amount'],
                    $category['average_amount']
                ]);
            }
            
            fclose($output);
            exit;
        } catch (Exception $e) {
            error_log("Excel Export Error: " . $e->getMessage());
            header('Content-Type: text/html');
            echo '<h1>Export Error</h1><p>Unable to generate Excel file. Please try again later.</p>';
            exit;
        }
    }
    
    private function exportToCSV($data, $reportType) {
        $this->exportToExcel($data, $reportType); // Same as Excel for now
    }
}
?>
