<?php
require_once 'config/database.php';

// Get dashboard data
function getDashboardData() {
    $data = [];
    
    try {
        // Get funding sources - try view first, fallback to direct query
        try {
            $sql = "SELECT * FROM v_fund_status";
            $data['funding_sources'] = fetchAll($sql);
        } catch (Exception $e) {
            // Fallback to direct query if view doesn't exist
            $sql = "SELECT 
                        id, name, budget, allocated as used_amount, 
                        (budget - allocated) as remaining_budget,
                        CASE 
                            WHEN budget > 0 THEN ROUND((allocated / budget) * 100, 2)
                            ELSE 0 
                        END as utilization_rate
                    FROM funding_sources 
                    WHERE status = 'Active'";
            $data['funding_sources'] = fetchAll($sql);
        }
        
        // Get categories with today's totals - try view first, fallback to direct query
        try {
            $sql = "SELECT * FROM v_category_totals_today";
            $data['categories'] = fetchAll($sql);
        } catch (Exception $e) {
            // Fallback to direct query if view doesn't exist
            $sql = "SELECT 
                        ac.id as category_id, ac.name as category_name, ac.max_amount,
                        COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                        COALESCE(COUNT(ar.id), 0) as request_count,
                        ac.color_class, ac.icon
                    FROM assistance_categories ac
                    LEFT JOIN assistance_requests ar ON ac.id = ar.category_id 
                        AND ar.request_date = CURDATE() 
                        AND ar.status IN ('approved', 'disbursed')
                    WHERE ac.is_active = TRUE
                    GROUP BY ac.id, ac.name, ac.max_amount, ac.color_class, ac.icon";
            $data['categories'] = fetchAll($sql);
        }
        
        // Get daily summary - try view first, fallback to direct query
        try {
            $sql = "SELECT * FROM v_today_summary";
            $summary = fetchOne($sql);
        } catch (Exception $e) {
            // Fallback to direct query if view doesn't exist
            $sql = "SELECT 
                        CURDATE() as summary_date,
                        COALESCE(SUM(ar.approved_amount), 0) as total_approved,
                        COALESCE(COUNT(ar.id), 0) as total_requests,
                        COALESCE(SUM(CASE WHEN ar.status = 'approved' THEN 1 ELSE 0 END), 0) as approved_requests,
                        COALESCE(SUM(CASE WHEN ar.status = 'disbursed' THEN 1 ELSE 0 END), 0) as disbursed_requests
                    FROM assistance_requests ar
                    WHERE ar.request_date = CURDATE()";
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
        
        $data['daily_summary'] = $summary;
        
        // Get recent requests
        $sql = "SELECT ar.*, ac.name as category_name, fs.name as fund_source_name
                FROM assistance_requests ar
                JOIN assistance_categories ac ON ar.category_id = ac.id
                JOIN funding_sources fs ON ar.fund_source_id = fs.id
                ORDER BY ar.created_at DESC
                LIMIT 10";
        $data['recent_requests'] = fetchAll($sql);
        
        // Get stats
        $sql = "SELECT 
                    COUNT(*) as total_requests,
                    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_requests,
                    COUNT(CASE WHEN status = 'disbursed' THEN 1 END) as disbursed_requests,
                    COALESCE(AVG(approved_amount), 0) as avg_amount
                FROM assistance_requests
                WHERE request_date = CURDATE()";
        $data['stats'] = fetchOne($sql);
        
    } catch (Exception $e) {
        // If there's an error, provide default data
        error_log("Dashboard data error: " . $e->getMessage());
        $data['funding_sources'] = [];
        $data['categories'] = [];
        $data['daily_summary'] = [
            'total_approved' => 0.00,
            'total_requests' => 0,
            'approved_requests' => 0,
            'disbursed_requests' => 0,
            'ceiling_amount' => 0.00,
            'ceiling_utilization' => 0.00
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

$dashboardData = getDashboardData();



$currentPage = 'dashboard';
$pageTitle = 'Dashboard';
$pageDescription = 'Overview of assistance tracking and fund management.';

// Set header actions
$headerActions = '
<button id="refresh-data" class="px-4 py-2 rounded-lg border hover:bg-slate-50 text-sm">
  <i class="fas fa-sync-alt mr-2"></i>Refresh
</button>
<button id="export-data" class="px-4 py-2 rounded-lg border hover:bg-slate-50 text-sm">
  <i class="fas fa-download mr-2"></i>Export
</button>
';

// Set page content
$pageContent = '
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <!-- Center column -->
  <section class="xl:col-span-2 flex flex-col items-center space-y-6">
    <!-- Quick Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 w-full max-w-4xl">
      <div class="card p-4 text-center">
        <div class="text-2xl font-bold text-indigo-600 mb-1">' . ($dashboardData['stats']['total_requests'] ?? 0) . '</div>
        <div class="text-sm text-slate-600">Total Requests</div>
      </div>
      <div class="card p-4 text-center">
        <div class="text-2xl font-bold text-green-600 mb-1">₱' . number_format($dashboardData['stats']['avg_amount'] ?? 0, 2) . '</div>
        <div class="text-sm text-slate-600">Average Amount</div>
      </div>
      <div class="card p-4 text-center">
        <div class="text-2xl font-bold text-purple-600 mb-1">₱' . number_format(array_sum(array_column($dashboardData['funding_sources'], 'budget')), 2) . '</div>
        <div class="text-sm text-slate-600">Total Budget</div>
      </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 w-full max-w-4xl">
      <!-- Left Box - Total Approved Today -->
      <section class="space-y-6">
        <!-- Total Approved Today -->
        <div class="card p-6">
          <div class="flex items-center gap-2 mb-4">
            <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 grid place-items-center">
              <i class="fas fa-dollar-sign"></i>
            </div>
            <div>
              <h3 class="font-semibold text-slate-800">Total Approved Today</h3>
              <p class="text-xs text-slate-500">Breakdown by assistance category</p>
            </div>
          </div>
          <div class="space-y-3" id="category-list">
            ' . implode('', array_map(function($category) {
              $categoryName = $category['category_name'];
              $amount = $category['total_approved'] ?? 0.00;
              $icon = $category['icon'] ?? 'fa-circle';
              $colorClass = $category['color_class'] ?? 'bg-blue-100 text-blue-700';
              
              return '
              <div class="w-full p-3 bg-slate-50 rounded-lg text-left transition-all duration-200" data-category="' . htmlspecialchars($categoryName) . '">
                <div class="flex items-center gap-3 justify-between">
                  <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg ' . $colorClass . ' grid place-items-center">
                      <i class="fas ' . $icon . ' text-sm"></i>
                    </div>
                    <div>
                      <div class="font-medium text-slate-700">' . htmlspecialchars($categoryName) . '</div>
                      <div class="text-xs text-slate-500">Approved today</div>
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="text-xs text-slate-500">Amount</div>
                    <div class="font-semibold text-slate-800">₱' . number_format($amount, 2) . '</div>
                  </div>
                </div>
              </div>';
            }, $dashboardData['categories'])) . '
          </div>
          
          <!-- Grand Total -->
          <div class="mt-5 pt-4 border-t border-slate-200">
            <div class="flex items-center justify-between">
              <div class="font-semibold text-slate-800">Grand Total</div>
              <div class="font-bold text-lg text-slate-800">₱' . number_format(array_sum(array_column($dashboardData['categories'], 'total_approved')), 2) . '</div>
            </div>
          </div>
        </div>
      </section>

      <!-- Right Box - Select Assistance Type -->
      <section class="space-y-6">
        <!-- Select Assistance Type -->
        <div class="card p-6">
          <div class="flex items-center gap-2 mb-4">
            <div class="w-9 h-9 rounded-lg bg-green-50 text-green-600 grid place-items-center">
              <i class="fas fa-hand-holding-heart"></i>
            </div>
            <div>
              <h3 class="font-semibold text-slate-800">Select Assistance Type</h3>
              <p class="text-xs text-slate-500">Choose category to create new request</p>
            </div>
          </div>
          
          <div class="grid grid-cols-1 gap-3" id="assistance-categories">
            <!-- Medicine -->
            <button class="w-full p-4 rounded-lg bg-blue-600 text-white hover:bg-blue-700 shadow flex items-center gap-3" 
                    data-category="Medicine" 
                    data-category-id="1"
                    onclick="selectCategory(\'Medicine\', 1)">
              <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center">
                <i class="fas fa-pills text-white"></i>
              </div>
              <div class="text-left">
                <div class="font-semibold">Medicine</div>
                <div class="text-xs text-blue-100">Medical assistance</div>
              </div>
            </button>

            <!-- Hospitalization -->
            <button class="w-full p-4 rounded-lg bg-green-600 text-white hover:bg-green-700 shadow flex items-center gap-3" 
                    data-category="Hospitalization" 
                    data-category-id="2"
                    onclick="selectCategory(\'Hospitalization\', 2)">
              <div class="w-10 h-10 rounded-lg bg-green-500 flex items-center justify-center">
                <i class="fas fa-hospital text-white"></i>
              </div>
              <div class="text-left">
                <div class="font-semibold">Hospitalization</div>
                <div class="text-xs text-green-100">Hospital bills</div>
              </div>
            </button>

            <!-- Educational -->
            <button class="w-full p-4 rounded-lg bg-yellow-500 text-gray-900 hover:bg-yellow-600 shadow flex items-center gap-3" 
                    data-category="Educational" 
                    data-category-id="3"
                    onclick="selectCategory(\'Educational\', 3)">
              <div class="w-10 h-10 rounded-lg bg-yellow-400 flex items-center justify-center">
                <i class="fas fa-graduation-cap text-gray-900"></i>
              </div>
              <div class="text-left">
                <div class="font-semibold">Educational</div>
                <div class="text-xs text-yellow-800">School expenses</div>
              </div>
            </button>

            <!-- Burial -->
            <button class="w-full p-4 rounded-lg bg-gray-700 text-white hover:bg-gray-800 shadow flex items-center gap-3" 
                    data-category="Burial" 
                    data-category-id="4"
                    onclick="selectCategory(\'Burial\', 4)">
              <div class="w-10 h-10 rounded-lg bg-gray-600 flex items-center justify-center">
                <i class="fas fa-cross text-white"></i>
              </div>
              <div class="text-left">
                <div class="font-semibold">Burial</div>
                <div class="text-xs text-gray-300">Funeral expenses</div>
              </div>
            </button>

            <!-- Subsistence -->
            <button class="w-full p-4 rounded-lg bg-orange-600 text-white hover:bg-orange-700 shadow flex items-center gap-3" 
                    data-category="Subsistence" 
                    data-category-id="5"
                    onclick="selectCategory(\'Subsistence\', 5)">
              <div class="w-10 h-10 rounded-lg bg-orange-500 flex items-center justify-center">
                <i class="fas fa-home text-white"></i>
              </div>
              <div class="text-left">
                <div class="font-semibold">Subsistence</div>
                <div class="text-xs text-orange-100">Basic living needs</div>
              </div>
            </button>
          </div>
        </div>
      </section>
    </div>

    <!-- Today Log -->
    <div class="card p-6 w-full max-w-4xl">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-slate-800">Today\'s Disbursements</h3>
        <div class="flex items-center gap-2">
          <button id="filter-log" class="text-xs px-3 py-1 rounded-lg border hover:bg-slate-50">
            <i class="fas fa-filter mr-1"></i>Filter
          </button>
          <button id="clear-day" class="text-xs text-red-600 hover:underline">
            <i class="fas fa-trash mr-1"></i>Clear today
          </button>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-slate-50 text-slate-500 uppercase">
            <tr>
              <th class="text-left px-4 py-2">Time</th>
              <th class="text-left px-4 py-2">Category</th>
              <th class="text-right px-4 py-2">Fund</th>
              <th class="text-right px-4 py-2">Amount</th>
            </tr>
          </thead>
          <tbody id="log" class="divide-y">
            ' . (empty($dashboardData['recent_requests']) ? '
            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No disbursements recorded today.</td></tr>' : '
            ' . implode('', array_map(function($request) {
              return '
              <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-4 py-2 text-slate-600">' . date('H:i', strtotime($request['created_at'])) . '</td>
                <td class="px-4 py-2">
                  <span class="pill bg-blue-50 text-blue-700">' . $request['category_name'] . '</span>
                </td>
                <td class="px-4 py-2 text-right text-slate-600">' . $request['fund_source_name'] . '</td>
                <td class="px-4 py-2 text-right font-medium text-slate-800">₱' . number_format($request['approved_amount'] ?: $request['requested_amount'], 2) . '</td>
              </tr>';
            }, array_slice($dashboardData['recent_requests'], 0, 5))) . '
            ') . '
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Right column -->
  <aside class="space-y-6">
    <!-- Daily Ceiling Monitoring -->
    <div class="card p-6">
      <div class="flex items-center justify-between mb-3">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 grid place-items-center">
            <i class="fas fa-chart-pie"></i>
          </div>
          <h3 class="font-semibold text-slate-800">Daily Ceiling Monitoring</h3>
        </div>
        <div class="text-xs text-slate-500 text-right">
          <div>Budget Ratio</div>
          <div class="font-medium text-slate-700">
            ' . ($ceilingPercentage = ($totalBudget = array_sum(array_column($dashboardData['funding_sources'], 'budget'))) > 0 ? round(($dashboardData['daily_summary']['ceiling_amount'] / $totalBudget) * 100, 1) : 0) . '%
          </div>
        </div>
      </div>
      <ul class="space-y-3 text-sm">
        <li class="flex items-center justify-between">
          <span class="text-slate-600">Daily Ceiling</span>
          <strong class="text-orange-600">₱' . number_format($dashboardData['daily_summary']['ceiling_amount'] ?? 0, 2) . '</strong>
        </li>
        <li class="flex items-center justify-between">
          <span class="text-slate-600">Total Approved Today</span>
          <strong class="text-indigo-600">₱' . number_format($dashboardData['daily_summary']['total_approved'] ?? 0, 2) . '</strong>
        </li>
        <li class="flex items-center justify-between">
          <span class="text-slate-600">Remaining Today</span>
          <strong class="text-green-600">₱' . number_format(max(0, ($dashboardData['daily_summary']['ceiling_amount'] ?? 0) - ($dashboardData['daily_summary']['total_approved'] ?? 0)), 2) . '</strong>
        </li>
        <li class="flex items-center justify-between">
          <span class="text-slate-600">Utilization Rate</span>
          <strong class="text-purple-600">' . number_format($dashboardData['daily_summary']['ceiling_utilization'] ?? 0, 2) . '%</strong>
        </li>
      </ul>
      
      <!-- Progress Bar -->
      <div class="mt-4">
        <div class="flex justify-between text-xs mb-1">
          <span class="text-slate-500">Daily Ceiling Usage</span>
          <span class="font-medium">' . number_format($dashboardData['daily_summary']['ceiling_utilization'] ?? 0, 1) . '%</span>
        </div>
        <div class="w-full bg-slate-200 rounded-full h-2">
          <div class="h-2 bg-gradient-to-r from-orange-500 to-red-600 rounded-full transition-all duration-500" style="width:' . min($dashboardData['daily_summary']['ceiling_utilization'] ?? 0, 100) . '%"></div>
        </div>
        <div class="mt-2 text-xs text-slate-500">
          <i class="fas fa-info-circle mr-1"></i>
          ' . (($remaining = max(0, ($dashboardData['daily_summary']['ceiling_amount'] ?? 0) - ($dashboardData['daily_summary']['total_approved'] ?? 0))) > 0 ? '₱' . number_format($remaining, 2) . ' remaining for today' : 'Daily ceiling reached') . '
        </div>
      </div>
    </div>

    <!-- Funding Sources Monitoring -->
    <div class="card p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-slate-800">Funding Sources</h3>
        <a href="views/budget.php" class="text-xs px-3 py-1 rounded-lg border hover:bg-slate-50 text-blue-600">
          <i class="fas fa-external-link-alt mr-1"></i>View Budget
        </a>
      </div>

      <div id="funds">
        ' . (empty($dashboardData['funding_sources']) ? '
        <div class="text-slate-500 text-center py-4">No funding sources available</div>' : '
        ' . implode('', array_map(function($fund) {
          $utilization = $fund['utilization_rate'] ?? 0;
          $statusColor = $utilization > 80 ? 'bg-red-50 text-red-700' : 
                         ($utilization > 60 ? 'bg-orange-50 text-orange-700' : 'bg-emerald-50 text-emerald-700');
          
          return '
          <div class="mb-4 p-4 rounded-xl border hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
              <div class="font-semibold text-slate-800">' . htmlspecialchars($fund['name']) . '</div>
              <span class="pill ' . $statusColor . '">' . number_format($utilization, 1) . '%</span>
            </div>
            <ul class="text-sm mt-2 space-y-1">
              <li class="flex justify-between">
                <span class="muted">Total Budget</span>
                <strong class="text-slate-800">₱' . number_format($fund['budget'], 2) . '</strong>
              </li>
              <li class="flex justify-between">
                <span class="muted">Used</span>
                <strong class="text-rose-600">₱' . number_format($fund['used_amount'], 2) . '</strong>
              </li>
              <li class="flex justify-between">
                <span class="muted">Remaining</span>
                <strong class="text-emerald-600">₱' . number_format($fund['remaining_budget'], 2) . '</strong>
              </li>
            </ul>
            <div class="progress w-full bg-slate-100 rounded-full mt-3">
              <div class="' . ($utilization > 80 ? 'bg-gradient-to-r from-red-500 to-red-600' : ($utilization > 60 ? 'bg-gradient-to-r from-orange-500 to-orange-600' : 'bg-gradient-to-r from-emerald-500 to-emerald-600')) . ' h-full rounded-full transition-all duration-500" style="width:' . $utilization . '%"></div>
            </div>
          </div>';
        }, $dashboardData['funding_sources'])) . '
        ') . '
      </div>
      
      <!-- Quick Summary -->
      <div class="mt-4 pt-4 border-t border-slate-200">
        <div class="grid grid-cols-2 gap-4 text-sm">
          <div class="text-center">
            <div class="text-slate-500">Total Budget</div>
            <div class="font-semibold text-slate-800">₱' . number_format(array_sum(array_column($dashboardData['funding_sources'], 'budget')), 2) . '</div>
          </div>
          <div class="text-center">
            <div class="text-slate-500">Total Used</div>
            <div class="font-semibold text-rose-600">₱' . number_format(array_sum(array_column($dashboardData['funding_sources'], 'used_amount')), 2) . '</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="card p-6">
      <h3 class="font-semibold text-slate-800 mb-3">Recent Activity</h3>
      <div class="space-y-2 text-sm" id="recent-activity">
        ' . (empty($dashboardData['recent_requests']) ? '
        <div class="text-slate-500 text-center py-4">No recent activity</div>' : '
        ' . implode('', array_map(function($request) {
          return '
          <div class="flex items-center gap-2 text-xs">
            <div class="w-2 h-2 rounded-full bg-indigo-500"></div>
            <span class="text-slate-600">' . $request['category_name'] . '</span>
            <span class="text-slate-400">•</span>
            <span class="text-slate-600">₱' . number_format($request['approved_amount'] ?: $request['requested_amount'], 2) . '</span>
            <span class="text-slate-400">•</span>
            <span class="text-slate-500">' . date('H:i', strtotime($request['created_at'])) . '</span>
          </div>';
        }, array_slice($dashboardData['recent_requests'], 0, 3))) . '
        ') . '
      </div>
    </div>
  </aside>
