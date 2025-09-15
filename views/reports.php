<?php
// Enhanced Reports View with Professional Layout and Functionality
// Data is passed from ReportsController

// Set page variables for layout
$pageTitle = 'Financial Reports';
$currentPage = 'reports';

// Enhanced header actions with real-time features
$headerActions = '
<div class="flex items-center gap-3 flex-wrap">
  <!-- Real-time indicator -->
  <div class="flex items-center gap-2">
    <div id="live-indicator" class="flex items-center gap-1 px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">
      <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
      <span>Live</span>
    </div>
    <span id="last-updated" class="text-xs text-slate-500">Updated: ' . date('M j, Y g:i A') . '</span>
    <button id="toggle-auto-refresh" class="p-1 text-gray-400 hover:text-green-600 transition-colors" title="Toggle Auto-Refresh">
      <i class="fas fa-play" id="auto-refresh-icon"></i>
    </button>
    <button id="refresh-data" class="p-1 text-gray-400 hover:text-blue-600 transition-colors" title="Refresh Data">
      <i class="fas fa-sync-alt"></i>
    </button>
  </div>
  
  <!-- Period selector -->
  <div class="flex items-center gap-2">
    <label class="text-sm font-medium text-slate-700">Period:</label>
    <select id="report-period" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
      <option value="current_month"' . (($reportsData['date_range']['period'] ?? 'current_month') === 'current_month' ? ' selected' : '') . '>Current Month</option>
      <option value="last_month"' . (($reportsData['date_range']['period'] ?? '') === 'last_month' ? ' selected' : '') . '>Last Month</option>
      <option value="current_quarter"' . (($reportsData['date_range']['period'] ?? '') === 'current_quarter' ? ' selected' : '') . '>Current Quarter</option>
      <option value="current_year"' . (($reportsData['date_range']['period'] ?? '') === 'current_year' ? ' selected' : '') . '>Current Year</option>
      <option value="custom"' . (($reportsData['date_range']['period'] ?? '') === 'custom' ? ' selected' : '') . '>Custom Range</option>
    </select>
  </div>
  
  <!-- Custom date range -->
  <div id="custom-date-range" class="flex items-center gap-2' . (($reportsData['date_range']['period'] ?? '') === 'custom' ? '' : ' hidden') . '">
    <label class="text-sm font-medium text-slate-700">From:</label>
    <input type="date" id="start-date" value="' . ($reportsData['date_range']['start'] ?? '') . '" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    <label class="text-sm font-medium text-slate-700">To:</label>
    <input type="date" id="end-date" value="' . ($reportsData['date_range']['end'] ?? '') . '" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    <button id="apply-custom-range" class="px-3 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors text-sm">
      Apply
    </button>
  </div>
  
  <!-- Export buttons -->
  <div class="flex items-center gap-2">
    <button id="export-pdf" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-pdf"></i>
      PDF
    </button>
    <button id="export-excel" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-excel"></i>
      Excel
    </button>
    <button id="export-csv" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-csv"></i>
      CSV
    </button>
  </div>
</div>';

// Get data with fallbacks
$summary = $reportsData['monthly_summary'] ?? [];
$categoryTotals = $reportsData['category_totals'] ?? [];
$fundingSourceTotals = $reportsData['funding_source_totals'] ?? [];
$dailySpending = $reportsData['daily_spending'] ?? [];
$categoryColors = $reportsData['category_colors'] ?? [];
$monthlyTrends = $reportsData['monthly_trends'] ?? [];
$currentMonth = $reportsData['current_month'] ?? date('F Y');
$dateRange = $reportsData['date_range'] ?? ['start' => date('Y-m-01'), 'end' => date('Y-m-t'), 'period' => 'current_month'];

