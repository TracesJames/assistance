<?php
require_once 'config/database.php';

// Get daily ceiling data
$dailyCeilingData = [
    'current_ceiling' => 0,
    'remaining_budget' => 0,
    'utilization_percentage' => 0,
    'daily_spending' => [
        'medicine' => 0,
        'hospitalization' => 0,
        'educational' => 0,
        'burial' => 0,
        'subsistence' => 0
    ]
];

try {
    // Get current ceiling
    $ceilingSql = "SELECT ceiling_amount FROM daily_ceiling_settings WHERE is_active = TRUE LIMIT 1";
    $ceiling = fetchOne($ceilingSql);
    $dailyCeilingData['current_ceiling'] = $ceiling ? $ceiling['ceiling_amount'] : 0;

    // Get total budget from funding sources
    $budgetSql = "SELECT SUM(budget) as total FROM funding_sources WHERE status = 'Active'";
    $budget = fetchOne($budgetSql);
    $dailyCeilingData['remaining_budget'] = $budget ? $budget['total'] : 0;

    // Check if budget is set - if not, show budget requirement prompt
    $hasBudget = $dailyCeilingData['remaining_budget'] > 0;

    // Calculate recommended daily ceiling (2% of total budget)
    $recommendedCeiling = $dailyCeilingData['remaining_budget'] * 0.02;

    // Auto-update daily ceiling only if it's not set (first time setup)
    if ($dailyCeilingData['current_ceiling'] == 0 && $hasBudget) {
        // Update the daily ceiling automatically only if no ceiling is set
        $updateSql = "UPDATE daily_ceiling_settings SET ceiling_amount = ? WHERE is_active = TRUE";
        if (executeQuery($updateSql, [$recommendedCeiling])) {
            $dailyCeilingData['current_ceiling'] = $recommendedCeiling;
        }
    }

    // Get today's spending
    $spendingSql = "SELECT 
        ac.name as category_name,
        COALESCE(SUM(ar.amount), 0) as total_spent
    FROM assistance_categories ac
    LEFT JOIN assistance_requests ar ON ac.id = ar.assistance_type_id 
        AND ar.status = 'approved' 
        AND DATE(ar.date_approved) = CURDATE()
    GROUP BY ac.id, ac.name";

    $spending = fetchAll($spendingSql);
    foreach ($spending as $item) {
        $category = strtolower($item['category_name']);
        if (isset($dailyCeilingData['daily_spending'][$category])) {
            $dailyCeilingData['daily_spending'][$category] = $item['total_spent'];
        }
    }

    // Calculate utilization
    $totalSpent = array_sum($dailyCeilingData['daily_spending']);
    $dailyCeilingData['utilization_percentage'] = $dailyCeilingData['current_ceiling'] > 0 ? 
        round(($totalSpent / $dailyCeilingData['current_ceiling']) * 100, 1) : 0;

} catch (Exception $e) {
    error_log("Daily ceiling data error: " . $e->getMessage());
    // Provide default data on error
    $hasBudget = false;
    $recommendedCeiling = 0;
    $totalSpent = 0;
}

$currentPage = 'daily-ceiling';
$pageTitle = 'Daily Ceiling Management';
$pageDescription = 'Monitor and manage daily spending limits and category breakdowns.';

// Set header actions
$headerActions = '
<button id="set-ceiling" class="px-6 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white hover:from-indigo-700 hover:to-purple-700 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
  <i class="fas fa-edit mr-2"></i>Set Ceiling
</button>
<button id="refresh-data" class="px-6 py-3 rounded-xl border-2 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 transition-all duration-300 transform hover:scale-105">
  <i class="fas fa-sync-alt mr-2"></i>Refresh
</button>
';

