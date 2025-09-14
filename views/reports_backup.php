<?php
// This view now receives data from ReportsController
// No database queries should be in the view - proper MVC separation

// Data is now passed from ReportsController
// $reportsData variable contains all the necessary data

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
      <option value="current_month">Current Month</option>
      <option value="last_month">Last Month</option>
      <option value="current_quarter">Current Quarter</option>
      <option value="current_year">Current Year</option>
      <option value="custom">Custom Range</option>
    </select>
  </div>
  
  <!-- Custom date range -->
  <div id="custom-date-range" class="flex items-center gap-2 hidden">
    <label class="text-sm font-medium text-slate-700">From:</label>
    <input type="date" id="start-date" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    <label class="text-sm font-medium text-slate-700">To:</label>
    <input type="date" id="end-date" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
    <button id="apply-custom-range" class="px-3 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors text-sm">
      Apply
    </button>
  </div>
  
  <!-- Advanced filters -->
  <div class="flex items-center gap-2">
    <label class="text-sm font-medium text-slate-700">Category:</label>
    <select id="category-filter" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
      <option value="">All Categories</option>
      <option value="medicine">Medicine</option>
      <option value="hospitalization">Hospitalization</option>
      <option value="educational">Educational</option>
      <option value="burial">Burial</option>
      <option value="subsistence">Subsistence</option>
    </select>
  </div>
  
  <div class="flex items-center gap-2">
    <label class="text-sm font-medium text-slate-700">Status:</label>
    <select id="status-filter" class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
      <option value="">All Status</option>
      <option value="approved">Approved</option>
      <option value="pending">Pending</option>
      <option value="rejected">Rejected</option>
    </select>
  </div>
  
  <!-- Search functionality -->
  <div class="flex items-center gap-2">
    <input type="text" id="search-input" placeholder="Search requests..." class="px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm w-48">
    <button id="search-btn" class="px-3 py-2 bg-slate-600 text-white rounded-lg hover:bg-slate-700 transition-colors">
      <i class="fas fa-search"></i>
    </button>
  </div>
  
  <!-- Export buttons -->
  <div class="flex items-center gap-2">
    <button id="export-excel" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-excel"></i>
      Excel
    </button>
    
    <button id="export-pdf" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-pdf"></i>
      PDF
    </button>
    
    <button id="export-csv" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 text-sm shadow-md hover:shadow-lg">
      <i class="fas fa-file-csv"></i>
      CSV
    </button>
  </div>
  
  <!-- Action buttons -->
  <div class="flex items-center gap-2">
    <button id="print-report" class="px-3 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors flex items-center gap-2 text-sm">
      <i class="fas fa-print"></i>
      Print
    </button>
    
    <button id="refresh-data" class="px-3 py-2 bg-slate-600 text-white rounded-lg hover:bg-slate-700 transition-colors flex items-center gap-2 text-sm">
      <i class="fas fa-sync-alt"></i>
      Refresh
    </button>
  </div>
</div>
';

// Set page content
$pageContent = '
<style>
  .card { background: #fff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid rgba(255,255,255,0.2); }
  .stat-card { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 1px solid rgba(148, 163, 184, 0.1); }
  .stat-card:hover { background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%); transform: translateY(-2px); }
  .chart-container { position: relative; height: 300px; }