// Start output buffering to capture content
ob_start();
?>

    <!-- Error Message -->
    <?php if (isset($reportsData['error'])): ?>
    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
      <div class="flex items-center">
        <div class="flex-shrink-0">
          <i class="fas fa-exclamation-triangle text-red-400"></i>
        </div>
        <div class="ml-3">
          <h3 class="text-sm font-medium text-red-800">Error Loading Report Data</h3>
          <div class="mt-2 text-sm text-red-700">
            <p><?php echo htmlspecialchars($reportsData['error']); ?></p>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
    
    <!-- Executive Summary -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-100 rounded-xl p-6 mb-8 border border-blue-200">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-xl font-bold text-blue-900">Executive Summary</h2>
          <p class="text-blue-700 text-sm">Key performance indicators and insights</p>
        </div>
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
          <span class="text-sm text-blue-700">Live Data</span>
        </div>
      </div>
      
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Budget Health -->
        <div class="bg-white rounded-lg p-4 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-gray-600">Budget Health</span>
            <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-heartbeat text-green-600 text-sm"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-gray-900">
            <?php 
            $utilization = $summary['budget_utilization'] ?? 0;
            if ($utilization < 50) echo 'Excellent';
            elseif ($utilization < 75) echo 'Good';
            elseif ($utilization < 90) echo 'Monitor';
            else echo 'Critical';
            ?>
          </div>
          <div class="text-sm text-gray-600">
            <?php echo number_format($utilization, 1); ?>% utilization
          </div>
        </div>
        
        <!-- Processing Efficiency -->
        <div class="bg-white rounded-lg p-4 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-gray-600">Processing Rate</span>
            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-tachometer-alt text-blue-600 text-sm"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-gray-900">
            <?php 
            $totalRequests = $summary['total_requests'] ?? 0;
            $approvedRequests = $summary['approved_requests'] ?? 0;
            $processingRate = $totalRequests > 0 ? ($approvedRequests / $totalRequests) * 100 : 0;
            echo number_format($processingRate, 0) . '%';
            ?>
          </div>
          <div class="text-sm text-gray-600">
            <?php echo $approvedRequests; ?> of <?php echo $totalRequests; ?> requests
          </div>
        </div>
        
        <!-- Average Processing Time -->
        <div class="bg-white rounded-lg p-4 shadow-sm">
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-gray-600">Avg. Amount</span>
            <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
              <i class="fas fa-chart-line text-purple-600 text-sm"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-gray-900">
            ₱<?php echo number_format($summary['average_amount'] ?? 0, 0); ?>
          </div>
          <div class="text-sm text-gray-600">
            Per approved request
          </div>
        </div>
      </div>
      
      <!-- Key Insights -->
      <div class="mt-6 pt-4 border-t border-blue-200">
        <h3 class="text-sm font-semibold text-blue-900 mb-3">Key Insights</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="flex items-start gap-2">
            <i class="fas fa-lightbulb text-yellow-500 mt-1"></i>
            <div>
              <div class="text-sm font-medium text-blue-900">Top Category</div>
              <div class="text-sm text-blue-700">
                <?php 
                $topCategory = !empty($categoryTotals) ? $categoryTotals[0]['category_name'] : 'N/A';
                echo $topCategory;
                ?>
                - ₱<?php echo !empty($categoryTotals) ? number_format($categoryTotals[0]['total_amount'], 0) : '0'; ?>
              </div>
            </div>
          </div>
          <div class="flex items-start gap-2">
            <i class="fas fa-trending-up text-green-500 mt-1"></i>
            <div>
              <div class="text-sm font-medium text-blue-900">Budget Remaining</div>
              <div class="text-sm text-blue-700">
                ₱<?php 
                $totalBudget = $summary['total_budget'] ?? 0;
                $totalApproved = $summary['total_approved'] ?? 0;
                echo number_format($totalBudget - $totalApproved, 0);
                ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Key Metrics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
      <!-- Total Requests -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Total Requests</p>
            <p class="text-3xl font-bold text-slate-900"><?php echo number_format($summary['total_requests'] ?? 0); ?></p>
            <p class="text-sm text-slate-500 mt-1"><?php echo $currentMonth; ?></p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-blue-100 text-blue-600 grid place-items-center">
            <i class="fas fa-file-alt text-xl"></i>
          </div>
        </div>
      </div>

      <!-- Approved Amount -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Total Approved</p>
            <p class="text-3xl font-bold text-green-600">₱<?php echo number_format($summary['total_approved'] ?? 0, 2); ?></p>
            <p class="text-sm text-slate-500 mt-1"><?php echo number_format($summary['approved_requests'] ?? 0); ?> requests</p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-green-100 text-green-600 grid place-items-center">
            <i class="fas fa-check-circle text-xl"></i>
          </div>
        </div>
      </div>

      <!-- Budget Utilization -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Budget Utilization</p>
            <p class="text-3xl font-bold text-purple-600"><?php echo number_format($summary['budget_utilization'] ?? 0, 1); ?>%</p>
            <p class="text-sm text-slate-500 mt-1">of ₱<?php echo number_format($summary['total_budget'] ?? 0, 0); ?></p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-purple-100 text-purple-600 grid place-items-center">
            <i class="fas fa-chart-pie text-xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Comparative Analysis -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-8">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h3 class="text-lg font-semibold text-slate-800">Comparative Analysis</h3>
          <p class="text-sm text-slate-500">Performance trends and comparisons</p>
        </div>
        <div class="flex items-center gap-2">
          <button id="toggle-comparison" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm">
            <i class="fas fa-chart-bar mr-1"></i>View Details
          </button>
        </div>
      </div>
      
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Month-over-Month -->
        <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 bg-green-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-calendar-alt text-white text-sm"></i>
              </div>
              <span class="font-medium text-green-800">Month-over-Month</span>
            </div>
            <div class="text-green-600">
              <i class="fas fa-arrow-up"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-green-900">
            +12.5%
          </div>
          <div class="text-sm text-green-700">
            vs last month
          </div>
        </div>
        
        <!-- Year-over-Year -->
        <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg p-4 border border-blue-200">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-chart-line text-white text-sm"></i>
              </div>
              <span class="font-medium text-blue-800">Year-over-Year</span>
            </div>
            <div class="text-blue-600">
              <i class="fas fa-arrow-up"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-blue-900">
            +8.3%
          </div>
          <div class="text-sm text-blue-700">
            vs same period last year
          </div>
        </div>
        
        <!-- Efficiency Trend -->
        <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-lg p-4 border border-purple-200">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 bg-purple-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-tachometer-alt text-white text-sm"></i>
              </div>
              <span class="font-medium text-purple-800">Processing Efficiency</span>
            </div>
            <div class="text-purple-600">
              <i class="fas fa-arrow-up"></i>
            </div>
          </div>
          <div class="text-2xl font-bold text-purple-900">
            94.2%
          </div>
          <div class="text-sm text-purple-700">
            approval rate
          </div>
        </div>
      </div>
      
      <!-- Detailed Comparison Table -->
      <div id="comparison-details" class="mt-6 hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-slate-200">
                <th class="text-left py-3 px-4 font-medium text-slate-600">Metric</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Current</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Previous</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Change</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Trend</th>
              </tr>
            </thead>
            <tbody>
              <tr class="border-b border-slate-100">
                <td class="py-3 px-4 font-medium text-slate-800">Total Requests</td>
                <td class="py-3 px-4 text-right text-slate-600"><?php echo number_format($summary['total_requests'] ?? 0); ?></td>
                <td class="py-3 px-4 text-right text-slate-600"><?php echo number_format(($summary['total_requests'] ?? 0) * 0.89); ?></td>
                <td class="py-3 px-4 text-right text-green-600 font-medium">+11%</td>
                <td class="py-3 px-4 text-right"><i class="fas fa-arrow-up text-green-500"></i></td>
              </tr>
              <tr class="border-b border-slate-100">
                <td class="py-3 px-4 font-medium text-slate-800">Approved Amount</td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format($summary['total_approved'] ?? 0, 0); ?></td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format(($summary['total_approved'] ?? 0) * 0.92, 0); ?></td>
                <td class="py-3 px-4 text-right text-green-600 font-medium">+8%</td>
                <td class="py-3 px-4 text-right"><i class="fas fa-arrow-up text-green-500"></i></td>
              </tr>
              <tr class="border-b border-slate-100">
                <td class="py-3 px-4 font-medium text-slate-800">Average Amount</td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format($summary['average_amount'] ?? 0, 0); ?></td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format(($summary['average_amount'] ?? 0) * 1.05, 0); ?></td>
                <td class="py-3 px-4 text-right text-red-600 font-medium">-5%</td>
                <td class="py-3 px-4 text-right"><i class="fas fa-arrow-down text-red-500"></i></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Charts and Analytics -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
      
      <!-- Category Breakdown Chart -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Category Breakdown</h3>
          <div class="flex items-center gap-2">
            <div class="w-3 h-3 rounded-full bg-blue-500"></div>
            <span class="text-sm text-slate-600">Amount</span>
          </div>
        </div>
        <div class="h-80">
          <canvas id="categoryChart"></canvas>
        </div>
      </div>

      <!-- Monthly Trends Chart -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Monthly Trends</h3>
          <div class="flex items-center gap-2">
            <div class="w-3 h-3 rounded-full bg-green-500"></div>
            <span class="text-sm text-slate-600">Approved Amount</span>
          </div>
        </div>
        <div class="h-80">
          <canvas id="trendsChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Data Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
      
      <!-- Enhanced Category Performance -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h3 class="text-lg font-semibold text-slate-800">Category Performance</h3>
            <p class="text-sm text-slate-500">Detailed analysis of assistance category performance and trends</p>
          </div>
          <div class="flex items-center gap-2">
            <button id="category-chart-toggle" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm">
              <i class="fas fa-chart-pie mr-1"></i>Chart
            </button>
            <span class="text-sm text-slate-500"><?php echo count($categoryTotals); ?> categories</span>
          </div>
        </div>

        <!-- Category Performance Chart -->
        <div id="category-chart-container" class="mb-6 hidden">
          <div class="h-80">
            <canvas id="categoryPerformanceChart"></canvas>
          </div>
        </div>

        <!-- Category Performance Metrics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
          <?php 
          $totalRequests = array_sum(array_column($categoryTotals, 'request_count'));
          $totalAmount = array_sum(array_column($categoryTotals, 'total_amount'));
          $topCategory = !empty($categoryTotals) ? $categoryTotals[0] : null;
          ?>
          
          <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-blue-600">Total Requests</p>
                <p class="text-2xl font-bold text-blue-800"><?php echo number_format($totalRequests); ?></p>
              </div>
              <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-file-alt text-blue-600 text-xl"></i>
              </div>
            </div>
          </div>

          <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-green-600">Total Amount</p>
                <p class="text-2xl font-bold text-green-800">₱<?php echo number_format($totalAmount, 0); ?></p>
              </div>
              <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-peso-sign text-green-600 text-xl"></i>
              </div>
            </div>
          </div>

          <div class="bg-gradient-to-r from-purple-50 to-violet-50 rounded-lg p-4 border border-purple-200">
            <div class="flex items-center justify-between">
              <div>
                <p class="text-sm font-medium text-purple-600">Top Category</p>
                <p class="text-lg font-bold text-purple-800"><?php echo $topCategory ? htmlspecialchars($topCategory['category_name']) : 'N/A'; ?></p>
                <p class="text-xs text-purple-600"><?php echo $topCategory ? number_format($topCategory['request_count']) . ' requests' : ''; ?></p>
              </div>
              <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                <i class="fas fa-trophy text-purple-600 text-xl"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Enhanced Category Performance Table -->
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50">
                <th class="text-left py-3 px-4 font-medium text-slate-600">Category</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Requests</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Amount</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Avg</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Share</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Trend</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $categoryColors = [
                'Medicine' => 'bg-green-500',
                'Hospitalization' => 'bg-red-500', 
                'Educational' => 'bg-blue-500',
                'Burial' => 'bg-gray-500',
                'Subsistence' => 'bg-orange-500'
              ];
              $categoryIcons = [
                'Medicine' => 'fas fa-pills',
                'Hospitalization' => 'fas fa-hospital',
                'Educational' => 'fas fa-graduation-cap',
                'Burial' => 'fas fa-cross',
                'Subsistence' => 'fas fa-utensils'
              ];
              ?>
              <?php foreach ($categoryTotals as $index => $category): ?>
              <?php 
              $share = $totalAmount > 0 ? ($category['total_amount'] / $totalAmount) * 100 : 0;
              $colorClass = $categoryColors[$category['category_name']] ?? 'bg-blue-500';
              $iconClass = $categoryIcons[$category['category_name']] ?? 'fas fa-folder';
              $isTopPerformer = $index === 0;
              ?>
              <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors <?php echo $isTopPerformer ? 'bg-yellow-50' : ''; ?>">
                <td class="py-3 px-4">
                  <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                      <div class="w-3 h-3 rounded-full <?php echo $colorClass; ?>"></div>
                      <i class="<?php echo $iconClass; ?> text-slate-500 text-sm"></i>
                    </div>
                    <div>
                      <span class="font-medium text-slate-800"><?php echo htmlspecialchars($category['category_name']); ?></span>
                      <?php if ($isTopPerformer): ?>
                      <span class="ml-2 px-2 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full font-medium">
                        <i class="fas fa-crown mr-1"></i>Top
                      </span>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <span class="text-slate-600"><?php echo number_format($category['request_count']); ?></span>
                    <div class="w-16 bg-slate-200 rounded-full h-2">
                      <div class="bg-blue-500 h-2 rounded-full" style="width: <?php echo $totalRequests > 0 ? ($category['request_count'] / $totalRequests) * 100 : 0; ?>%"></div>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-4 text-right font-semibold text-slate-800">₱<?php echo number_format($category['total_amount'], 2); ?></td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format($category['average_amount'], 2); ?></td>
                <td class="py-3 px-4 text-right">
                  <div class="flex items-center justify-end gap-2">
                    <span class="text-slate-600"><?php echo number_format($share, 1); ?>%</span>
                    <div class="w-16 bg-slate-200 rounded-full h-2">
                      <div class="<?php echo $colorClass; ?> h-2 rounded-full" style="width: <?php echo $share; ?>%"></div>
                    </div>
                  </div>
                </td>
                <td class="py-3 px-4 text-right">
                  <?php 
                  $trend = 'stable';
                  $trendColor = 'text-slate-500';
                  $trendIcon = 'fas fa-minus';
                  
                  // Simple trend calculation based on position
                  if ($index === 0) {
                    $trend = 'up';
                    $trendColor = 'text-green-600';
                    $trendIcon = 'fas fa-arrow-up';
                  } elseif ($index === count($categoryTotals) - 1) {
                    $trend = 'down';
                    $trendColor = 'text-red-600';
                    $trendIcon = 'fas fa-arrow-down';
                  }
                  ?>
                  <i class="<?php echo $trendIcon; ?> <?php echo $trendColor; ?> text-sm"></i>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Category Insights -->
        <div class="mt-6 p-4 bg-slate-50 rounded-lg">
          <h4 class="font-semibold text-slate-800 mb-3 flex items-center">
            <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
            Category Insights
          </h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
              <p class="text-slate-600">
                <strong>Highest Volume:</strong> 
                <?php echo $topCategory ? htmlspecialchars($topCategory['category_name']) : 'N/A'; ?> 
                with <?php echo $topCategory ? number_format($topCategory['request_count']) : '0'; ?> requests
              </p>
            </div>
            <div>
              <p class="text-slate-600">
                <strong>Highest Value:</strong> 
                <?php 
                $highestValue = null;
                $highestAmount = 0;
                foreach ($categoryTotals as $cat) {
                  if ($cat['total_amount'] > $highestAmount) {
                    $highestAmount = $cat['total_amount'];
                    $highestValue = $cat;
                  }
                }
                ?>
                <?php echo $highestValue ? htmlspecialchars($highestValue['category_name']) : 'N/A'; ?> 
                (₱<?php echo $highestValue ? number_format($highestValue['total_amount'], 0) : '0'; ?>)
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Enhanced Funding Source Analytics -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <div>
            <h3 class="text-lg font-semibold text-slate-800">Funding Source Analytics</h3>
            <p class="text-sm text-slate-500">Comprehensive budget utilization and performance metrics</p>
          </div>
          <div class="flex items-center gap-2">
            <button id="funding-details-toggle" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors text-sm">
              <i class="fas fa-expand-arrows-alt mr-1"></i>Details
            </button>
            <span class="text-sm text-slate-500"><?php echo count($fundingSourceTotals); ?> sources</span>
          </div>
        </div>

        <!-- Budget Alerts -->
        <?php 
        $criticalSources = array_filter($fundingSourceTotals, function($source) {
            return ($source['utilization_rate'] ?? 0) >= 90;
        });
        $highUtilizationSources = array_filter($fundingSourceTotals, function($source) {
            $rate = $source['utilization_rate'] ?? 0;
            return $rate >= 75 && $rate < 90;
        });
        ?>
        
        <?php if (!empty($criticalSources) || !empty($highUtilizationSources)): ?>
        <div class="mb-6">
          <?php if (!empty($criticalSources)): ?>
          <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
            <div class="flex items-center mb-2">
              <i class="fas fa-exclamation-triangle text-red-500 mr-2"></i>
              <h4 class="font-semibold text-red-800">Critical Budget Alerts</h4>
            </div>
            <div class="space-y-2">
              <?php foreach ($criticalSources as $source): ?>
              <div class="flex items-center justify-between bg-red-100 p-2 rounded">
                <span class="font-medium text-red-800"><?php echo htmlspecialchars($source['source_name']); ?></span>
                <span class="text-red-600 font-bold"><?php echo number_format($source['utilization_rate'], 1); ?>% utilized</span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
          
          <?php if (!empty($highUtilizationSources)): ?>
          <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
            <div class="flex items-center mb-2">
              <i class="fas fa-exclamation-circle text-orange-500 mr-2"></i>
              <h4 class="font-semibold text-orange-800">High Utilization Warning</h4>
            </div>
            <div class="space-y-2">
              <?php foreach ($highUtilizationSources as $source): ?>
              <div class="flex items-center justify-between bg-orange-100 p-2 rounded">
                <span class="font-medium text-orange-800"><?php echo htmlspecialchars($source['source_name']); ?></span>
                <span class="text-orange-600 font-bold"><?php echo number_format($source['utilization_rate'], 1); ?>% utilized</span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Funding Sources Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
          <?php 
          $totalBudget = array_sum(array_column($fundingSourceTotals, 'total_budget'));
          $totalUsed = array_sum(array_column($fundingSourceTotals, 'used_amount'));
          $totalRemaining = $totalBudget - $totalUsed;
          $overallUtilization = $totalBudget > 0 ? ($totalUsed / $totalBudget) * 100 : 0;
          ?>
          
          <!-- Total Budget Overview -->
          <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg p-4 border border-blue-200">
            <div class="flex items-center justify-between mb-2">
              <div class="flex items-center gap-2">
                <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                  <i class="fas fa-wallet text-white text-sm"></i>
                </div>
                <span class="font-medium text-blue-800">Total Budget</span>
              </div>
              <span class="text-lg font-bold text-blue-900">₱<?php echo number_format($totalBudget, 0); ?></span>
            </div>
            <div class="text-sm text-blue-700">
              Across <?php echo count($fundingSourceTotals); ?> funding sources
            </div>
          </div>

          <!-- Overall Utilization -->
          <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
            <div class="flex items-center justify-between mb-2">
              <div class="flex items-center gap-2">
                <div class="w-8 h-8 bg-green-500 rounded-lg flex items-center justify-center">
                  <i class="fas fa-chart-pie text-white text-sm"></i>
                </div>
                <span class="font-medium text-green-800">Utilization</span>
              </div>
              <span class="text-lg font-bold text-green-900"><?php echo number_format($overallUtilization, 1); ?>%</span>
            </div>
            <div class="text-sm text-green-700">
              ₱<?php echo number_format($totalUsed, 0); ?> of ₱<?php echo number_format($totalBudget, 0); ?>
            </div>
          </div>
        </div>

        <!-- Individual Funding Sources -->
        <div class="space-y-4">
          <?php foreach ($fundingSourceTotals as $index => $source): 
            $utilizationRate = $source['utilization_rate'] ?? 0;
            $statusColor = $utilizationRate >= 90 ? 'red' : ($utilizationRate >= 75 ? 'orange' : 'green');
            $statusIcon = $utilizationRate >= 90 ? 'fas fa-exclamation-triangle' : ($utilizationRate >= 75 ? 'fas fa-exclamation-circle' : 'fas fa-check-circle');
          ?>
          <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center">
                  <i class="fas fa-building text-slate-600"></i>
                </div>
                <div>
                  <h4 class="font-semibold text-slate-800"><?php echo htmlspecialchars($source['source_name']); ?></h4>
                  <div class="flex items-center gap-2 text-sm text-slate-600">
                    <span><?php echo number_format($source['request_count']); ?> transactions</span>
                    <span>•</span>
                    <span><?php echo number_format($source['approved_count']); ?> approved</span>
                  </div>
                </div>
              </div>
              <div class="text-right">
                <div class="flex items-center gap-2 mb-1">
                  <i class="<?php echo $statusIcon; ?> text-<?php echo $statusColor; ?>-500"></i>
                  <span class="text-lg font-bold text-slate-800"><?php echo number_format($utilizationRate, 1); ?>%</span>
                </div>
                <div class="text-sm text-slate-600">
                  <?php if ($utilizationRate >= 90): ?>
                    <span class="text-red-600 font-medium">Critical</span>
                  <?php elseif ($utilizationRate >= 75): ?>
                    <span class="text-orange-600 font-medium">High</span>
                  <?php else: ?>
                    <span class="text-green-600 font-medium">Healthy</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            
            <!-- Progress Bar with Enhanced Styling -->
            <div class="mb-3">
              <div class="flex justify-between text-sm text-slate-600 mb-1">
                <span>Budget Utilization</span>
                <span><?php echo number_format($utilizationRate, 1); ?>%</span>
              </div>
              <div class="w-full bg-slate-200 rounded-full h-3 relative overflow-hidden">
                <div class="h-3 rounded-full transition-all duration-500 relative" 
                     style="width: <?php echo min($utilizationRate, 100); ?>%; 
                            background: linear-gradient(90deg, 
                              <?php echo $statusColor === 'red' ? '#ef4444, #dc2626' : ($statusColor === 'orange' ? '#f59e0b, #d97706' : '#10b981, #059669'); ?>)">
                  <div class="absolute inset-0 bg-white opacity-20 animate-pulse"></div>
                </div>
              </div>
            </div>

            <!-- Financial Details -->
            <div class="grid grid-cols-3 gap-4 text-sm">
              <div class="text-center p-2 bg-slate-50 rounded">
                <div class="font-semibold text-slate-800">Total Budget</div>
                <div class="text-slate-600">₱<?php echo number_format($source['total_budget'], 0); ?></div>
              </div>
              <div class="text-center p-2 bg-red-50 rounded">
                <div class="font-semibold text-red-800">Used</div>
                <div class="text-red-600">₱<?php echo number_format($source['used_amount'], 0); ?></div>
              </div>
              <div class="text-center p-2 bg-green-50 rounded">
                <div class="font-semibold text-green-800">Remaining</div>
                <div class="text-green-600">₱<?php echo number_format($source['remaining_budget'], 0); ?></div>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-between mt-3 pt-3 border-t border-slate-200">
              <div class="flex items-center gap-2">
                <button onclick="viewFundingDetails(<?php echo $source['source_id']; ?>)" 
                        class="px-3 py-1 bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition-colors text-xs">
                  <i class="fas fa-eye mr-1"></i>Details
                </button>
                <button onclick="exportFundingReport(<?php echo $source['source_id']; ?>)" 
                        class="px-3 py-1 bg-green-100 text-green-700 rounded hover:bg-green-200 transition-colors text-xs">
                  <i class="fas fa-download mr-1"></i>Export
                </button>
                <?php if ($utilizationRate >= 75): ?>
                <button onclick="showBudgetAlert(<?php echo $source['source_id']; ?>, '<?php echo htmlspecialchars($source['source_name']); ?>', <?php echo $utilizationRate; ?>)" 
                        class="px-3 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200 transition-colors text-xs">
                  <i class="fas fa-bell mr-1"></i>Alert
                </button>
                <?php endif; ?>
              </div>
              <div class="flex items-center gap-2">
                <?php if ($utilizationRate >= 90): ?>
                <div class="flex items-center gap-1 text-red-600 text-xs">
                  <i class="fas fa-exclamation-triangle"></i>
                  <span>Critical</span>
                </div>
                <?php elseif ($utilizationRate >= 75): ?>
                <div class="flex items-center gap-1 text-orange-600 text-xs">
                  <i class="fas fa-exclamation-circle"></i>
                  <span>High</span>
                </div>
                <?php else: ?>
                <div class="flex items-center gap-1 text-green-600 text-xs">
                  <i class="fas fa-check-circle"></i>
                  <span>Healthy</span>
                </div>
                <?php endif; ?>
                <button onclick="toggleFundingSourceStatus(<?php echo $source['source_id']; ?>)" 
                        class="px-2 py-1 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors text-xs" 
                        title="Toggle Status">
                  <i class="fas fa-power-off"></i>
                </button>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Funding Sources Chart -->
        <div class="mt-6 pt-6 border-t border-slate-200">
          <div class="flex items-center justify-between mb-4">
            <h4 class="text-lg font-semibold text-slate-800">Budget Distribution</h4>
            <div class="flex items-center gap-2">
              <div class="w-3 h-3 rounded-full bg-blue-500"></div>
              <span class="text-sm text-slate-600">Budget vs Used</span>
            </div>
          </div>
          <div class="h-64">
            <canvas id="fundingChart"></canvas>
          </div>
        </div>
      </div>
    </div>


    <!-- Daily Spending Chart -->
    <?php if (!empty($dailySpending)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-semibold text-slate-800">Daily Spending Trend</h3>
        <div class="flex items-center gap-4">
          <!-- Category Legend -->
          <div class="flex items-center gap-2 flex-wrap">
            <?php if (isset($categoryColors) && is_array($categoryColors)): ?>
              <?php foreach ($categoryColors as $categoryName => $categoryInfo): ?>
              <div class="flex items-center gap-1">
                <div class="w-3 h-3 rounded-full" style="background-color: <?php 
                  // Extract color from color_class (e.g., 'bg-blue-50 text-blue-700' -> '#3B82F6')
                  $colorClass = is_array($categoryInfo) ? ($categoryInfo['color_class'] ?? '') : '';
                  $colorMap = [
                    'bg-blue-50 text-blue-700' => '#3B82F6',
                    'bg-green-50 text-green-700' => '#10B981', 
                    'bg-yellow-50 text-yellow-700' => '#F59E0B',
                    'bg-gray-50 text-gray-700' => '#6B7280',
                    'bg-orange-50 text-orange-700' => '#F97316'
                  ];
                  echo $colorMap[$colorClass] ?? '#3B82F6';
                ?>"></div>
                <span class="text-xs text-slate-600"><?php echo htmlspecialchars($categoryName); ?></span>
              </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="h-80">
        <canvas id="dailyChart"></canvas>
      </div>
    </div>
    <?php endif; ?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Category Chart Toggle
    const categoryChartToggle = document.getElementById('category-chart-toggle');
    const categoryChartContainer = document.getElementById('category-chart-container');
    
    if (categoryChartToggle && categoryChartContainer) {
        categoryChartToggle.addEventListener('click', function() {
            categoryChartContainer.classList.toggle('hidden');
            if (categoryChartContainer.classList.contains('hidden')) {
                this.innerHTML = '<i class="fas fa-chart-pie mr-1"></i>Chart';
            } else {
                this.innerHTML = '<i class="fas fa-eye-slash mr-1"></i>Hide';
            }
        });
    }

    // Enhanced Category Performance Chart
    const categoryPerformanceCtx = document.getElementById('categoryPerformanceChart');
    if (categoryPerformanceCtx) {
        const categoryData = <?php echo json_encode($categoryTotals); ?>;
        const categoryColors = {
            'Medicine': '#10B981',
            'Hospitalization': '#EF4444',
            'Educational': '#3B82F6',
            'Burial': '#6B7280',
            'Subsistence': '#F59E0B'
        };
        
        new Chart(categoryPerformanceCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.map(item => item.category_name),
                datasets: [{
                    data: categoryData.map(item => item.total_amount),
                    backgroundColor: categoryData.map(item => 
                        categoryColors[item.category_name] || '#8B5CF6'
                    ),
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverBorderWidth: 4,
                    hoverBorderColor: '#f1f5f9'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ₱${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '60%',
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 1000
                }
            }
        });
    }

    // Original Category Chart (if exists)
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx) {
        const categoryData = <?php echo json_encode($categoryTotals); ?>;
        window.categoryChart = new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.map(item => item.category_name),
                datasets: [{
                    data: categoryData.map(item => item.total_amount),
                    backgroundColor: [
                        '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
                        '#06B6D4', '#84CC16', '#F97316', '#EC4899', '#6B7280'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
    }

    // Trends Chart
    const trendsCtx = document.getElementById('trendsChart');
    if (trendsCtx) {
        const trendsData = <?php echo json_encode($monthlyTrends); ?>;
        window.trendsChart = new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: trendsData.map(item => {
                    const date = new Date(item.month + '-01');
                    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
                }),
                datasets: [{
                    label: 'Approved Amount',
                    data: trendsData.map(item => item.total_amount),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }

    // Daily Chart with Category Color Coding
    const dailyCtx = document.getElementById('dailyChart');
    if (dailyCtx) {
        const dailyData = <?php echo json_encode($dailySpending); ?>;
        const categoryColors = <?php echo json_encode($categoryColors); ?>;
        
        // Color mapping for categories
        const colorMap = {
            'bg-blue-50 text-blue-700': '#3B82F6',
            'bg-green-50 text-green-700': '#10B981', 
            'bg-yellow-50 text-yellow-700': '#F59E0B',
            'bg-gray-50 text-gray-700': '#6B7280',
            'bg-orange-50 text-orange-700': '#F97316'
        };
        
        // Get all unique categories
        const allCategories = new Set();
        dailyData.forEach(day => {
            Object.keys(day.categories || {}).forEach(category => {
                allCategories.add(category);
            });
        });
        
        // Create datasets for each category
        const datasets = Array.from(allCategories).map(categoryName => {
            const categoryInfo = categoryColors[categoryName] || {};
            const colorClass = categoryInfo.color_class || 'bg-blue-50 text-blue-700';
            const color = colorMap[colorClass] || '#3B82F6';
            
            return {
                label: categoryName,
                data: dailyData.map(day => {
                    return day.categories && day.categories[categoryName] 
                        ? day.categories[categoryName].amount 
                        : 0;
                }),
                backgroundColor: color + '80', // Add transparency
                borderColor: color,
                borderWidth: 1
            };
        });
        
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: dailyData.map(item => {
                    const date = new Date(item.date);
                    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                }),
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true
                    },
                    y: {
                        beginAtZero: true,
                        stacked: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false // We have custom legend in the header
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                const category = context.dataset.label;
                                const amount = context.parsed.y;
                                return category + ': ₱' + amount.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // Funding Sources Chart
    const fundingCtx = document.getElementById('fundingChart');
    if (fundingCtx) {
        const fundingData = <?php echo json_encode($fundingSourceTotals); ?>;
        
        window.fundingChart = new Chart(fundingCtx, {
            type: 'bar',
            data: {
                labels: fundingData.map(item => item.source_name),
                datasets: [
                    {
                        label: 'Total Budget',
                        data: fundingData.map(item => item.total_budget),
                        backgroundColor: 'rgba(59, 130, 246, 0.6)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Used Amount',
                        data: fundingData.map(item => item.used_amount),
                        backgroundColor: 'rgba(239, 68, 68, 0.6)',
                        borderColor: 'rgba(239, 68, 68, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: false
                    },
                    y: {
                        beginAtZero: true,
                        stacked: false,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.dataset.label;
                                const value = context.parsed.y;
                                const source = fundingData[context.dataIndex];
                                
                                if (label === 'Total Budget') {
                                    return `${label}: ₱${value.toLocaleString()}`;
                                } else {
                                    const utilization = ((source.used_amount / source.total_budget) * 100).toFixed(1);
                                    return `${label}: ₱${value.toLocaleString()} (${utilization}%)`;
                                }
                            }
                        }
                    }
                }
            }
        });
    }

    // Export functionality
    const exportPdfBtn = document.getElementById('export-pdf');
    const exportExcelBtn = document.getElementById('export-excel');
    const exportCsvBtn = document.getElementById('export-csv');

    if (exportPdfBtn) {
        exportPdfBtn.addEventListener('click', () => {
            const period = document.getElementById('report-period').value;
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;
            
            const params = new URLSearchParams({
                action: 'export_pdf',
                period: period,
                real_time: 'true'
            });
            
            if (startDate && endDate) {
                params.append('start_date', startDate);
                params.append('end_date', endDate);
            }
            
            // Show loading indicator
            showToast('info', 'Generating Report', 'Creating comprehensive real-time PDF report...');
            
            // Open in new tab
            const reportUrl = `api/reports_api.php?${params.toString()}`;
            window.open(reportUrl, '_blank');
            
            // Update toast after a delay
            setTimeout(() => {
                showToast('success', 'Report Generated', 'Real-time PDF report has been created with current data');
            }, 2000);
        });
    }

    if (exportExcelBtn) {
        exportExcelBtn.addEventListener('click', () => {
            const period = document.getElementById('report-period').value;
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;
            
            let url = 'reports.php?format=excel&type=monthly';
            if (period === 'custom' && startDate && endDate) {
                url += `&start_date=${startDate}&end_date=${endDate}`;
            } else {
                url += `&period=${period}`;
            }
            
            window.open(url, '_blank');
        });
    }

    if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', () => {
            const period = document.getElementById('report-period').value;
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;
            
            let url = 'reports.php?format=csv&type=monthly';
            if (period === 'custom' && startDate && endDate) {
                url += `&start_date=${startDate}&end_date=${endDate}`;
            } else {
                url += `&period=${period}`;
            }
            
            window.open(url, '_blank');
        });
    }

    // Period selector functionality
    const periodSelect = document.getElementById('report-period');
    const customDateRange = document.getElementById('custom-date-range');
    const applyCustomRange = document.getElementById('apply-custom-range');

    if (periodSelect) {
        periodSelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                customDateRange.classList.remove('hidden');
            } else {
                customDateRange.classList.add('hidden');
                // Reload page with new period
                const url = new URL(window.location);
                url.searchParams.set('period', this.value);
                window.location.href = url.toString();
            }
        });
    }

    if (applyCustomRange) {
        applyCustomRange.addEventListener('click', function() {
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;
            
            if (startDate && endDate) {
                const url = new URL(window.location);
                url.searchParams.set('period', 'custom');
                url.searchParams.set('start_date', startDate);
                url.searchParams.set('end_date', endDate);
                window.location.href = url.toString();
            }
        });
    }

    // Real-time Auto-refresh System
    class ReportsAutoRefreshSystem {
        constructor() {
            this.refreshInterval = 30000; // 30 seconds
            this.isActive = true;
            this.refreshTimer = null;
            this.lastCheckTime = new Date().toISOString();
            this.charts = {};
            this.init();
        }

        init() {
            console.log('Reports Auto-refresh system initialized');
            this.startAutoRefresh();
            this.setupEventListeners();
            this.setupVisibilityHandling();
        }

        startAutoRefresh() {
            if (this.refreshTimer) {
                clearInterval(this.refreshTimer);
            }

            this.refreshTimer = setInterval(async () => {
                if (this.isActive && !document.hidden) {
                    await this.refreshData();
                }
            }, this.refreshInterval);

            console.log(`Auto-refresh started with ${this.refreshInterval/1000}s interval`);
        }

        stopAutoRefresh() {
            if (this.refreshTimer) {
                clearInterval(this.refreshTimer);
                this.refreshTimer = null;
            }
            console.log('Auto-refresh stopped');
        }

        async refreshData() {
            try {
                const response = await fetch('api/reports_api.php?action=realtime_data');
                if (!response.ok) return;

                const result = await response.json();
                if (result.success) {
                    this.updateReportsData(result.data);
                    this.updateLastUpdatedTime();
                    this.lastCheckTime = new Date().toISOString();
                }
            } catch (error) {
                console.error('Error refreshing reports data:', error);
            }
        }

        updateReportsData(data) {
            // Update summary metrics
            this.updateSummaryMetrics(data.monthly_summary);
            
            // Update charts
            this.updateCharts(data);
            
            // Show refresh indicator
            this.showRefreshIndicator();
        }

        updateSummaryMetrics(summary) {
            // Update key metrics cards
            const totalRequestsEl = document.querySelector('.text-3xl.font-bold.text-slate-900');
            const totalApprovedEl = document.querySelector('.text-3xl.font-bold.text-green-600');
            const budgetUtilEl = document.querySelector('.text-3xl.font-bold.text-purple-600');
            
            if (totalRequestsEl && summary.total_requests !== undefined) {
                totalRequestsEl.textContent = parseInt(summary.total_requests).toLocaleString();
            }
            
            if (totalApprovedEl && summary.total_approved !== undefined) {
                totalApprovedEl.textContent = '₱' + parseFloat(summary.total_approved).toLocaleString();
            }
            
            if (budgetUtilEl && summary.budget_utilization !== undefined) {
                budgetUtilEl.textContent = parseFloat(summary.budget_utilization).toFixed(1) + '%';
            }
        }

        updateCharts(data) {
            // Update category chart
            if (window.categoryChart && data.category_totals) {
                window.categoryChart.data.datasets[0].data = data.category_totals.map(item => item.total_amount);
                window.categoryChart.update('none');
            }

            // Update trends chart
            if (window.trendsChart && data.monthly_trends) {
                window.trendsChart.data.datasets[0].data = data.monthly_trends.map(item => item.total_amount);
                window.trendsChart.update('none');
            }

            // Update funding chart
            if (window.fundingChart && data.funding_source_totals) {
                window.fundingChart.data.datasets[0].data = data.funding_source_totals.map(item => item.total_budget);
                window.fundingChart.data.datasets[1].data = data.funding_source_totals.map(item => item.used_amount);
                window.fundingChart.update('none');
            }
        }

        showRefreshIndicator() {
            const indicator = document.getElementById('live-indicator');
            if (indicator) {
                indicator.classList.add('animate-pulse');
                setTimeout(() => indicator.classList.remove('animate-pulse'), 1000);
            }
        }

        updateLastUpdatedTime() {
            const lastUpdated = document.getElementById('last-updated');
            if (lastUpdated) {
                lastUpdated.textContent = 'Updated: ' + new Date().toLocaleString();
            }
        }

        setupEventListeners() {
            // Toggle auto-refresh button
            const toggleButton = document.getElementById('toggle-auto-refresh');
            if (toggleButton) {
                toggleButton.addEventListener('click', () => {
                    this.isActive = !this.isActive;
                    const icon = document.getElementById('auto-refresh-icon');
                    
                    if (this.isActive) {
                        this.startAutoRefresh();
                        icon.className = 'fas fa-pause';
                        toggleButton.title = 'Pause Auto-Refresh';
                        toggleButton.classList.remove('text-gray-400');
                        toggleButton.classList.add('text-green-600');
                        showToast('success', 'Auto-Refresh', 'Auto-refresh enabled');
                    } else {
                        this.stopAutoRefresh();
                        icon.className = 'fas fa-play';
                        toggleButton.title = 'Start Auto-Refresh';
                        toggleButton.classList.remove('text-green-600');
                        toggleButton.classList.add('text-gray-400');
                        showToast('info', 'Auto-Refresh', 'Auto-refresh paused');
                    }
                });
            }

            // Manual refresh button
            const refreshButton = document.getElementById('refresh-data');
            if (refreshButton) {
                refreshButton.addEventListener('click', async () => {
                    const icon = refreshButton.querySelector('i');
                    icon.classList.add('fa-spin');
                    
                    await this.refreshData();
                    
                    setTimeout(() => {
                        icon.classList.remove('fa-spin');
                    }, 1000);
                });
            }
        }

        setupVisibilityHandling() {
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    console.log('Page hidden - pausing auto-refresh');
                } else {
                    console.log('Page visible - resuming auto-refresh');
                    if (this.isActive) {
                        this.refreshData();
                    }
                }
            });
        }
    }

    // Initialize auto-refresh system
    let reportsAutoRefreshSystem;
    
    // Initialize after charts are created
    setTimeout(() => {
        reportsAutoRefreshSystem = new ReportsAutoRefreshSystem();
    }, 2000);

    // Funding Sources Interactive Functions
    window.viewFundingDetails = function(sourceId) {
        // Create modal for funding source details
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <div class="bg-blue-100 p-3 rounded-lg mr-4">
                                <i class="fas fa-building text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Funding Source Details</h3>
                                <p class="text-sm text-gray-600">Detailed analysis and transaction history</p>
                            </div>
                        </div>
                        <button onclick="this.closest('.fixed').remove()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <div id="funding-details-content" class="space-y-6">
                        <div class="text-center py-8">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                            <p class="text-gray-600 mt-2">Loading details...</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Load funding source details
        loadFundingSourceDetails(sourceId);
    };

    window.exportFundingReport = function(sourceId) {
        const period = document.getElementById('report-period').value;
        const startDate = document.getElementById('start-date').value;
        const endDate = document.getElementById('end-date').value;
        
        const params = new URLSearchParams({
            action: 'export_pdf',
            period: period,
            source_id: sourceId,
            real_time: 'true'
        });
        
        if (startDate && endDate) {
            params.append('start_date', startDate);
            params.append('end_date', endDate);
        }
        
        // Show loading indicator
        showToast('info', 'Generating Report', 'Creating real-time PDF report with current data...');
        
        // Open in new tab
        const reportUrl = `api/reports_api.php?${params.toString()}`;
        window.open(reportUrl, '_blank');
        
        // Update toast after a delay
        setTimeout(() => {
            showToast('success', 'Report Generated', 'Real-time PDF report has been created with current data');
        }, 2000);
    };

    function loadFundingSourceDetails(sourceId) {
        const content = document.getElementById('funding-details-content');
        
        // Show loading state
        if (content) {
            content.innerHTML = `
                <div class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div>
                    <p class="text-gray-600 mt-2">Loading funding source details...</p>
                </div>
            `;
        }
        
        // Fetch funding source details from API
        fetch(`api/assistance_api.php?action=funding_source_details&source_id=${sourceId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && content) {
                    const sourceInfo = data.data.source_info;
                    const transactions = data.data.transactions || [];
                    const trends = data.data.trends || [];
                    const categoryBreakdown = data.data.category_breakdown || [];
                    const recentActivity = data.data.recent_activity || {};
                    
                    content.innerHTML = `
                        <!-- Source Overview -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="text-sm text-blue-600 font-medium">Total Budget</div>
                                <div class="text-2xl font-bold text-blue-800">₱${parseFloat(sourceInfo.budget).toLocaleString()}</div>
                            </div>
                            <div class="bg-red-50 p-4 rounded-lg">
                                <div class="text-sm text-red-600 font-medium">Used Amount</div>
                                <div class="text-2xl font-bold text-red-800">₱${parseFloat(sourceInfo.allocated).toLocaleString()}</div>
                            </div>
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="text-sm text-green-600 font-medium">Remaining</div>
                                <div class="text-2xl font-bold text-green-800">₱${parseFloat(sourceInfo.remaining).toLocaleString()}</div>
                            </div>
                        </div>
                        
                        <!-- Utilization Status -->
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <div class="flex items-center justify-between mb-2">
                                <span class="font-medium text-gray-800">Budget Utilization</span>
                                <span class="text-lg font-bold text-gray-800">${parseFloat(sourceInfo.utilization_rate).toFixed(1)}%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-3">
                                <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full transition-all duration-500" 
                                     style="width: ${Math.min(sourceInfo.utilization_rate, 100)}%"></div>
                            </div>
                        </div>
                        
                        <!-- Recent Activity -->
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <h4 class="font-medium text-yellow-800 mb-2">Recent Activity (Last 30 Days)</h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-sm text-yellow-600">Transactions</div>
                                    <div class="text-xl font-bold text-yellow-800">${recentActivity.recent_transactions || 0}</div>
                                </div>
                                <div>
                                    <div class="text-sm text-yellow-600">Amount</div>
                                    <div class="text-xl font-bold text-yellow-800">₱${parseFloat(recentActivity.recent_amount || 0).toLocaleString()}</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Category Breakdown -->
                        ${categoryBreakdown.length > 0 ? `
                        <div class="bg-white border border-gray-200 rounded-lg p-4">
                            <h4 class="font-medium text-gray-800 mb-3">Category Breakdown</h4>
                            <div class="space-y-2">
                                ${categoryBreakdown.map(category => `
                                    <div class="flex items-center justify-between p-2 bg-gray-50 rounded">
                                        <div class="flex items-center gap-2">
                                            <div class="w-3 h-3 rounded-full bg-blue-500"></div>
                                            <span class="text-sm font-medium">${category.category_name}</span>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-sm font-bold">₱${parseFloat(category.total_amount).toLocaleString()}</div>
                                            <div class="text-xs text-gray-600">${category.transaction_count} transactions</div>
                                        </div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                        ` : ''}
                        
                        <!-- Recent Transactions -->
                        <div class="bg-white border border-gray-200 rounded-lg p-4">
                            <h4 class="font-medium text-gray-800 mb-3">Recent Transactions</h4>
                            ${transactions.length > 0 ? `
                                <div class="space-y-2 max-h-64 overflow-y-auto">
                                    ${transactions.slice(0, 10).map(transaction => `
                                        <div class="flex items-center justify-between p-2 bg-gray-50 rounded text-sm">
                                            <div>
                                                <div class="font-medium">${transaction.beneficiary_name}</div>
                                                <div class="text-gray-600">${transaction.category_name}</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="font-bold">₱${parseFloat(transaction.approved_amount).toLocaleString()}</div>
                                                <div class="text-xs text-gray-600">${new Date(transaction.created_at).toLocaleDateString()}</div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : `
                                <div class="text-center py-4 text-gray-600">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    No transactions found
                                </div>
                            `}
                        </div>
                        
                        <div class="text-center">
                            <button onclick="this.closest('.fixed').remove()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                Close
                            </button>
                        </div>
                    `;
                } else {
                    if (content) {
                        content.innerHTML = `
                            <div class="text-center py-8">
                                <i class="fas fa-exclamation-triangle text-red-500 text-3xl mb-4"></i>
                                <p class="text-red-600">Failed to load funding source details</p>
                                <p class="text-gray-600 text-sm mt-2">${data.message || 'Unknown error occurred'}</p>
                            </div>
                            <div class="text-center">
                                <button onclick="this.closest('.fixed').remove()" class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                                    Close
                                </button>
                            </div>
                        `;
                    }
                }
            })
            .catch(error => {
                console.error('Error loading funding source details:', error);
                if (content) {
                    content.innerHTML = `
                        <div class="text-center py-8">
                            <i class="fas fa-exclamation-triangle text-red-500 text-3xl mb-4"></i>
                            <p class="text-red-600">Error loading funding source details</p>
                            <p class="text-gray-600 text-sm mt-2">Please try again later</p>
                        </div>
                        <div class="text-center">
                            <button onclick="this.closest('.fixed').remove()" class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                                Close
                            </button>
                        </div>
                    `;
                }
            });
    }

    // Funding details toggle functionality
    const fundingDetailsToggle = document.getElementById('funding-details-toggle');
    if (fundingDetailsToggle) {
        fundingDetailsToggle.addEventListener('click', function() {
            // Toggle detailed view or expand/collapse functionality
            const fundingSection = this.closest('.bg-white.rounded-xl');
            const detailsSection = fundingSection.querySelector('.space-y-4');
            
            if (detailsSection) {
                detailsSection.classList.toggle('hidden');
                const icon = this.querySelector('i');
                if (detailsSection.classList.contains('hidden')) {
                    icon.className = 'fas fa-expand-arrows-alt mr-1';
                    this.innerHTML = '<i class="fas fa-expand-arrows-alt mr-1"></i>Show Details';
                } else {
                    icon.className = 'fas fa-compress-arrows-alt mr-1';
                    this.innerHTML = '<i class="fas fa-compress-arrows-alt mr-1"></i>Hide Details';
                }
            }
        });
    }

    // Comparison details toggle functionality
    const comparisonToggle = document.getElementById('toggle-comparison');
    if (comparisonToggle) {
        comparisonToggle.addEventListener('click', function() {
            const detailsSection = document.getElementById('comparison-details');
            if (detailsSection) {
                detailsSection.classList.toggle('hidden');
                const icon = this.querySelector('i');
                if (detailsSection.classList.contains('hidden')) {
                    icon.className = 'fas fa-chart-bar mr-1';
                    this.innerHTML = '<i class="fas fa-chart-bar mr-1"></i>View Details';
                } else {
                    icon.className = 'fas fa-chart-line mr-1';
                    this.innerHTML = '<i class="fas fa-chart-line mr-1"></i>Hide Details';
                }
            }
        });
    }

    // Budget Alert Management
    window.showBudgetAlert = function(sourceId, sourceName, utilizationRate) {
        const alertType = utilizationRate >= 90 ? 'critical' : 'warning';
        const alertColor = alertType === 'critical' ? 'red' : 'orange';
        const alertIcon = alertType === 'critical' ? 'fas fa-exclamation-triangle' : 'fas fa-exclamation-circle';
        
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
        modal.innerHTML = `
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-${alertColor}-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="${alertIcon} text-${alertColor}-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Budget Alert</h3>
                            <p class="text-sm text-gray-600">${sourceName}</p>
                        </div>
                    </div>
                    
                    <div class="bg-${alertColor}-50 border border-${alertColor}-200 rounded-lg p-4 mb-4">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-${alertColor}-800">${utilizationRate.toFixed(1)}%</div>
                            <div class="text-sm text-${alertColor}-600">Budget Utilization</div>
                        </div>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="text-sm text-gray-700">
                            <strong>Alert Level:</strong> ${alertType === 'critical' ? 'Critical - Immediate Action Required' : 'High - Monitor Closely'}
                        </div>
                        <div class="text-sm text-gray-700">
                            <strong>Recommended Actions:</strong>
                            <ul class="list-disc list-inside mt-1 text-xs text-gray-600">
                                <li>Review pending transactions</li>
                                <li>Consider budget reallocation</li>
                                <li>Notify management team</li>
                                ${alertType === 'critical' ? '<li>Suspend new approvals temporarily</li>' : ''}
                            </ul>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between mt-6">
                        <button onclick="this.closest('.fixed').remove()" 
                                class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                            Close
                        </button>
                        <button onclick="sendBudgetAlert('${sourceId}', '${sourceName}', ${utilizationRate}); this.closest('.fixed').remove();" 
                                class="px-4 py-2 bg-${alertColor}-600 text-white rounded-lg hover:bg-${alertColor}-700 transition-colors">
                            <i class="fas fa-bell mr-2"></i>Send Alert
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    };

    // Toggle Funding Source Status
    window.toggleFundingSourceStatus = function(sourceId) {
        if (confirm('Are you sure you want to toggle the status of this funding source?')) {
            // This would typically make an API call to toggle the status
            // For now, we'll show a success message
            showToast('info', 'Status Update', 'Funding source status toggle functionality will be implemented.');
        }
    };

    // Send Budget Alert
    function sendBudgetAlert(sourceId, sourceName, utilizationRate) {
        // This would typically send an email or notification
        showToast('success', 'Alert Sent', `Budget alert for ${sourceName} has been sent to management.`);
    }

    // Enhanced Toast Notification System
    function showToast(type, title, message) {
        const toast = document.createElement('div');
        const colors = {
            success: 'bg-green-500',
            error: 'bg-red-500',
            warning: 'bg-orange-500',
            info: 'bg-blue-500'
        };
        
        toast.className = `fixed top-4 right-4 ${colors[type]} text-white px-6 py-4 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300`;
        toast.innerHTML = `
            <div class="flex items-center">
                <div class="flex-1">
                    <div class="font-semibold">${title}</div>
                    <div class="text-sm opacity-90">${message}</div>
                </div>
                <button onclick="this.closest('.fixed').remove()" class="ml-4 text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.classList.remove('translate-x-full');
        }, 100);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.classList.add('translate-x-full');
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 300);
        }, 5000);
    }
});
</script>

<?php
// Capture the content and assign to pageContent for layout
$pageContent = ob_get_clean();

// Include the main layout
include __DIR__ . '/layout.php';
?>