// Set page content
$pageContent = '
<style>
  .card { background: #fff; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid rgba(255,255,255,0.2); }
  .stat-card { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 1px solid rgba(148, 163, 184, 0.1); }
  .stat-card:hover { background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%); transform: translateY(-2px); }
  .backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.8); display: none; align-items: center; justify-content: center; z-index: 9999; backdrop-filter: blur(8px); }
  .backdrop.show { display: flex !important; animation: fadeIn 0.3s ease-out; }
  .modal-content { background: #fff; border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); max-width: 90vw; width: 600px; transform: scale(0.9); transition: transform 0.3s ease; }
  .backdrop.show .modal-content { transform: scale(1); }
  @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
  
  /* Ensure modal is above everything */
  #ceiling-modal { z-index: 9999 !important; }
  #ceiling-modal .modal-content { z-index: 10000 !important; }
</style>

<div class="min-h-screen bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 p-6">
  <div class="max-w-7xl mx-auto space-y-6">
    
    <!-- Header Section -->
    <div class="text-center mb-8">
      <h1 class="text-4xl font-bold text-slate-800 mb-2">Daily Ceiling Management</h1>
      <p class="text-xl text-slate-600">Smart spending limits that adapt to your budget</p>
      <div class="mt-4 text-sm text-slate-500">
        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full">Budget: ₱' . number_format($dailyCeilingData['remaining_budget'], 2) . '</span>
        <span id="header-ceiling-display" class="bg-green-100 text-green-800 px-3 py-1 rounded-full ml-2">Ceiling: ₱' . number_format($dailyCeilingData['current_ceiling'], 2) . '</span>
        <span class="bg-purple-100 text-purple-800 px-3 py-1 rounded-full ml-2">Used: ' . number_format($dailyCeilingData['utilization_percentage'], 1) . '%</span>
      </div>
    </div>
    
    ' . (!$hasBudget ? '
    <!-- Budget Requirement Prompt -->
    <div class="max-w-4xl mx-auto mb-8">
      <div class="card p-8 text-center border-2 border-amber-200 bg-gradient-to-br from-amber-50 to-orange-50">
        <div class="w-20 h-20 rounded-full bg-amber-100 grid place-items-center mx-auto mb-6">
          <i class="fas fa-exclamation-triangle text-3xl text-amber-600"></i>
        </div>
        <h2 class="text-2xl font-bold text-amber-800 mb-4">Budget Required</h2>
        <p class="text-lg text-amber-700 mb-6 max-w-2xl mx-auto">
          You need to set up your budget first before you can manage daily ceilings. 
          Daily ceilings are calculated as a percentage of your total available budget.
        </p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
          <a href="budget.php" class="px-8 py-4 rounded-xl bg-gradient-to-r from-amber-600 to-orange-600 text-white hover:from-amber-700 hover:to-orange-700 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl font-semibold">
            <i class="fas fa-wallet mr-2"></i>Set Up Budget
          </a>
          <button onclick="location.reload()" class="px-6 py-4 rounded-xl border-2 border-amber-300 hover:border-amber-400 hover:bg-amber-50 text-amber-700 hover:text-amber-800 transition-all duration-300 font-semibold">
            <i class="fas fa-sync-alt mr-2"></i>Refresh
          </button>
        </div>
        <div class="mt-6 p-4 bg-white/50 rounded-xl border border-amber-200">
          <p class="text-sm text-amber-600">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Tip:</strong> Once you add funding sources in the Budget section, you can return here to set your daily spending limits.
          </p>
        </div>
      </div>
    </div>
    ' : '') . '
    
    ' . ($hasBudget ? '
    <!-- Key Metrics Dashboard -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-blue-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-chart-pie text-blue-600 text-xl"></i>
        </div>
        <div id="current-ceiling-amount" class="text-2xl font-bold text-blue-600 mb-1">₱' . number_format($dailyCeilingData['current_ceiling'], 2) . '</div>
        <div class="text-sm text-slate-600">Current Ceiling</div>
        <div class="text-xs text-blue-600 mt-1">2% of total budget</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-green-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-coins text-green-600 text-xl"></i>
        </div>
        <div id="total-budget-amount" class="text-2xl font-bold text-green-600 mb-1">₱' . number_format($dailyCeilingData['remaining_budget'], 2) . '</div>
        <div class="text-sm text-slate-600">Total Budget</div>
        <div class="text-xs text-green-600 mt-1">Available funds</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-purple-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-calculator text-purple-600 text-xl"></i>
        </div>
        <div id="recommended-ceiling-amount" class="text-2xl font-bold text-purple-600 mb-1">₱' . number_format($recommendedCeiling, 2) . '</div>
        <div class="text-sm text-slate-600">Recommended</div>
        <div class="text-xs text-purple-600 mt-1">Auto-calculated</div>
      </div>
      
      <div class="stat-card p-6 rounded-2xl text-center">
        <div class="w-12 h-12 rounded-xl bg-orange-100 grid place-items-center mx-auto mb-3">
          <i class="fas fa-percentage text-orange-600 text-xl"></i>
        </div>
        <div id="utilization-percentage" class="text-2xl font-bold text-orange-600 mb-1">' . number_format($dailyCeilingData['utilization_percentage'], 1) . '%</div>
        <div class="text-sm text-slate-600">Utilization</div>
        <div class="text-xs text-orange-600 mt-1">Today\'s spending</div>
      </div>
    </div>
    
    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
      
      <!-- Left Column - Charts and Analytics -->
      <section class="xl:col-span-2 space-y-6">
        
        <!-- Daily Ceiling Overview -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-green-100 grid place-items-center">
              <i class="fas fa-chart-pie text-green-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Daily Ceiling Overview</h3>
              <p class="text-sm text-slate-600">Current spending limits and utilization</p>
            </div>
          </div>
          
          <!-- Progress Bar -->
          <div class="space-y-4">
            <div class="flex justify-between items-center">
              <span class="text-lg font-semibold text-slate-700">Daily Spending Progress</span>
              <span class="text-lg font-bold text-slate-800">₱' . number_format($totalSpent, 2) . ' / ₱' . number_format($dailyCeilingData['current_ceiling'], 2) . '</span>
            </div>
            
            <div class="relative">
              <div class="w-full bg-slate-200 rounded-full h-4 overflow-hidden shadow-inner">
                <div class="h-4 rounded-full transition-all duration-1000 ease-out shadow-lg ' . 
                  ($dailyCeilingData['utilization_percentage'] > 80 ? 'bg-gradient-to-r from-red-500 to-red-600' : 
                   ($dailyCeilingData['utilization_percentage'] > 60 ? 'bg-gradient-to-r from-orange-500 to-orange-600' : 
                    'bg-gradient-to-r from-green-500 to-emerald-500')) . '" 
                  style="width: ' . min($dailyCeilingData['utilization_percentage'], 100) . '%">
                </div>
              </div>
            </div>
            
            <!-- Status Message -->
            <div class="text-center p-4 rounded-2xl ' . 
              ($dailyCeilingData['utilization_percentage'] > 80 ? 'bg-red-50 border border-red-200' : 
               ($dailyCeilingData['utilization_percentage'] > 60 ? 'bg-orange-50 border border-orange-200' : 
                'bg-green-50 border border-green-200')) . '">
              <div class="flex items-center justify-center gap-2 text-sm font-medium ' . 
                ($dailyCeilingData['utilization_percentage'] > 80 ? 'text-red-700' : 
                 ($dailyCeilingData['utilization_percentage'] > 60 ? 'text-orange-700' : 'text-green-700')) . '">
                ' . ($dailyCeilingData['utilization_percentage'] > 80 ? '⚠️ High utilization - Consider reducing spending' : 
                     ($dailyCeilingData['utilization_percentage'] > 60 ? '⚠️ Moderate utilization - Monitor closely' : '✅ Healthy spending level - Good job!')) . '
              </div>
            </div>
          </div>
        </div>
        
        <!-- Category Breakdown -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-purple-100 grid place-items-center">
              <i class="fas fa-chart-pie text-purple-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Category Breakdown</h3>
              <p class="text-sm text-slate-600">Spending distribution by assistance type</p>
            </div>
          </div>
          
          <div class="space-y-4">
            ' . implode('', array_map(function($category) use ($dailyCeilingData) {
              $icons = [
                'medicine' => 'fas fa-pills text-pink-500',
                'hospitalization' => 'fas fa-hospital text-red-500',
                'educational' => 'fas fa-graduation-cap text-blue-500',
                'burial' => 'fas fa-cross text-purple-500',
                'subsistence' => 'fas fa-utensils text-orange-500'
              ];
              
              $icon = $icons[$category['category_name']] ?? 'fas fa-circle text-slate-500';
              $percentage = ($category['total_amount'] > 0 && $dailyCeilingData['current_ceiling'] > 0) ? round(($category['total_amount'] / $dailyCeilingData['current_ceiling']) * 100, 1) : 0;
              
              return '
              <div class="flex items-center justify-between p-4 bg-slate-50 rounded-xl hover:bg-slate-100 transition-colors">
                <div class="flex items-center">
                  <div class="w-10 h-10 rounded-xl bg-white grid place-items-center mr-4 shadow-sm">
                    <i class="' . $icon . ' text-lg"></i>
                  </div>
                  <div>
                    <div class="font-semibold text-slate-800">' . ucfirst($category['category_name']) . '</div>
                    <div class="text-sm text-slate-600">₱' . number_format($category['total_amount'], 2) . ' spent</div>
                  </div>
                </div>
                <div class="text-right">
                  <div class="font-bold text-slate-800 text-lg">' . $percentage . '%</div>
                  <div class="text-sm text-slate-600">of daily ceiling</div>
                </div>
              </div>';
            }, array_map(function($key, $value) {
              return ['category_name' => $key, 'total_amount' => $value];
            }, array_keys($dailyCeilingData['daily_spending']), $dailyCeilingData['daily_spending']))) . '
          </div>
        </div>
      </section>
      
      <!-- Right Sidebar -->
      <aside class="space-y-6">
        
        <!-- Quick Actions -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-indigo-100 grid place-items-center">
              <i class="fas fa-bolt text-indigo-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Quick Actions</h3>
              <p class="text-sm text-slate-600">Manage your daily ceiling</p>
            </div>
          </div>
          
          <div class="space-y-3">
            <button id="auto-calculate" class="w-full p-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition-colors flex items-center gap-3">
              <i class="fas fa-calculator text-lg"></i>
              <span>Auto-Calculate (2% of Budget)</span>
            </button>
            
            <button id="refresh-data" class="w-full p-3 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors flex items-center gap-3">
              <i class="fas fa-sync-alt text-lg"></i>
              <span>Refresh Data</span>
            </button>
          </div>
        </div>
        
        <!-- Budget Impact Analysis -->
        <div class="card p-6">
          <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-blue-100 grid place-items-center">
              <i class="fas fa-chart-line text-blue-600"></i>
            </div>
            <div>
              <h3 class="text-lg font-semibold text-slate-800">Budget Impact</h3>
              <p class="text-sm text-slate-600">Monthly and annual projections</p>
            </div>
          </div>
          
          <div class="space-y-4">
            <div class="text-center p-4 bg-slate-50 rounded-xl">
              <div class="text-2xl font-bold text-blue-600 mb-1">₱' . number_format($recommendedCeiling * 30, 2) . '</div>
              <div class="text-sm text-slate-600">Monthly Impact (30 days)</div>
            </div>
            
            <div class="text-center p-4 bg-slate-50 rounded-xl">
              <div class="text-2xl font-bold text-blue-600 mb-1">₱' . number_format($recommendedCeiling * 365, 2) . '</div>
              <div class="text-sm text-slate-600">Annual Impact (365 days)</div>
            </div>
            
            <div class="text-center p-4 bg-slate-50 rounded-xl">
              <div class="text-2xl font-bold text-blue-600 mb-1">2%</div>
              <div class="text-sm text-slate-600">Daily Budget Usage</div>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</div>
    ' : '') . '

