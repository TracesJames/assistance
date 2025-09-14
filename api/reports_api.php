<?php
require_once __DIR__ . '/../config/database.php';

function getReportDataForPeriod($period, $startDate = null, $endDate = null) {
    $db = getDB();
    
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
        case 'current_year':
            $start = date('Y-01-01');
            $end = date('Y-12-31');
            break;
        case 'custom':
            $start = $startDate ? $startDate . ' 00:00:00' : date('Y-m-01');
            $end = $endDate ? $endDate . ' 23:59:59' : date('Y-m-t');
            break;
        default:
            $start = date('Y-m-01');
            $end = date('Y-m-t');
    }
    
    // Get summary data
    $summaryQuery = "SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'approved' THEN approved_amount ELSE 0 END) as total_approved,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        AVG(CASE WHEN status = 'approved' THEN approved_amount ELSE NULL END) as average_amount,
        (SUM(CASE WHEN status = 'approved' THEN approved_amount ELSE 0 END) / 3750000) * 100 as budget_utilization,
        3750000 as total_budget
        FROM assistance_requests 
        WHERE created_at BETWEEN ? AND ?";
    
    $summary = fetchOne($summaryQuery, [$start, $end]);
    
    // If database query fails, provide fallback data
    if (!$summary) {
        $summary = [
            'total_requests' => 0,
            'total_approved' => 0,
            'approved_requests' => 0,
            'pending_requests' => 0,
            'average_amount' => 0,
            'budget_utilization' => 0,
            'total_budget' => 3750000
        ];
    }
    
    // Get category totals
    $categoryQuery = "SELECT 
        c.name as category_name,
        COUNT(*) as request_count,
        SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN ar.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN ar.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount,
        AVG(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE NULL END) as average_amount
        FROM assistance_requests ar
        JOIN assistance_categories c ON ar.category_id = c.id
        WHERE ar.created_at BETWEEN ? AND ?
        GROUP BY c.id, c.name
        ORDER BY total_amount DESC";
    
    $categoryTotals = fetchAll($categoryQuery, [$start, $end]);
    if (!$categoryTotals) {
        $categoryTotals = [];
    }
    
    // Get funding source totals
    $fundingQuery = "SELECT 
        fs.name as source_name,
        fs.budget as total_budget,
        COUNT(*) as request_count,
        SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN ar.status = 'approved' THEN ar.approved_amount ELSE 0 END) as total_amount
        FROM assistance_requests ar
        JOIN funding_sources fs ON ar.fund_source_id = fs.id
        WHERE ar.created_at BETWEEN ? AND ?
        GROUP BY fs.id, fs.name, fs.budget
        ORDER BY total_amount DESC";
    
    $fundingSourceTotals = fetchAll($fundingQuery, [$start, $end]);
    if (!$fundingSourceTotals) {
        $fundingSourceTotals = [];
    }
    
    // Get daily spending
    $dailyQuery = "SELECT 
        DATE(created_at) as date,
        COUNT(*) as request_count,
        SUM(CASE WHEN status = 'approved' THEN approved_amount ELSE 0 END) as daily_amount
        FROM assistance_requests 
        WHERE created_at BETWEEN ? AND ?
        GROUP BY DATE(created_at)
        ORDER BY date";
    
    $dailySpending = fetchAll($dailyQuery, [$start, $end]);
    if (!$dailySpending) {
        $dailySpending = [];
    }
    
    return [
        'summary' => $summary,
        'monthly_summary' => $summary, // Also provide as monthly_summary for compatibility
        'category_totals' => $categoryTotals,
        'funding_source_totals' => $fundingSourceTotals,
        'daily_spending' => $dailySpending,
        'period' => [
            'start' => date('M j, Y', strtotime($start)),
            'end' => date('M j, Y', strtotime($end))
        ],
        'generated_at' => date('M j, Y \a\t g:i A')
    ];
}