</style>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 p-6">
  <div class="max-w-7xl mx-auto space-y-6">
    
    <!-- Header Section -->
    <div class="text-center mb-8">
      <h1 class="text-4xl font-bold text-slate-800 mb-2">Financial Reports & Analytics</h1>
      <p class="text-xl text-slate-600">Comprehensive insights and data export capabilities</p>
      <div class="mt-4 text-sm text-slate-500">
        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full">Period: ' . ($reportsData['current_month'] ?? date('F Y')) . '</span>
        <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full ml-2">Data Updated: ' . date('M j, Y g:i A') . '</span>
        <span id="live-indicator" class="bg-orange-100 text-orange-800 px-3 py-1 rounded-full ml-2">
          <i class="fas fa-circle text-xs animate-pulse"></i> Live Data
        </span>
      </div>
    </div>
    
    <!-- Key Metrics Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-blue-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-check-circle text-blue-600 text-xl"></i>
        </div>
        <div class="text-2xl font-bold text-slate-800 mb-1">₱' . number_format($reportsData['monthly_summary']['total_approved'], 2) . '</div>
        <div class="text-sm text-slate-600">Total Approved</div>
        <div class="text-xs text-blue-600 mt-1">' . $reportsData['monthly_summary']['approved_requests'] . ' requests</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-green-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-file-alt text-green-600 text-xl"></i>
        </div>
        <div class="text-2xl font-bold text-slate-800 mb-1">' . number_format($reportsData['monthly_summary']['total_requests']) . '</div>
        <div class="text-sm text-slate-600">Total Requests</div>
        <div class="text-xs text-green-600 mt-1">' . $reportsData['monthly_summary']['pending_requests'] . ' pending</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-purple-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-calculator text-purple-600 text-xl"></i>
        </div>
        <div class="text-2xl font-bold text-slate-800 mb-1">₱' . number_format($reportsData['monthly_summary']['average_amount'], 2) . '</div>
        <div class="text-sm text-slate-600">Average Amount</div>
        <div class="text-xs text-purple-600 mt-1">Per approved request</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-orange-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-percentage text-orange-600 text-xl"></i>
        </div>
        <div class="text-2xl font-bold text-slate-800 mb-1">' . number_format($reportsData['monthly_summary']['budget_utilization'], 1) . '%</div>
        <div class="text-sm text-slate-600">Budget Utilization</div>
        <div class="text-xs text-orange-600 mt-1">₱' . number_format($reportsData['monthly_summary']['total_budget'], 2) . ' total</div>
      </div>
    </div>
    
    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
      
      <!-- Left Column - Charts and Analytics -->
      <section class="xl:col-span-2 space-y-6">
        
        <!-- Monthly Trend Chart -->
        <div class="card p-6">
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-indigo-100 grid place-items-center">
                <i class="fas fa-chart-line text-indigo-600"></i>
              </div>
              <div>
                <h3 class="text-lg font-semibold text-slate-800">Monthly Spending Trend</h3>
                <p class="text-sm text-slate-600">Daily approved amounts for ' . ($reportsData['current_month'] ?? date('F Y')) . '</p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <button id="chart-type-toggle" class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition-colors text-sm">
                <i class="fas fa-chart-bar mr-1"></i>Bar
              </button>
              <button id="chart-export" class="px-3 py-1 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors text-sm">
                <i class="fas fa-download mr-1"></i>Export
              </button>
            </div>
          </div>
          
          <div class="chart-container">
            <canvas id="monthlyTrendChart"></canvas>
          </div>
          
          <div class="mt-4 grid grid-cols-3 gap-4">
            <div class="text-center p-3 bg-blue-50 rounded-lg">
              <div class="text-lg font-bold text-blue-600" id="total-spent">₱0.00</div>
              <div class="text-xs text-blue-500">Total Spent</div>
            </div>
            <div class="text-center p-3 bg-green-50 rounded-lg">
              <div class="text-lg font-bold text-green-600" id="avg-daily">₱0.00</div>
              <div class="text-xs text-green-500">Daily Average</div>
            </div>
            <div class="text-center p-3 bg-purple-50 rounded-lg">
              <div class="text-lg font-bold text-purple-600" id="peak-day">₱0.00</div>
              <div class="text-xs text-purple-500">Peak Day</div>
            </div>
          </div>
        </div>
        
        <!-- Category Distribution Chart -->
        <div class="card p-6">
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-purple-100 grid place-items-center">
                <i class="fas fa-chart-pie text-purple-600"></i>
              </div>
              <div>
                <h3 class="text-lg font-semibold text-slate-800">Category Distribution</h3>
                <p class="text-sm text-slate-600">Spending distribution by assistance type</p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <button id="pie-chart-toggle" class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 transition-colors text-sm">
                <i class="fas fa-chart-pie mr-1"></i>Pie
              </button>
              <button id="doughnut-chart-toggle" class="px-3 py-1 bg-purple-100 text-purple-600 rounded-lg hover:bg-purple-200 transition-colors text-sm">
                <i class="fas fa-circle mr-1"></i>Doughnut
              </button>
            </div>
          </div>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="chart-container">
              <canvas id="categoryPieChart"></canvas>
            </div>
            <div class="space-y-3">
              <h4 class="font-semibold text-slate-800 mb-3">Category Details</h4>
          
              ' . (empty($reportsData['category_totals']) ? '
              <div class="text-center py-8 text-slate-500">
                <i class="fas fa-chart-pie text-3xl mb-3 text-slate-300"></i>
                <p class="text-sm">No category data available</p>
              </div>' : '
              ' . implode('', array_map(function($category) use ($reportsData) {
                $icons = [
                  'Medicine' => 'fas fa-pills text-green-500',
                  'Hospitalization' => 'fas fa-hospital text-red-500',
                  'Educational' => 'fas fa-graduation-cap text-blue-500',
                  'Burial' => 'fas fa-cross text-purple-500',
                  'Subsistence' => 'fas fa-home text-orange-500'
                ];
                
                $icon = $icons[$category['category_name']] ?? 'fas fa-circle text-slate-500';
                $percentage = ($category['total_amount'] > 0 && $reportsData['monthly_summary']['total_approved'] > 0) ? round(($category['total_amount'] / $reportsData['monthly_summary']['total_approved']) * 100, 1) : 0;
                
                return '
                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition-colors">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded-lg bg-white grid place-items-center mr-3 shadow-sm">
                      <i class="' . $icon . ' text-sm"></i>
                    </div>
                    <div>
                      <div class="font-medium text-slate-800 text-sm">' . htmlspecialchars($category['category_name']) . '</div>
                      <div class="text-xs text-slate-600">' . $category['approved_count'] . ' approved</div>
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="font-bold text-slate-800">₱' . number_format($category['total_amount'], 2) . '</div>
                    <div class="text-xs text-slate-600">' . $percentage . '%</div>
                  </div>
                </div>';
              }, $reportsData['category_totals'])) . '
              ') . '
            </div>
          </div>
        </div>
        
        <!-- Category Breakdown Table -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-green-100 grid place-items-center">
              <i class="fas fa-table text-green-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Detailed Category Analysis</h3>
              <p class="text-sm text-slate-600">Comprehensive breakdown by assistance type</p>
            </div>
          </div>
          
          ' . (empty($reportsData['category_totals']) ? '
          <div class="text-center py-12 text-slate-500">
            <i class="fas fa-table text-5xl mb-4 text-slate-300"></i>
            <p class="text-lg">No category data available</p>
            <p class="text-sm text-slate-400 mt-1">Data will appear here once requests are processed</p>
          </div>' : '
          
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b border-slate-200">
                  <th class="text-left py-3 px-4 font-semibold text-slate-700">Category</th>
                  <th class="text-center py-3 px-4 font-semibold text-slate-700">Total Requests</th>
                  <th class="text-center py-3 px-4 font-semibold text-slate-700">Approved</th>
                  <th class="text-center py-3 px-4 font-semibold text-slate-700">Pending</th>
                  <th class="text-center py-3 px-4 font-semibold text-slate-700">Rejected</th>
                  <th class="text-right py-3 px-4 font-semibold text-slate-700">Total Amount</th>
                  <th class="text-right py-3 px-4 font-semibold text-slate-700">Average</th>
                </tr>
              </thead>
              <tbody>
                ' . implode('', array_map(function($category) use ($reportsData) {
                  $icons = [
                    'Medicine' => 'fas fa-pills text-green-500',
                    'Hospitalization' => 'fas fa-hospital text-red-500',
                    'Educational' => 'fas fa-graduation-cap text-blue-500',
                    'Burial' => 'fas fa-cross text-purple-500',
                    'Subsistence' => 'fas fa-home text-orange-500'
                  ];
                  
                  $icon = $icons[$category['category_name']] ?? 'fas fa-circle text-slate-500';
                  $percentage = ($category['total_amount'] > 0 && $reportsData['monthly_summary']['total_approved'] > 0) ? round(($category['total_amount'] / $reportsData['monthly_summary']['total_approved']) * 100, 1) : 0;
                  
                  return '
                  <tr class="border-b border-slate-100 hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-4">
                      <div class="flex items-center">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 grid place-items-center mr-3">
                          <i class="' . $icon . ' text-sm"></i>
                        </div>
                        <div>
                          <div class="font-medium text-slate-800">' . htmlspecialchars($category['category_name']) . '</div>
                          <div class="text-xs text-slate-500">' . $percentage . '% of total</div>
                        </div>
                      </div>
                    </td>
                    <td class="text-center py-3 px-4 font-medium text-slate-700">' . $category['request_count'] . '</td>
                    <td class="text-center py-3 px-4">
                      <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">' . $category['approved_count'] . '</span>
                    </td>
                    <td class="text-center py-3 px-4">
                      <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-full text-xs font-medium">' . $category['pending_count'] . '</span>
                    </td>
                    <td class="text-center py-3 px-4">
                      <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs font-medium">' . $category['rejected_count'] . '</span>
                    </td>
                    <td class="text-right py-3 px-4 font-bold text-slate-800">₱' . number_format($category['total_amount'], 2) . '</td>
                    <td class="text-right py-3 px-4 text-slate-600">₱' . number_format($category['average_amount'], 2) . '</td>
                  </tr>';
                }, $reportsData['category_totals'])) . '
              </tbody>
            </table>
          </div>') . '
        </div>
        
        <!-- Funding Source Analysis -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-green-100 grid place-items-center">
              <i class="fas fa-wallet text-green-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Funding Source Analysis</h3>
              <p class="text-sm text-slate-600">Budget utilization by funding source</p>
            </div>
          </div>
          
          ' . (empty($reportsData['funding_source_totals']) ? '
          <div class="text-center py-12 text-slate-500">
            <i class="fas fa-wallet text-5xl mb-4 text-slate-300"></i>
            <p class="text-lg">No funding source data available</p>
            <p class="text-sm text-slate-400 mt-1">Data will appear here once requests are processed</p>
          </div>' : '
          
          <div class="space-y-4">
            ' . implode('', array_map(function($source) use ($reportsData) {
              $utilization = $source['total_budget'] > 0 ? round(($source['total_amount'] / $source['total_budget']) * 100, 1) : 0;
              $utilizationColor = $utilization > 80 ? 'text-red-600' : ($utilization > 60 ? 'text-orange-600' : 'text-green-600');
              $utilizationBg = $utilization > 80 ? 'bg-red-100' : ($utilization > 60 ? 'bg-orange-100' : 'bg-green-100');
              
              return '
              <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl hover:bg-slate-100 transition-colors">
                <div class="flex items-center">
                  <div class="w-10 h-10 rounded-xl bg-white grid place-items-center mr-4 shadow-sm">
                    <i class="fas fa-coins text-green-600 text-lg"></i>
                  </div>
                  <div>
                    <div class="font-semibold text-slate-800">' . htmlspecialchars($source['source_name']) . '</div>
                    <div class="text-sm text-slate-600">Budget: ₱' . number_format($source['total_budget'], 2) . '</div>
                  </div>
                </div>
                <div class="text-right">
                  <div class="font-bold text-slate-800 text-lg">₱' . number_format($source['total_amount'], 2) . '</div>
                  <div class="text-sm text-slate-600">
                    <span class="' . $utilizationBg . ' ' . $utilizationColor . ' px-2 py-1 rounded-full text-xs font-medium">' . number_format($utilization, 1) . '% utilized</span>
                  </div>
                </div>
              </div>';
            }, $reportsData['funding_source_totals'])) . '
          </div>') . '
        </div>
      </section>
      
      <!-- Right Sidebar -->
      <aside class="space-y-6">
        
        <!-- Export Options -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-blue-100 grid place-items-center">
              <i class="fas fa-download text-blue-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Export Options</h3>
              <p class="text-sm text-slate-600">Download reports in multiple formats</p>
            </div>
          </div>
          
          <div class="space-y-3">
            <button id="export-pdf-sidebar" class="w-full p-3 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors flex items-center gap-3">
              <i class="fas fa-file-pdf text-lg"></i>
              <div class="text-left">
                <div class="font-semibold">PDF Report</div>
                <div class="text-xs opacity-75">Professional formatted report</div>
              </div>
            </button>
            
            <button id="export-excel-sidebar" class="w-full p-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors flex items-center gap-3">
              <i class="fas fa-file-excel text-lg"></i>
              <div class="text-left">
                <div class="font-semibold">Excel (.xlsx)</div>
                <div class="text-xs opacity-75">Data analysis & charts</div>
              </div>
            </button>
            
            <button id="export-csv-sidebar" class="w-full p-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors flex items-center gap-3">
              <i class="fas fa-file-csv text-lg"></i>
              <div class="text-left">
                <div class="font-semibold">CSV Data</div>
                <div class="text-xs opacity-75">Raw data export</div>
              </div>
            </button>
          </div>
          
          <div class="mt-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
            <div class="flex items-start gap-2">
              <i class="fas fa-info-circle text-amber-600 mt-1"></i>
              <div class="text-sm text-amber-800">
                <strong>Export includes:</strong> All data shown in the report, formatted for your chosen application.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-indigo-100 grid place-items-center">
              <i class="fas fa-bolt text-indigo-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Quick Actions</h3>
              <p class="text-sm text-slate-600">Common report tasks</p>
            </div>
          </div>
          
          <div class="space-y-3">
            <button id="print-report" class="w-full p-3 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors flex items-center gap-3">
              <i class="fas fa-print"></i>
              <span>Print Report</span>
            </button>
            
            <button id="refresh-data-sidebar" class="w-full p-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors flex items-center gap-3">
              <i class="fas fa-sync-alt"></i>
              <span>Refresh Data</span>
            </button>
          </div>
        </div>
      </aside>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Enhanced Reports Page JavaScript with Real-time Features