</div>

<!-- Modals -->
<div id="modal" class="backdrop">
  <div class="card p-6 w-[560px] max-w-[92vw] bg-white fade-in">
    <div class="flex items-center justify-between mb-4">
      <h3 id="modal-title" class="text-lg font-semibold">New Request</h3>
      <button class="text-slate-400 hover:text-slate-600" data-close>
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div id="modal-body"></div>
    <div class="mt-5 flex justify-end gap-3">
      <button class="px-4 py-2 rounded-lg border hover:bg-slate-50" data-close>Cancel</button>
      <button id="modal-ok" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
        <i class="fas fa-save mr-2"></i>Save
      </button>
    </div>
  </div>
</div>

<script>
// Store data from PHP
let store = {
  ceiling: ' . ($dashboardData['daily_summary']['ceiling_amount'] ?? 0) . ',
  funds: ' . json_encode($dashboardData['funding_sources']) . ',
  categories: ' . json_encode($dashboardData['categories']) . ',
  dailySummary: ' . json_encode($dashboardData['daily_summary']) . ',
  stats: ' . json_encode($dashboardData['stats']) . ',
  recentRequests: ' . json_encode($dashboardData['recent_requests']) . ',
  totalBudget: ' . array_sum(array_column($dashboardData['funding_sources'], 'budget')) . '
};

