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
$monthlyTrends = $reportsData['monthly_trends'] ?? [];
$topBeneficiaries = $reportsData['top_beneficiaries'] ?? [];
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
    
    <!-- Key Metrics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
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

      <!-- Pending Requests -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Pending Requests</p>
            <p class="text-3xl font-bold text-orange-600"><?php echo number_format($summary['pending_requests'] ?? 0); ?></p>
            <p class="text-sm text-slate-500 mt-1">Awaiting approval</p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-orange-100 text-orange-600 grid place-items-center">
            <i class="fas fa-clock text-xl"></i>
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
      
      <!-- Category Performance Table -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Category Performance</h3>
          <span class="text-sm text-slate-500"><?php echo count($categoryTotals); ?> categories</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b border-slate-200">
                <th class="text-left py-3 px-4 font-medium text-slate-600">Category</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Requests</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Amount</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Avg</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categoryTotals as $category): ?>
              <tr class="border-b border-slate-100 hover:bg-slate-50">
                <td class="py-3 px-4">
                  <div class="flex items-center gap-2">
                    <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                    <span class="font-medium text-slate-800"><?php echo htmlspecialchars($category['category_name']); ?></span>
                  </div>
                </td>
                <td class="py-3 px-4 text-right text-slate-600"><?php echo number_format($category['request_count']); ?></td>
                <td class="py-3 px-4 text-right font-semibold text-slate-800">₱<?php echo number_format($category['total_amount'], 2); ?></td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format($category['average_amount'], 2); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Funding Source Utilization -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Funding Sources</h3>
          <span class="text-sm text-slate-500"><?php echo count($fundingSourceTotals); ?> sources</span>
        </div>
        <div class="space-y-4">
          <?php foreach ($fundingSourceTotals as $source): ?>
          <div class="border border-slate-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <h4 class="font-medium text-slate-800"><?php echo htmlspecialchars($source['source_name']); ?></h4>
              <span class="text-sm font-semibold text-slate-600"><?php echo number_format($source['utilization_rate'], 1); ?>%</span>
            </div>
            <div class="w-full bg-slate-200 rounded-full h-2 mb-2">
              <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-2 rounded-full" style="width: <?php echo min($source['utilization_rate'], 100); ?>%"></div>
            </div>
            <div class="flex justify-between text-sm text-slate-600">
              <span>₱<?php echo number_format($source['used_amount'], 2); ?> used</span>
              <span>₱<?php echo number_format($source['remaining_budget'], 2); ?> remaining</span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Top Beneficiaries -->
    <?php if (!empty($topBeneficiaries)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 mb-8">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-semibold text-slate-800">Top Beneficiaries</h3>
        <span class="text-sm text-slate-500">Top 10 by amount</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b border-slate-200">
              <th class="text-left py-3 px-4 font-medium text-slate-600">Beneficiary</th>
              <th class="text-right py-3 px-4 font-medium text-slate-600">Requests</th>
              <th class="text-right py-3 px-4 font-medium text-slate-600">Total Amount</th>
              <th class="text-right py-3 px-4 font-medium text-slate-600">Last Request</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topBeneficiaries as $beneficiary): ?>
            <tr class="border-b border-slate-100 hover:bg-slate-50">
              <td class="py-3 px-4 font-medium text-slate-800"><?php echo htmlspecialchars($beneficiary['beneficiary_name']); ?></td>
              <td class="py-3 px-4 text-right text-slate-600"><?php echo number_format($beneficiary['request_count']); ?></td>
              <td class="py-3 px-4 text-right font-semibold text-slate-800">₱<?php echo number_format($beneficiary['total_amount'], 2); ?></td>
              <td class="py-3 px-4 text-right text-slate-600"><?php echo date('M j, Y', strtotime($beneficiary['last_request_date'])); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Daily Spending Chart -->
    <?php if (!empty($dailySpending)): ?>
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-lg font-semibold text-slate-800">Daily Spending Trend</h3>
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 rounded-full bg-indigo-500"></div>
          <span class="text-sm text-slate-600">Daily Amount</span>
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
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart');
    if (categoryCtx) {
        const categoryData = <?php echo json_encode($categoryTotals); ?>;
        new Chart(categoryCtx, {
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
        new Chart(trendsCtx, {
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

    // Daily Chart
    const dailyCtx = document.getElementById('dailyChart');
    if (dailyCtx) {
        const dailyData = <?php echo json_encode($dailySpending); ?>;
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: dailyData.map(item => {
                    const date = new Date(item.date);
                    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                }),
                datasets: [{
                    label: 'Daily Amount',
                    data: dailyData.map(item => item.total_amount),
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                    borderColor: '#3B82F6',
                    borderWidth: 1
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

    // Export functionality
    const exportPdfBtn = document.getElementById('export-pdf');
    const exportExcelBtn = document.getElementById('export-excel');
    const exportCsvBtn = document.getElementById('export-csv');

    if (exportPdfBtn) {
        exportPdfBtn.addEventListener('click', () => {
            const period = document.getElementById('report-period').value;
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;
            
            let url = 'reports.php?format=pdf&type=monthly';
            if (period === 'custom' && startDate && endDate) {
                url += `&start_date=${startDate}&end_date=${endDate}`;
            } else {
                url += `&period=${period}`;
            }
            
            window.open(url, '_blank');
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

    // Auto-refresh every 5 minutes
    setInterval(function() {
        const lastUpdated = document.getElementById('last-updated');
        if (lastUpdated) {
            lastUpdated.textContent = 'Updated: ' + new Date().toLocaleString();
        }
    }, 300000);
});
</script>

<?php
// Capture the content and assign to pageContent for layout
$pageContent = ob_get_clean();

// Include the main layout
include __DIR__ . '/layout.php';
?>