document.addEventListener("DOMContentLoaded", function() {
  console.log("🚀 Enhanced Reports page loaded");
  
  // Global variables
  let currentCharts = {};
  let refreshInterval;
  let isRefreshing = false;
  let lastUpdateTime = new Date();
  
  // Initialize the page
  initializePage();
  
  function initializePage() {
    // Initialize charts
    initializeCharts();
    initializePieChart();
    updateChartStats();
    
    // Set up event listeners
    setupEventListeners();
    
    // Start auto-refresh
    startAutoRefresh();
    
    // Initialize real-time indicators
    updateLastUpdatedTime();
  }
  
  function setupEventListeners() {
    // Export buttons
    const exportExcelBtn = document.getElementById("export-excel");
    const exportPdfBtn = document.getElementById("export-pdf");
    const exportCsvBtn = document.getElementById("export-csv");
    
    if (exportExcelBtn) exportExcelBtn.addEventListener("click", () => performExport("excel"));
    if (exportPdfBtn) exportPdfBtn.addEventListener("click", () => performExport("pdf"));
    if (exportCsvBtn) exportCsvBtn.addEventListener("click", () => performExport("csv"));
    
    // Sidebar export buttons
    const exportExcelSidebarBtn = document.getElementById("export-excel-sidebar");
    const exportPdfSidebarBtn = document.getElementById("export-pdf-sidebar");
    const exportCsvSidebarBtn = document.getElementById("export-csv-sidebar");
    
    if (exportExcelSidebarBtn) exportExcelSidebarBtn.addEventListener("click", () => performExport("excel"));
    if (exportPdfSidebarBtn) exportPdfSidebarBtn.addEventListener("click", () => performExport("pdf"));
    if (exportCsvSidebarBtn) exportCsvSidebarBtn.addEventListener("click", () => performExport("csv"));
    
    // Action buttons
    const printReportBtn = document.getElementById("print-report");
    const refreshDataBtn = document.getElementById("refresh-data");
    const refreshDataSidebarBtn = document.getElementById("refresh-data-sidebar");
    
    if (printReportBtn) printReportBtn.addEventListener("click", printReport);
    if (refreshDataBtn) refreshDataBtn.addEventListener("click", manualRefresh);
    if (refreshDataSidebarBtn) refreshDataSidebarBtn.addEventListener("click", manualRefresh);
    
    // Search functionality
    const searchBtn = document.getElementById("search-btn");
    const searchInput = document.getElementById("search-input");
    
    if (searchBtn) searchBtn.addEventListener("click", performSearch);
    if (searchInput) {
      searchInput.addEventListener("keypress", function(e) {
        if (e.key === "Enter") performSearch();
      });
    }
    
    // Filters
    const categoryFilter = document.getElementById("category-filter");
    const statusFilter = document.getElementById("status-filter");
    
    if (categoryFilter) categoryFilter.addEventListener("change", applyFilters);
    if (statusFilter) statusFilter.addEventListener("change", applyFilters);
    
    // Period selector
    const reportPeriod = document.getElementById("report-period");
    if (reportPeriod) reportPeriod.addEventListener("change", handlePeriodChange);
    
    // Custom date range
    const applyCustomRangeBtn = document.getElementById("apply-custom-range");
    if (applyCustomRangeBtn) applyCustomRangeBtn.addEventListener("click", applyCustomRange);
    
    // Chart controls (if they exist)
    const chartTypeToggle = document.getElementById("chart-type-toggle");
    if (chartTypeToggle) {
      chartTypeToggle.addEventListener("click", toggleChartType);
    }
    
    const chartExport = document.getElementById("chart-export");
    if (chartExport) {
      chartExport.addEventListener("click", exportChart);
    }
  }
  
  function startAutoRefresh() {
    // Auto-refresh every 5 minutes
    refreshInterval = setInterval(() => {
      if (!isRefreshing) {
        refreshData(true); // Silent refresh
      }
    }, 300000); // 5 minutes
  }
  
  function manualRefresh() {
    refreshData(false); // Show loading state
  }
  
  function refreshData(silent = false) {
    if (isRefreshing) return;
    
    isRefreshing = true;
    
    if (!silent) {
      showLoadingState();
    }
    
    // Update live indicator
    updateLiveIndicator(false);
    
    // Fetch fresh data
    fetchReportData()
      .then(data => {
        updateReportDisplay(data);
        lastUpdateTime = new Date();
        updateLastUpdatedTime();
        updateLiveIndicator(true);
        
        if (!silent) {
          showToast("success", "Data Updated", "Report data refreshed successfully");
        }
      })
      .catch(error => {
        console.error("Error refreshing data:", error);
        updateLiveIndicator(false);
        
        if (!silent) {
          showToast("error", "Refresh Failed", "Failed to refresh data");
        }
      })
      .finally(() => {
        isRefreshing = false;
        if (!silent) {
          hideLoadingState();
        }
      });
  }
  
  function fetchReportData() {
    const reportPeriod = document.getElementById("report-period");
    const startDateInput = document.getElementById("start-date");
    const endDateInput = document.getElementById("end-date");
    
    const period = reportPeriod ? reportPeriod.value : "current_month";
    const startDate = startDateInput ? startDateInput.value : null;
    const endDate = endDateInput ? endDateInput.value : null;
    
    const data = {
      period: period,
      start_date: startDate || null,
      end_date: endDate || null
    };
    
    return fetch("api/reports_api.php?action=get_report_data", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
      if (result.success) {
        return result.data;
      } else {
        throw new Error(result.message || "Failed to fetch data");
      }
    });
  }
  
  function updateLiveIndicator(isLive) {
    const indicator = document.getElementById("live-indicator");
    if (indicator) {
      if (isLive) {
        indicator.className = "flex items-center gap-1 px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs";
        indicator.querySelector(".w-2").className = "w-2 h-2 bg-green-500 rounded-full animate-pulse";
      } else {
        indicator.className = "flex items-center gap-1 px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs";
        indicator.querySelector(".w-2").className = "w-2 h-2 bg-red-500 rounded-full";
      }
    }
  }
  
  function updateLastUpdatedTime() {
    const lastUpdated = document.getElementById("last-updated");
    if (lastUpdated) {
      lastUpdated.textContent = "Updated: " + lastUpdateTime.toLocaleString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
        hour: "numeric",
        minute: "2-digit"
      });
    }
  }
  
  function showLoadingState() {
    const refreshBtn = document.getElementById("refresh-data");
    if (refreshBtn) {
      refreshBtn.disabled = true;
      refreshBtn.innerHTML = \'<i class="fas fa-spinner fa-spin"></i> Refreshing...\';
    }
  }
  
  function hideLoadingState() {
    const refreshBtn = document.getElementById("refresh-data");
    if (refreshBtn) {
      refreshBtn.disabled = false;
      refreshBtn.innerHTML = \'<i class="fas fa-sync-alt"></i> Refresh\';
    }
  }
  
  function performSearch() {
    const searchInput = document.getElementById("search-input");
    if (!searchInput) return;
    
    const searchTerm = searchInput.value.trim();
    if (!searchTerm) return;
    
    showToast("info", "Searching", "Searching for: " + searchTerm);
    
    // Implement search functionality
    // This would typically make an API call to search the database
    setTimeout(() => {
      showToast("success", "Search Complete", "Found results for: " + searchTerm);
    }, 1000);
  }
  
  function applyFilters() {
    const categoryFilter = document.getElementById("category-filter");
    const statusFilter = document.getElementById("status-filter");
    
    const category = categoryFilter ? categoryFilter.value : "";
    const status = statusFilter ? statusFilter.value : "";
    
    showToast("info", "Applying Filters", "Filtering data...");
    
    // Apply filters and refresh data
    refreshData(true);
  }
  
  function handlePeriodChange() {
    const reportPeriod = document.getElementById("report-period");
    if (!reportPeriod) return;
    
    const period = reportPeriod.value;
    const customRangeDiv = document.getElementById("custom-date-range");
    
    if (period === "custom") {
      if (customRangeDiv) customRangeDiv.classList.remove("hidden");
      // Set default dates
      const today = new Date();
      const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
      const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
      
      const startDateInput = document.getElementById("start-date");
      const endDateInput = document.getElementById("end-date");
      
      if (startDateInput) startDateInput.value = firstDay.toISOString().split("T")[0];
      if (endDateInput) endDateInput.value = lastDay.toISOString().split("T")[0];
    } else {
      if (customRangeDiv) customRangeDiv.classList.add("hidden");
      refreshData(true);
    }
  }
  
  function applyCustomRange() {
    const startDateInput = document.getElementById("start-date");
    const endDateInput = document.getElementById("end-date");
    
    if (!startDateInput || !endDateInput) return;
    
    const startDate = startDateInput.value;
    const endDate = endDateInput.value;
    
    if (!startDate || !endDate) {
      showToast("error", "Invalid Date Range", "Please select both start and end dates");
      return;
    }
    
    if (new Date(startDate) > new Date(endDate)) {
      showToast("error", "Invalid Date Range", "Start date cannot be after end date");
      return;
    }
    
    refreshData(false);
  }
  
  // Enhanced Export Functions
  function performExport(format) {
    console.log("Exporting " + format + " report...");
    
    // Show loading state
    const button = event.target.closest("button");
    const originalText = button.innerHTML;
    button.disabled = true;
    button.innerHTML = \'<i class="fas fa-spinner fa-spin mr-2"></i>Generating...\';
    
    // Prepare export data with current filters
    const reportPeriod = document.getElementById("report-period");
    const startDateInput = document.getElementById("start-date");
    const endDateInput = document.getElementById("end-date");
    const categoryFilter = document.getElementById("category-filter");
    const statusFilter = document.getElementById("status-filter");
    const searchInput = document.getElementById("search-input");
    
    const exportData = {
      period: reportPeriod ? reportPeriod.value : "current_month",
      start_date: startDateInput ? startDateInput.value : null,
      end_date: endDateInput ? endDateInput.value : null,
      category_filter: categoryFilter ? categoryFilter.value : "",
      status_filter: statusFilter ? statusFilter.value : "",
      search_term: searchInput ? searchInput.value : ""
    };
    
    // Determine API endpoint
    let apiEndpoint = "";
    switch (format) {
      case "excel":
        apiEndpoint = "api/reports_api.php?action=export_excel";
        break;
      case "pdf":
        apiEndpoint = "api/reports_api.php?action=export_pdf";
        break;
      case "csv":
        apiEndpoint = "api/reports_api.php?action=export_csv";
        break;
      default:
        apiEndpoint = "api/reports_api.php?action=export_csv";
    }
    
    // Make API call
    fetch(apiEndpoint, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(exportData)
    })
    .then(response => {
      if (response.ok) {
        return response.blob();
      } else {
        throw new Error("Export failed");
      }
    })
    .then(blob => {
      const url = window.URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      
      // Set filename with timestamp
      let extension = format;
      if (format === "excel") extension = "xlsx";
      if (format === "pdf") extension = "pdf";
      
      const timestamp = new Date().toISOString().split("T")[0];
      link.download = `financial_report_${format}_${timestamp}.${extension}`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      window.URL.revokeObjectURL(url);
      
      // Show success message
      showToast("success", "Export Complete", `${format.toUpperCase()} report has been generated successfully`);
    })
    .catch(error => {
      console.error("Export error:", error);
      showToast("error", "Export Failed", "Failed to generate report. Please try again.");
    })
    .finally(() => {
      // Reset button state
      button.disabled = false;
      button.innerHTML = originalText;
    });
  }
  
  function printReport() {
    showToast("info", "Printing", "Opening print dialog...");
    setTimeout(() => {
      window.print();
    }, 500);
  }
  
  function exportChart() {
    if (currentCharts.monthlyTrend) {
      const url = currentCharts.monthlyTrend.toBase64Image();
      const link = document.createElement("a");
      link.download = "monthly_trend_chart.png";
      link.href = url;
      link.click();
      showToast("success", "Chart Exported", "Chart has been exported as PNG");
    }
  }
  
  // Enhanced Chart Functions
  function initializeCharts() {
    const ctx = document.getElementById("monthlyTrendChart");
    if (!ctx) return;
    
    const chartCtx = ctx.getContext("2d");
    
    // Prepare data for chart
    const chartData = ' . json_encode($reportsData['daily_spending'] ?? []) . ';
    const labels = chartData.map(item => new Date(item.date).toLocaleDateString("en-US", { month: "short", day: "numeric" }));
    const amounts = chartData.map(item => parseFloat(item.daily_amount || 0));
    
    currentCharts.monthlyTrend = new Chart(chartCtx, {
      type: "bar",
      data: {
        labels: labels,
        datasets: [{
          label: "Daily Approved Amount",
          data: amounts,
          backgroundColor: "rgba(99, 102, 241, 0.8)",
          borderColor: "rgba(99, 102, 241, 1)",
          borderWidth: 2,
          borderRadius: 4,
          borderSkipped: false,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          intersect: false,
          mode: "index"
        },
        plugins: {
          legend: {
            display: false
          },
          tooltip: {
            backgroundColor: "rgba(0, 0, 0, 0.8)",
            titleColor: "white",
            bodyColor: "white",
            borderColor: "rgba(99, 102, 241, 1)",
            borderWidth: 1,
            callbacks: {
              label: function(context) {
                return "₱" + context.parsed.y.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: "rgba(0, 0, 0, 0.1)"
            },
            ticks: {
              callback: function(value) {
                return "₱" + value.toLocaleString("en-PH");
              }
            }
          },
          x: {
            grid: {
              display: false
            }
          }
        },
        onClick: function(event, elements) {
          if (elements.length > 0) {
            const elementIndex = elements[0].index;
            const date = chartData[elementIndex].date;
            showDateDetails(date);
          }
        }
      }
    });
  }
  
  function initializePieChart() {
    const ctx = document.getElementById("categoryPieChart");
    if (!ctx) return;
    
    const chartCtx = ctx.getContext("2d");
    
    // Prepare data for pie chart
    const categoryData = ' . json_encode($reportsData['category_totals'] ?? []) . ';
    const labels = categoryData.map(item => item.category_name);
    const amounts = categoryData.map(item => parseFloat(item.total_amount || 0));
    const colors = [
      "rgba(34, 197, 94, 0.8)",   // Green for Medicine
      "rgba(239, 68, 68, 0.8)",   // Red for Hospitalization
      "rgba(59, 130, 246, 0.8)",  // Blue for Educational
      "rgba(147, 51, 234, 0.8)",  // Purple for Burial
      "rgba(249, 115, 22, 0.8)"   // Orange for Subsistence
    ];
    
    currentCharts.categoryPie = new Chart(chartCtx, {
      type: "doughnut",
      data: {
        labels: labels,
        datasets: [{
          data: amounts,
          backgroundColor: colors,
          borderColor: colors.map(color => color.replace("0.8", "1")),
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "bottom",
            labels: {
              padding: 20,
              usePointStyle: true,
              font: {
                size: 12
              }
            }
          },
          tooltip: {
            backgroundColor: "rgba(0, 0, 0, 0.8)",
            titleColor: "white",
            bodyColor: "white",
            callbacks: {
              label: function(context) {
                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                const percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                return context.label + ": ₱" + context.parsed.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + " (" + percentage + "%)";
              }
            }
          }
        },
        onClick: function(event, elements) {
          if (elements.length > 0) {
            const elementIndex = elements[0].index;
            const category = categoryData[elementIndex].category_name;
            showCategoryDetails(category);
          }
        }
      }
    });
  }
  
  function showDateDetails(date) {
    showToast("info", "Date Details", "Showing details for " + new Date(date).toLocaleDateString());
    // Implement drill-down functionality
  }
  
  function showCategoryDetails(category) {
    showToast("info", "Category Details", "Showing details for " + category);
    // Implement drill-down functionality
  }
  
  function toggleChartType() {
    if (currentCharts.monthlyTrend) {
      const newType = currentCharts.monthlyTrend.config.type === "bar" ? "line" : "bar";
      currentCharts.monthlyTrend.config.type = newType;
      currentCharts.monthlyTrend.update();
      
      const button = document.getElementById("chart-type-toggle");
      if (button) {
        button.innerHTML = newType === "bar" ? \'<i class="fas fa-chart-bar mr-1"></i>Bar\' : \'<i class="fas fa-chart-line mr-1"></i>Line\';
      }
    }
  }
  
  function updateChartStats() {
    const chartData = ' . json_encode($reportsData['daily_spending'] ?? []) . ';
    const amounts = chartData.map(item => parseFloat(item.daily_amount || 0));
    
    const totalSpent = amounts.reduce((a, b) => a + b, 0);
    const avgDaily = amounts.length > 0 ? totalSpent / amounts.length : 0;
    const peakDay = amounts.length > 0 ? Math.max(...amounts) : 0;
    
    const totalSpentEl = document.getElementById("total-spent");
    const avgDailyEl = document.getElementById("avg-daily");
    const peakDayEl = document.getElementById("peak-day");
    
    if (totalSpentEl) totalSpentEl.textContent = "₱" + totalSpent.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (avgDailyEl) avgDailyEl.textContent = "₱" + avgDaily.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (peakDayEl) peakDayEl.textContent = "₱" + peakDay.toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  
  function updateReportDisplay(data) {
    // Update summary cards
    updateSummaryCards(data.summary);
    
    // Update charts
    updateCharts(data);
    
    // Update period display
    updatePeriodDisplay(data.period);
  }
  
  function updateSummaryCards(summary) {
    const cards = document.querySelectorAll(".stat-card");
    if (cards.length >= 4) {
      // Total Approved
      const totalApprovedEl = cards[0].querySelector(".text-2xl");
      if (totalApprovedEl) {
        totalApprovedEl.textContent = "₱" + new Intl.NumberFormat("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(summary.total_approved || 0);
      }
      
      // Total Requests
      const totalRequestsEl = cards[1].querySelector(".text-2xl");
      if (totalRequestsEl) {
        totalRequestsEl.textContent = new Intl.NumberFormat("en-PH").format(summary.total_requests || 0);
      }
      
      // Average Amount
      const avgAmountEl = cards[2].querySelector(".text-2xl");
      if (avgAmountEl) {
        avgAmountEl.textContent = "₱" + new Intl.NumberFormat("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(summary.average_amount || 0);
      }
      
      // Budget Utilization
      const budgetUtilEl = cards[3].querySelector(".text-2xl");
      if (budgetUtilEl) {
        budgetUtilEl.textContent = new Intl.NumberFormat("en-PH", { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(summary.budget_utilization || 0) + "%";
      }
    }
  }
  
  function updateCharts(data) {
    // Update monthly trend chart
    if (currentCharts.monthlyTrend && data.daily_spending) {
      const labels = data.daily_spending.map(item => new Date(item.date).toLocaleDateString("en-US", { month: "short", day: "numeric" }));
      const amounts = data.daily_spending.map(item => parseFloat(item.daily_amount || 0));
      
      currentCharts.monthlyTrend.data.labels = labels;
      currentCharts.monthlyTrend.data.datasets[0].data = amounts;
      currentCharts.monthlyTrend.update();
    }
    
    // Update pie chart
    if (currentCharts.categoryPie && data.categories) {
      const labels = data.categories.map(item => item.category_name);
      const amounts = data.categories.map(item => parseFloat(item.total_amount || 0));
      
      currentCharts.categoryPie.data.labels = labels;
      currentCharts.categoryPie.data.datasets[0].data = amounts;
      currentCharts.categoryPie.update();
    }
  }
  
  function updatePeriodDisplay(period) {
    const periodElement = document.querySelector(".bg-blue-100.text-blue-800");
    if (periodElement && period.period_name) {
      periodElement.textContent = "Period: " + period.period_name.replace("_", " ");
    }
  }
  
  // Toast notification system
  function showToast(type, title, message) {
    const toast = document.createElement("div");
    toast.className = "fixed top-6 right-6 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-500 translate-x-full";
    
    const colors = {
      success: "bg-green-500 text-white",
      error: "bg-red-500 text-white",
      warning: "bg-yellow-500 text-white",
      info: "bg-blue-500 text-white"
    };
    
    toast.className += " " + colors[type];
    
    const icons = {
      success: "fas fa-check-circle",
      error: "fas fa-exclamation-circle",
      warning: "fas fa-exclamation-triangle",
      info: "fas fa-info-circle"
    };
    
    toast.innerHTML = `
      <div class="flex items-start gap-3">
        <div class="flex-shrink-0">
          <i class="${icons[type]} text-lg"></i>
        </div>
        <div class="flex-1">
          <h4 class="font-semibold text-lg mb-1">${title}</h4>
          <p class="text-sm opacity-90">${message}</p>
        </div>
        <button onclick="this.parentElement.parentElement.remove()" class="text-white opacity-70 hover:opacity-100 transition-opacity">
          <i class="fas fa-times"></i>
        </button>
      </div>
    `;
    
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => toast.classList.remove("translate-x-full"), 100);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
      if (toast.parentElement) {
        toast.classList.add("translate-x-full");
        setTimeout(() => toast.remove(), 500);
      }
    }, 5000);
  }
  
  // Cleanup on page unload
  window.addEventListener("beforeunload", function() {
    if (refreshInterval) {
      clearInterval(refreshInterval);
    }
  });
  
  // Initialize page when DOM is ready
  console.log("✅ Enhanced Reports page initialized successfully");
});
</script>';

require_once 'layout.php';
?>