' . ($hasBudget ? '
<!-- Set Ceiling Modal -->
<div id="ceiling-modal" class="backdrop">
  <div class="modal-content w-[600px] max-w-[92vw] bg-white">
    <div class="p-8">
      <div class="flex items-center justify-between mb-8">
        <div class="flex items-center gap-4">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-500 grid place-items-center">
            <i class="fas fa-edit text-xl text-white"></i>
          </div>
          <h3 class="text-2xl font-bold text-slate-800">Set Daily Ceiling</h3>
        </div>
        <button id="close-modal" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 transition-colors grid place-items-center">
          <i class="fas fa-times text-slate-600"></i>
        </button>
      </div>
      
      <div class="space-y-6">
        <div class="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl border border-blue-200">
          <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-blue-100 grid place-items-center">
              <i class="fas fa-info-circle text-blue-600"></i>
            </div>
            <div class="text-sm text-blue-700">
              <strong>Current Status:</strong> ₱' . number_format($dailyCeilingData['current_ceiling'], 2) . ' daily ceiling with ₱' . number_format($totalSpent, 2) . ' spent today
            </div>
          </div>
        </div>
        
        <div>
          <label class="block text-sm font-semibold text-slate-700 mb-3">Daily Ceiling Amount (PHP)</label>
          <input id="ceiling-input" type="number" min="0" max="' . $dailyCeilingData['remaining_budget'] . '" step="100" value="' . $dailyCeilingData['current_ceiling'] . '" 
                 class="w-full px-4 py-4 border-2 border-slate-200 rounded-2xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all duration-300 text-lg font-medium" 
                 placeholder="Enter ceiling amount">
          <div class="flex items-center justify-between mt-3 text-sm text-slate-600">
            <span>Maximum: ₱' . number_format($dailyCeilingData['remaining_budget'], 2) . '</span>
            <span><span id="ceiling-percentage" class="font-semibold text-indigo-600">0%</span> of total budget</span>
          </div>
        </div>
        
        <div class="p-4 bg-gradient-to-r from-amber-50 to-orange-50 rounded-2xl border border-amber-200">
          <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-amber-100 grid place-items-center flex-shrink-0">
              <i class="fas fa-exclamation-triangle text-amber-600"></i>
            </div>
            <div class="text-sm text-amber-700">
              <strong>Note:</strong> Daily ceiling should not exceed your total budget. Recommended range: 1-5% of total budget for sustainable operations.
            </div>
          </div>
        </div>
      </div>
      
      <div class="mt-8 flex justify-end gap-4">
        <button id="cancel-modal" class="px-6 py-3 rounded-xl border-2 border-slate-200 hover:border-indigo-300 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 transition-all duration-300">
          Cancel
        </button>
        <button id="save-ceiling" class="px-6 py-3 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white hover:from-indigo-700 hover:to-purple-700 transition-all duration-300 transform hover:scale-105 shadow-lg">
          <i class="fas fa-save mr-2"></i>Save Ceiling
        </button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  console.log("🚀 Daily Ceiling page loaded");
  
  // Get elements
  const setCeilingBtn = document.getElementById("set-ceiling");
  const ceilingModal = document.getElementById("ceiling-modal");
  const saveCeilingBtn = document.getElementById("save-ceiling");
  const ceilingInput = document.getElementById("ceiling-input");
  const ceilingPercentage = document.getElementById("ceiling-percentage");
  const autoCalculateBtn = document.getElementById("auto-calculate");
  const refreshDataBtn = document.getElementById("refresh-data");
  const closeModalBtn = document.getElementById("close-modal");
  const cancelModalBtn = document.getElementById("cancel-modal");
  
  // Debug: Log all elements
  console.log("Set Ceiling Button:", setCeilingBtn);
  console.log("Ceiling Modal:", ceilingModal);
  console.log("Save Ceiling Button:", saveCeilingBtn);
  console.log("Ceiling Input:", ceilingInput);
  
  // Open modal
  if (setCeilingBtn) {
    setCeilingBtn.addEventListener("click", () => {
      console.log("Set Ceiling button clicked");
      console.log("Modal element:", ceilingModal);
      ceilingModal.classList.add("show");
      console.log("Modal classes after adding show:", ceilingModal.className);
      if (ceilingInput) {
        setTimeout(() => {
          ceilingInput.focus();
          ceilingInput.select();
        }, 100);
      }
    });
  } else {
    console.error("Set Ceiling button not found!");
  }
  
  // Close modal
  function closeModal() {
    ceilingModal.classList.remove("show");
  }
  
  if (closeModalBtn) closeModalBtn.addEventListener("click", closeModal);
  if (cancelModalBtn) cancelModalBtn.addEventListener("click", closeModal);
  
  // Close modal when clicking backdrop
  ceilingModal.addEventListener("click", (e) => {
    if (e.target === ceilingModal) closeModal();
  });
  
  // Close modal with Escape key
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && ceilingModal.classList.contains("show")) closeModal();
  });
  
  // Calculate percentage in real-time
  if (ceilingInput && ceilingPercentage) {
    ceilingInput.addEventListener("input", function() {
      const value = +this.value || 0;
      const totalBudget = ' . $dailyCeilingData['remaining_budget'] . ';
      const percentage = totalBudget > 0 ? ((value / totalBudget) * 100).toFixed(1) : 0;
      ceilingPercentage.textContent = percentage + "%";
    });
  }
  
  // Auto-calculate daily ceiling
  if (autoCalculateBtn) {
    autoCalculateBtn.addEventListener("click", async () => {
      try {
        const totalBudget = ' . $dailyCeilingData['remaining_budget'] . ';
        const recommendedCeiling = Math.round(totalBudget * 0.02);
        
        const response = await fetch("api/assistance_api.php?action=update_ceiling", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ceiling_amount: recommendedCeiling })
        });
        
        const result = await response.json();
        
        if (result.status === 200) {
          showToast("success", "Auto-Update Complete", "Daily ceiling auto-updated to ₱" + recommendedCeiling.toLocaleString("en-PH"));
          
          // Update the current page display immediately
          updateCurrentCeilingDisplay(recommendedCeiling);
          
          // Refresh all data without page reload
          refreshAllData();
        } else {
          throw new Error(result.message || "Failed to update ceiling");
        }
      } catch (error) {
        console.error("Auto-calculate error:", error);
        alert("Failed to auto-update ceiling. Please try again.");
      }
    });
  }
  
  // Save ceiling manually
  if (saveCeilingBtn && ceilingInput) {
    saveCeilingBtn.addEventListener("click", async () => {
      try {
        const amount = +ceilingInput.value;
        const totalBudget = ' . $dailyCeilingData['remaining_budget'] . ';
        
        if (!amount || amount <= 0) {
          alert("Please enter a valid amount greater than 0");
          ceilingInput.focus();
          return;
        }
        
        if (amount > totalBudget) {
          alert("Daily ceiling cannot exceed total budget");
          ceilingInput.focus();
          return;
        }
        
        saveCeilingBtn.disabled = true;
        saveCeilingBtn.innerHTML = "Saving...";
        
        const response = await fetch("api/assistance_api.php?action=update_ceiling", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ ceiling_amount: amount })
        });
        
        const result = await response.json();
        
        if (result.status === 200) {
          showToast("success", "Update Complete", "Daily ceiling updated to ₱" + amount.toLocaleString("en-PH"));
          
          // Update the current page display immediately
          updateCurrentCeilingDisplay(amount);
          
          closeModal();
          
          // Refresh all data without page reload
          refreshAllData();
        } else {
          throw new Error(result.message || "Failed to update ceiling");
        }
      } catch (error) {
        console.error("Save ceiling error:", error);
        alert("Failed to update ceiling. Please try again.");
        saveCeilingBtn.disabled = false;
        saveCeilingBtn.innerHTML = "Save Ceiling";
      }
    });
  }
  
  // Refresh data
  if (refreshDataBtn) {
    refreshDataBtn.addEventListener("click", async () => {
      try {
        refreshDataBtn.disabled = true;
        refreshDataBtn.innerHTML = "Refreshing...";
        
        const response = await fetch("api/assistance_api.php?action=daily_ceiling");
        const data = await response.json();
        
        if (data.status === 200) {
          showToast("success", "Data Refreshed", "Daily ceiling data refreshed successfully");
          refreshAllData();
        } else {
          throw new Error("Failed to fetch updated data");
        }
      } catch (error) {
        console.error("Refresh error:", error);
        alert("Failed to refresh data. Please try again.");
        refreshDataBtn.disabled = false;
        refreshDataBtn.innerHTML = "Refresh Data";
      }
    });
  }
  
  // Function to update current ceiling display immediately
  function updateCurrentCeilingDisplay(newCeiling) {
    // Update the header display
    const headerCeilingDisplay = document.getElementById("header-ceiling-display");
    if (headerCeilingDisplay) {
      headerCeilingDisplay.textContent = "Ceiling: ₱" + newCeiling.toLocaleString("en-PH");
    }
    
    // Update the current ceiling value in the stats
    const currentCeilingValue = document.getElementById("current-ceiling-amount");
    if (currentCeilingValue) {
      currentCeilingValue.textContent = "₱" + newCeiling.toLocaleString("en-PH");
    }
    
    // Update the current status text
    const currentStatus = document.querySelector(".text-sm.text-blue-700 strong");
    if (currentStatus) {
      const nextElement = currentStatus.nextSibling;
      if (nextElement && nextElement.textContent.includes("daily ceiling")) {
        nextElement.textContent = " ₱" + newCeiling.toLocaleString("en-PH") + " daily ceiling";
      }
    }
    
    // Notify other tabs/windows about the update
    if (typeof BroadcastChannel !== "undefined") {
      const channel = new BroadcastChannel("daily_ceiling_updates");
      channel.postMessage({
        type: "ceiling_updated",
        newCeiling: newCeiling,
        timestamp: Date.now()
      });
    }
    
    // Also try localStorage for broader compatibility
    localStorage.setItem("daily_ceiling_updated", JSON.stringify({
      newCeiling: newCeiling,
      timestamp: Date.now()
    }));
  }
  
  // Function to refresh all data without page reload
  async function refreshAllData() {
    try {
      const response = await fetch("api/assistance_api.php?action=daily_ceiling_data");
      const result = await response.json();
      
      if (result.status === 200) {
        updateAllDisplays(result.data);
      } else {
        throw new Error("Failed to fetch updated data");
      }
    } catch (error) {
      console.error("Error refreshing data:", error);
      showToast("error", "Refresh Failed", "Failed to refresh data. Please try again.");
    }
  }
  
  // Function to update all displays with new data
  function updateAllDisplays(data) {
    // Update current ceiling
    const currentCeilingElement = document.getElementById("current-ceiling-amount");
    if (currentCeilingElement) {
      currentCeilingElement.textContent = "₱" + data.current_ceiling.toLocaleString("en-PH");
    }
    
    // Update total budget
    const totalBudgetElement = document.getElementById("total-budget-amount");
    if (totalBudgetElement) {
      totalBudgetElement.textContent = "₱" + data.total_budget.toLocaleString("en-PH");
    }
    
    // Update recommended ceiling
    const recommendedCeilingElement = document.getElementById("recommended-ceiling-amount");
    if (recommendedCeilingElement) {
      recommendedCeilingElement.textContent = "₱" + data.recommended_ceiling.toLocaleString("en-PH");
    }
    
    // Update utilization percentage
    const utilizationElement = document.getElementById("utilization-percentage");
    if (utilizationElement) {
      utilizationElement.textContent = data.utilization_percentage + "%";
    }
    
    // Update progress bar
    const progressBar = document.querySelector(".progress-bar");
    if (progressBar) {
      progressBar.style.width = data.utilization_percentage + "%";
      progressBar.setAttribute("aria-valuenow", data.utilization_percentage);
    }
    
    // Update progress text
    const progressText = document.querySelector(".progress-text");
    if (progressText) {
      progressText.textContent = "₱" + data.total_spent.toLocaleString("en-PH") + " of ₱" + data.current_ceiling.toLocaleString("en-PH");
    }
    
    // Update category spending
    updateCategorySpending(data.category_spending);
    
    // Update header ceiling display
    const headerCeilingDisplay = document.getElementById("header-ceiling-display");
    if (headerCeilingDisplay) {
      headerCeilingDisplay.textContent = "Ceiling: ₱" + data.current_ceiling.toLocaleString("en-PH");
    }
    
    // Update last updated timestamp
    const lastUpdatedElement = document.querySelector(".text-xs.text-slate-500");
    if (lastUpdatedElement && lastUpdatedElement.textContent.includes("Last updated:")) {
      lastUpdatedElement.textContent = "Last updated: " + new Date(data.generated_at).toLocaleString("en-US", {
        month: "short",
        day: "numeric",
        hour: "numeric",
        minute: "2-digit"
      });
    }
  }
  
  // Function to update category spending display
  function updateCategorySpending(categorySpending) {
    const categoryContainer = document.querySelector(".space-y-3");
    if (!categoryContainer) return;
    
    // Clear existing category items
    const existingItems = categoryContainer.querySelectorAll(".category-item");
    existingItems.forEach(item => item.remove());
    
    // Add new category items
    categorySpending.forEach(category => {
      if (category.total_spent > 0) {
        const categoryItem = document.createElement("div");
        categoryItem.className = "category-item flex items-center justify-between p-3 bg-slate-50 rounded-lg";
        
        const icons = {
          "Medicine": "fas fa-pills text-pink-500",
          "Hospitalization": "fas fa-hospital text-red-500",
          "Educational": "fas fa-graduation-cap text-blue-500",
          "Burial": "fas fa-cross text-purple-500",
          "Subsistence": "fas fa-home text-orange-500"
        };
        
        const icon = icons[category.category_name] || "fas fa-circle text-slate-500";
        
        categoryItem.innerHTML = `
          <div class="flex items-center">
            <div class="w-8 h-8 rounded-lg bg-white grid place-items-center mr-3 shadow-sm">
              <i class="${icon}"></i>
            </div>
            <span class="font-medium text-slate-800">${category.category_name}</span>
          </div>
          <span class="font-semibold text-slate-800">₱${category.total_spent.toLocaleString("en-PH")}</span>
        `;
        
        categoryContainer.appendChild(categoryItem);
      }
    });
  }
  
  // Toast notification function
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
    
    toast.innerHTML = `
      <div class="flex items-start gap-3">
        <div class="flex-shrink-0">
          <i class="fas fa-${type === "success" ? "check-circle" : type === "error" ? "exclamation-circle" : type === "warning" ? "exclamation-triangle" : "info-circle"} text-lg"></i>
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
  
  // Auto-refresh data every 30 seconds
  setInterval(refreshAllData, 30000);
  
  // Listen for updates from other tabs/windows
  if (typeof BroadcastChannel !== "undefined") {
    const channel = new BroadcastChannel("daily_ceiling_updates");
    channel.addEventListener("message", (event) => {
      if (event.data.type === "ceiling_updated") {
        showToast("info", "Ceiling Updated", "Daily ceiling was updated in another tab");
        refreshAllData();
      }
    });
  }
  
  // Listen for localStorage changes (for broader compatibility)
  window.addEventListener("storage", (event) => {
    if (event.key === "daily_ceiling_updated") {
      showToast("info", "Ceiling Updated", "Daily ceiling was updated in another tab");
      refreshAllData();
    }
  });
  
});
</script>
' : '');

require_once 'views/layout.php';
?>