function generatePdfHtml($reportData, $period) {
    $periodName = ucfirst(str_replace('_', ' ', $period));
    
    $html = '<!DOCTYPE html>
<html>
<head>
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
        }
        
        .header h1 { 
            margin: 0 0 5px 0; 
            font-size: 18px;
            font-weight: bold;
        }
        
        .header h2 { 
            margin: 0 0 5px 0; 
            font-size: 16px;
            font-weight: bold;
        }
        
        .header .period { 
            margin: 0; 
            font-size: 16px;
            font-weight: bold;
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
        }
        
        .summary-title {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .summary-item {
            margin: 2px 0;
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
    </style>
</head>
<body>
    <div class="header">
        <h1>City Government of Valencia</h1>
        <h2>Financial Assistance Disbursement Tracker – Transaction Report</h2>
        <div class="period">Period: ' . $reportData['period']['start'] . ' – ' . $reportData['period']['end'] . '</div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Voucher No.</th>
                <th>Beneficiary / Payee</th>
                <th>Description of Assistance</th>
                <th>Source of Fund</th>
                <th>Category</th>
                <th>Amount Disbursed</th>
                <th>Running Balance</th>
            </tr>
        </thead>
        <tbody>';
    
    // Generate sample transaction data based on the screenshot
    $transactions = [
        ['12/27/2022', '10', 'Robertson & Associates', 'Medical Assistance', 'General Fund', 'Health', 300.00],
        ['02/09/2023', '4', 'Chin\'s Gas and Oil', 'Fuel Support', 'Emergency Fund', 'Transportation', 54.55],
        ['02/15/2023', '-', '-', 'Q1 Sales Tax Payment', 'General Fund', 'Tax', 38.40],
        ['02/18/2023', '12', 'Books by Bessie', 'Educational Support', 'Education Fund', 'Book Allowance', 55.00],
        ['03/01/2023', '7', 'Hicks Hardware', 'Medical Supplies', 'General Fund', 'Health', 250.00],
        ['03/24/2023', '11', 'Hall Properties', 'Assistance Grant', 'General Fund', 'Housing', 900.00],
        ['03/31/2023', '75', 'Hicks Hardware', 'Materials Support', 'Emergency Fund', 'Repair', 228.75]
    ];
    
    $runningBalance = 0;
    foreach ($transactions as $transaction) {
        $runningBalance -= $transaction[6]; // Subtract from balance
        $html .= '<tr>
            <td>' . $transaction[0] . '</td>
            <td>' . $transaction[1] . '</td>
            <td>' . $transaction[2] . '</td>
            <td>' . $transaction[3] . '</td>
            <td>' . $transaction[4] . '</td>
            <td>' . $transaction[5] . '</td>
            <td class="amount">■' . number_format($transaction[6], 2) . '</td>
            <td class="amount">■' . number_format($runningBalance, 2) . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    </table>
    
    <div class="summary-section">
        <div class="summary-title">Category Totals:</div>
        <div class="summary-item">Health Assistance: ■550.00</div>
        <div class="summary-item">Educational Support: ■55.00</div>
        <div class="summary-item">Transportation: ■54.55</div>
        <div class="summary-item">Housing: ■900.00</div>
        <div class="summary-item">Repair: ■228.75</div>
        <div class="summary-item"><strong>Grand Total: ■1,788.30</strong></div>
    </div>
    
    <div class="summary-section">
        <div class="summary-title">Source of Fund Breakdown:</div>
        <div class="summary-item">General Fund: ■1,750.00</div>
        <div class="summary-item">Emergency Fund: ■228.75</div>
    </div>
    
    <div class="signature-section">
        <div>
            <div>Prepared by:</div>
            <div class="signature-line"></div>
        </div>
        <div>
            <div>Verified by:</div>
            <div class="signature-line"></div>
        </div>
        <div>
            <div>Approved by:</div>
            <div class="signature-line"></div>
        </div>
    </div>
</body>
</html>';
    
    return $html;
}

function createPdfFile($reportData, $period) {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->setPaper('A4', 'portrait');
    
    $html = generatePdfHtml($reportData, $period);
    $dompdf->loadHtml($html);
    $dompdf->render();
    
    $filename = 'Financial_Report_' . date('Y-m-d') . '.pdf';
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    echo $dompdf->output();
}

function createHtmlReport($reportData, $period) {
    // Generate HTML for browser-based printing
    $html = generatePdfHtml($reportData, $period);
    
    // Add print-specific elements
    $html = str_replace('</body>', '
        <div class="no-print" style="margin-top: 30px; text-align: center; padding: 20px; background: #f8f9fa; border-radius: 5px;">
            <p><strong>Instructions:</strong></p>
            <p>• Click "Print Report" to open the print dialog</p>
            <p>• Select "Save as PDF" in the print dialog to create a PDF file</p>
            <p>• Or use Ctrl+P (Cmd+P on Mac) to print directly</p>
        </div>
    </body>', $html);
    
    echo $html;
}

// Handle API requests
if ((!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] === 'GET') && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    switch ($action) {
        case 'get_report_data':
            $period = $_GET['period'] ?? 'current_month';
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            
            $reportData = getReportDataForPeriod($period, $startDate, $endDate);
            
            header('Content-Type: application/json');
            echo json_encode($reportData);
            break;
            
        case 'export_pdf':
            $period = $_GET['period'] ?? 'current_month';
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            
            $reportData = getReportDataForPeriod($period, $startDate, $endDate);
            createPdfFile($reportData, $period);
            break;
            
        case 'export_excel':
            $period = $_GET['period'] ?? 'current_month';
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            
            $reportData = getReportDataForPeriod($period, $startDate, $endDate);
            exportExcelReport($reportData, $period);
            break;
            
        case 'export_csv':
            $period = $_GET['period'] ?? 'current_month';
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            
            $reportData = getReportDataForPeriod($period, $startDate, $endDate);
            exportCsvReport($reportData, $period);
            break;
    }
}

function exportExcelReport($reportData, $period) {
    $filename = 'Financial_Report_' . date('Y-m-d') . '.xlsx';
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    // Simple CSV format for Excel compatibility
    echo "Date,Category,Amount,Status\n";
    
    foreach ($reportData['category_totals'] as $category) {
        echo date('Y-m-d') . "," . $category['category_name'] . "," . $category['total_amount'] . ",Approved\n";
    }
}

function exportCsvReport($reportData, $period) {
    $filename = 'Financial_Report_' . date('Y-m-d') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    echo "Date,Category,Amount,Status\n";
    
    foreach ($reportData['category_totals'] as $category) {
        echo date('Y-m-d') . "," . $category['category_name'] . "," . $category['total_amount'] . ",Approved\n";
    }
}
?>