// Toast notification function
function showToast(type, title, message) {
  // Create toast element
  const toast = document.createElement("div");
  toast.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-300 translate-x-full`;
  
  // Set background color based on type
  const bgColors = {
    success: "bg-green-500",
    error: "bg-red-500",
    warning: "bg-yellow-500",
    info: "bg-blue-500"
  };
  
  toast.className += ` ${bgColors[type] || bgColors.info} text-white`;
  
  toast.innerHTML = `
    <div class="flex items-start">
      <div class="flex-shrink-0">
        <i class="fas ${type === "success" ? "fa-check-circle" : type === "error" ? "fa-exclamation-circle" : type === "warning" ? "fa-exclamation-triangle" : "fa-info-circle"}"></i>
      </div>
      <div class="ml-3 flex-1">
        <p class="text-sm font-medium">${title}</p>
        <p class="text-sm opacity-90">${message}</p>
      </div>
      <button class="ml-4 text-white opacity-70 hover:opacity-100" onclick="this.parentElement.parentElement.remove()">
        <i class="fas fa-times"></i>
      </button>
    </div>
  `;
  
  // Add to page
  document.body.appendChild(toast);
  
  // Animate in
  setTimeout(() => {
    toast.classList.remove("translate-x-full");
  }, 100);
  
  // Auto remove after 5 seconds
  setTimeout(() => {
    toast.classList.add("translate-x-full");
    setTimeout(() => {
      if (toast.parentElement) {
        toast.remove();
      }
    }, 300);
  }, 5000);
}

// Helper function to format numbers as peso currency
function peso(amount) {
  return new Intl.NumberFormat("en-PH", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  }).format(amount);
}

// Function to update Total Approved Today in real-time
function updateTotalApprovedToday(categoryName, amount) {
  // Find the corresponding category in the Total Approved Today section
  const categoryList = document.getElementById("category-list");
  let categoryRow = categoryList.querySelector(`[data-category="${categoryName}"]`);
  
  if (categoryRow) {
    // Update existing category row - look for the amount element specifically
    const amountElement = categoryRow.querySelector(".font-semibold.text-slate-800");
    if (amountElement) {
      const currentAmount = parseFloat(amountElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const newAmount = currentAmount + amount;
      amountElement.textContent = `₱${peso(newAmount)}`;
      
      // Add a subtle highlight animation
      amountElement.style.backgroundColor = "#fef3c7";
      amountElement.style.transition = "background-color 0.5s ease";
      setTimeout(() => {
        amountElement.style.backgroundColor = "";
      }, 1000);
    }
  }
  
  // Update the grand total
  updateGrandTotal(amount);
  
  // Update the store data
  const category = store.categories.find(c => c.category_name === categoryName);
  if (category) {
    category.total_approved = (category.total_approved || 0) + amount;
  }
  store.dailySummary.total_approved = (store.dailySummary.total_approved || 0) + amount;
  
  // Update Daily Ceiling Monitoring section
  updateDailyCeilingDisplay(amount);
}

// Function to update the grand total
function updateGrandTotal(amount) {
  const grandTotalElement = document.querySelector("#category-list + .mt-5 .font-bold");
  if (grandTotalElement) {
    // Recalculate total from all category amounts - use the specific amount selector
    const categoryAmounts = Array.from(document.querySelectorAll("#category-list [data-category] .font-semibold.text-slate-800"))
      .map(el => parseFloat(el.textContent.replace("₱", "").replace(",", "")) || 0);
    const newTotal = categoryAmounts.reduce((sum, amt) => sum + amt, 0);
    grandTotalElement.textContent = `₱${peso(newTotal)}`;
  }
}

// Function to update Daily Ceiling Monitoring display
function updateDailyCeilingDisplay(amount) {
  // Update Total Approved Today
  const totalApprovedElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(2) strong");
  if (totalApprovedElement) {
    const currentTotal = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
    const newTotal = currentTotal + amount;
    totalApprovedElement.textContent = `₱${peso(newTotal)}`;
  }
  
  // Update Remaining Today
  const remainingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(3) strong");
  if (remainingElement) {
    const ceilingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(1) strong");
    if (ceilingElement) {
      const ceiling = parseFloat(ceilingElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const totalApproved = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const remaining = Math.max(0, ceiling - totalApproved);
      remainingElement.textContent = `₱${peso(remaining)}`;
    }
  }
  
  // Update Utilization Rate
  const utilizationElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(4) strong");
  if (utilizationElement) {
    const ceilingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(1) strong");
    if (ceilingElement) {
      const ceiling = parseFloat(ceilingElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const totalApproved = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const utilization = ceiling > 0 ? ((totalApproved / ceiling) * 100) : 0;
      utilizationElement.textContent = `${utilization.toFixed(1)}%`;
    }
  }
  
  // Update progress bar
  const progressBar = document.querySelector("aside .card:nth-child(1) .bg-gradient-to-r");
  if (progressBar) {
    const ceilingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(1) strong");
    if (ceilingElement) {
      const ceiling = parseFloat(ceilingElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const totalApproved = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const utilization = ceiling > 0 ? ((totalApproved / ceiling) * 100) : 0;
      progressBar.style.width = `${Math.min(utilization, 100)}%`;
    }
  }
  
  // Update progress bar percentage text
  const progressText = document.querySelector("aside .card:nth-child(1) .flex.justify-between .font-medium");
  if (progressText) {
    const ceilingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(1) strong");
    if (ceilingElement) {
      const ceiling = parseFloat(ceilingElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const totalApproved = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const utilization = ceiling > 0 ? ((totalApproved / ceiling) * 100) : 0;
      progressText.textContent = utilization.toFixed(1);
    }
  }
  
  // Update remaining text below progress bar
  const remainingText = document.querySelector("aside .card:nth-child(1) .text-xs.text-slate-500");
  if (remainingText) {
    const ceilingElement = document.querySelector("aside .card:nth-child(1) ul li:nth-child(1) strong");
    if (ceilingElement) {
      const ceiling = parseFloat(ceilingElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const totalApproved = parseFloat(totalApprovedElement.textContent.replace("₱", "").replace(",", "")) || 0;
      const remaining = Math.max(0, ceiling - totalApproved);
      if (remaining > 0) {
        remainingText.innerHTML = `<i class="fas fa-info-circle mr-1"></i>₱${peso(remaining)} remaining for today`;
      } else {
        remainingText.innerHTML = `<i class="fas fa-info-circle mr-1"></i>Daily ceiling reached`;
      }
    }
  }
}

// Function to add new request to the Today\'s Disbursements table
function addRequestToTable(categoryName, amount, fundId) {
  const tableBody = document.getElementById("log");
  if (!tableBody) return;
  
  // Since it\'s based on daily ceiling, show "Daily Ceiling" as fund source
  const fundName = "Daily Ceiling";
  
  // Create new table row
  const newRow = document.createElement("tr");
  newRow.className = "hover:bg-slate-50 transition-colors";
  
  const currentTime = new Date().toLocaleTimeString("en-PH", { hour: "2-digit", minute: "2-digit" });
  
  newRow.innerHTML = `
    <td class="px-4 py-2 text-slate-600">${currentTime}</td>
    <td class="px-4 py-2">
      <span class="pill bg-blue-50 text-blue-700">${categoryName}</span>
    </td>
    <td class="px-4 py-2 text-right text-slate-600">${fundName}</td>
    <td class="px-4 py-2 text-right font-medium text-slate-800">₱${peso(amount)}</td>
  `;
  
  // Remove the "No disbursements" message if it exists
  const noDataRow = tableBody.querySelector("tr[colspan=\"4\"]");
  if (noDataRow) {
    noDataRow.remove();
  }
  
  // Add to the beginning of the table (most recent first)
  if (tableBody.firstChild) {
    tableBody.insertBefore(newRow, tableBody.firstChild);
  } else {
    tableBody.appendChild(newRow);
  }
  
  // Limit to 5 rows and remove oldest if necessary
  const rows = tableBody.querySelectorAll("tr");
  if (rows.length > 5) {
    rows[rows.length - 1].remove();
  }
  
  // Add a subtle animation to highlight the new row
  newRow.style.opacity = "0";
  newRow.style.transform = "translateY(-10px)";
  setTimeout(() => {
    newRow.style.transition = "all 0.3s ease";
    newRow.style.opacity = "1";
    newRow.style.transform = "translateY(0)";
  }, 100);
}

// Function to handle category selection for new requests
function selectCategory(categoryName, categoryId) {
  // Check if daily ceiling is available
  if (!store.ceiling || store.ceiling <= 0) {
    showToast("error", "Daily Ceiling Not Set", "Please set the daily ceiling amount in the Budget page first");
    return;
  }
  
  // Open modal for creating new request
  openModal(`New ${categoryName} Request`, `
    <div class="space-y-4">
      <div>
        <label class="text-sm font-medium text-slate-700">Amount (PHP)</label>
        <input id="req-amt" type="number" min="1" max="${store.ceiling}" step="1" class="mt-1 w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent" placeholder="e.g., 5000">
        <div class="text-xs text-slate-500 mt-1">
          Maximum allowed: ${peso(store.ceiling)} (Daily Ceiling)
        </div>
      </div>
      <div class="p-3 bg-green-50 rounded-lg">
        <div class="text-xs text-green-700">
          <i class="fas fa-check-circle mr-1"></i>
          This request will be automatically approved and counts toward your daily ceiling limit. Amount cannot exceed ₱${peso(store.ceiling)}.
        </div>
      </div>
    </div>
  `, async () => {
    const amount = +document.getElementById("req-amt").value;
    
    if (!amount || amount <= 0) {
      showToast("error", "Invalid Amount", "Please enter a valid amount");
      return;
    }
    
    if (amount > store.ceiling) {
      showToast("error", "Amount Exceeds Daily Ceiling", `Amount cannot exceed ${peso(store.ceiling)}`);
      return;
    }
    
           try {
         await apiCall("create_request", "POST", {
           beneficiary_name: "N/A",
           beneficiary_contact: "N/A",
           beneficiary_address: "N/A",
           category_id: categoryId,
           fund_source_id: 1, // Default fund source since it\'s based on daily ceiling
           requested_amount: amount,
           auto_approve: true // This will auto-approve the request
         });
      
      // Update the Total Approved Today display in real-time
      updateTotalApprovedToday(categoryName, amount);
      
      showToast("success", "Request Approved", `${categoryName} request for ${peso(amount)} has been automatically approved`);
      
      // Add the new request to the Today\'s Disbursements table
      addRequestToTable(categoryName, amount, 1);
    } catch (error) {
      showToast("error", "Error", "Failed to create request. Please try again.");
    }
  });
}

// API Helper Functions
async function apiCall(action, method = "GET", data = null) {
  try {
    const url = `api/assistance_api.php?action=${action}`;
    const options = {
      method: method,
      headers: {
        "Content-Type": "application/json",
      }
    };
    
    if (data && (method === "POST" || method === "PUT")) {
      options.body = JSON.stringify(data);
    }
    
    const response = await fetch(url, options);
    const result = await response.json();
    
    if (response.ok) {
      return result;
    } else {
      throw new Error(result.message || "API call failed");
    }
  } catch (error) {
    console.error("API Error:", error);
    showToast("error", "API Error", error.message);
    throw error;
  }
}

// Modal functions
function openModal(title, bodyHTML, onOk){
  document.getElementById("modal-title").textContent = title;
  document.getElementById("modal-body").innerHTML = bodyHTML;
  document.getElementById("modal").classList.add("show");
  const ok = document.getElementById("modal-ok");
  const handler = async ()=>{ 
    try {
      await onOk?.(); 
      document.getElementById("modal").classList.remove("show"); 
      ok.removeEventListener("click", handler);
      showToast("success", "Success", "Operation completed successfully");
      // No need to reload - updates are handled automatically
    } catch (error) {
      showToast("error", "Error", error.message);
    }
  };
  ok.addEventListener("click", handler);
  document.querySelectorAll("[data-close]").forEach(btn => {
    btn.onclick = ()=>{ 
      document.getElementById("modal").classList.remove("show"); 
      ok.removeEventListener("click", handler) 
    }
  });
}

// Event Listeners
document.addEventListener("DOMContentLoaded", function() {
  // Filter log functionality
  document.getElementById("filter-log").addEventListener("click", () => {
    showToast("info", "Filter Feature", "Filter functionality will be implemented in the next version");
  });

  // Clear today log + totals
  document.getElementById("clear-day").addEventListener("click", async ()=>{
    if(!confirm("Reset all today\'s transactions? This action cannot be undone.")) return;
    
    try {
      showToast("warning", "Feature Not Available", "Clear functionality will be implemented in the next version");
    } catch (error) {
      showToast("error", "Clear Failed", "Failed to clear today\'s data");
    }
  });

  // Keyboard shortcuts
  document.addEventListener("keydown", (e) => {
    if (e.ctrlKey || e.metaKey) {
      switch(e.key) {
        case "r":
          e.preventDefault();
          document.getElementById("refresh-data").click();
          break;
        case "e":
          e.preventDefault();
          document.getElementById("export-data").click();
          break;
        case "n":
          e.preventDefault();
          if (store.categories.length > 0) {
            const event = new Event("click");
            document.querySelector(`[data-new="${store.categories[0].category_name}"]`).dispatchEvent(event);
          }
          break;
      }
    }
  });

  // Real-time updates are handled automatically when requests are made
  // No need for periodic page refreshes
  
  // Show welcome message
  setTimeout(() => {
    showToast("info", "Welcome!", "Use Ctrl+N for new request, Ctrl+R to refresh, Ctrl+E to export");
  }, 1000);
});
</script>
';

require_once 'views/layout.php'; 