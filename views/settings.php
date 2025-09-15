<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/SettingsController.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    try {
        $controller = new SettingsController();
        $input = json_decode(file_get_contents('php://input'), true);
        
        switch ($_GET['action']) {
            case 'save':
                $result = $controller->saveSettings($input);
                echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
                exit;
                
            case 'reset':
                $result = $controller->resetToDefaults();
                echo json_encode(['success' => true, 'message' => 'Settings reset to defaults successfully']);
                exit;
                
            case 'reset_transactions':
                if (isset($input['confirm']) && $input['confirm']) {
                    $result = $controller->resetTransactions();
                    echo json_encode(['success' => true, 'message' => 'All transactions have been reset successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Confirmation required']);
                }
                exit;
                
            case 'reset_all_data':
                if (isset($input['confirm']) && $input['confirm']) {
                    $result = $controller->resetAllData();
                    echo json_encode(['success' => true, 'message' => 'All data has been reset successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Confirmation required']);
                }
                exit;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Get settings data from controller
$controller = new SettingsController();
$settingsData = $controller->getSettingsData();

$currentPage = 'settings';
$pageTitle = 'System Settings';
$pageDescription = 'Configure system parameters and assistance categories.';

// Set header actions
$headerActions = '
<button id="save-settings" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
  <i class="fas fa-save mr-2"></i>Save Settings
</button>
<button id="reset-settings" class="px-4 py-2 rounded-lg border hover:bg-slate-50 text-sm">
  <i class="fas fa-undo mr-2"></i>Reset to Default
</button>
';

// Start output buffering to capture content
ob_start();
?>

<!-- Settings Page Content -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <!-- Center column -->
  <section class="xl:col-span-2 flex flex-col items-center space-y-6">
    <!-- System Settings -->
    <div class="card p-6 w-full max-w-4xl">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 grid place-items-center">
          <i class="fas fa-cog"></i>
        </div>
        <div>
          <h3 class="font-semibold text-slate-800">System Settings</h3>
          <p class="text-xs text-slate-500">Basic system configuration and preferences</p>
        </div>
      </div>
      
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-2">Organization Name</label>
          <input type="text" id="org-name" value="<?= htmlspecialchars($settingsData['system_settings']['organization_name']) ?>" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-2">System Title</label>
          <input type="text" id="system-title" value="<?= htmlspecialchars($settingsData['system_settings']['system_title']) ?>" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Currency</label>
            <select id="currency" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="PHP" <?= ($settingsData['system_settings']['currency'] == 'PHP' ? 'selected' : '') ?>>PHP</option>
              <option value="USD">USD</option>
              <option value="EUR">EUR</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Currency Symbol</label>
            <input type="text" id="currency-symbol" value="<?= htmlspecialchars($settingsData['system_settings']['currency_symbol']) ?>" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
          </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Timezone</label>
            <select id="timezone" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="Asia/Manila" <?= ($settingsData['system_settings']['timezone'] == 'Asia/Manila' ? 'selected' : '') ?>>Asia/Manila</option>
              <option value="UTC">UTC</option>
              <option value="America/New_York">America/New_York</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Date Format</label>
            <select id="date-format" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="Y-m-d" <?= ($settingsData['system_settings']['date_format'] == 'Y-m-d' ? 'selected' : '') ?>>Y-m-d</option>
              <option value="d/m/Y">d/m/Y</option>
              <option value="m/d/Y">m/d/Y</option>
            </select>
          </div>
        </div>
        
        <!-- Notification Settings -->
        <div class="border-t pt-4 mt-4">
          <h4 class="text-sm font-medium text-slate-700 mb-3">Notification Settings</h4>
          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <div>
                <label class="text-sm font-medium text-slate-700">Email Notifications</label>
                <p class="text-xs text-slate-500">Receive email alerts for important events</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="email-notifications" class="sr-only peer" <?= ($settingsData['system_settings']['email_notifications'] ?? true ? 'checked' : '') ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
            
            <div class="flex items-center justify-between">
              <div>
                <label class="text-sm font-medium text-slate-700">Budget Alerts</label>
                <p class="text-xs text-slate-500">Get notified when budget limits are reached</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="budget-alerts" class="sr-only peer" <?= ($settingsData['system_settings']['budget_alerts'] ?? true ? 'checked' : '') ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
            
            <div class="flex items-center justify-between">
              <div>
                <label class="text-sm font-medium text-slate-700">Daily Reports</label>
                <p class="text-xs text-slate-500">Receive daily summary reports</p>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" id="daily-reports" class="sr-only peer" <?= ($settingsData['system_settings']['daily_reports'] ?? false ? 'checked' : '') ?>>
                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>


    <!-- Daily Ceiling Settings -->
    <div class="card p-6 w-full max-w-4xl">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 grid place-items-center">
          <i class="fas fa-chart-pie"></i>
        </div>
        <div>
          <h3 class="font-semibold text-slate-800">Daily Ceiling Settings</h3>
          <p class="text-xs text-slate-500">Configure daily spending limits and reset frequency</p>
        </div>
      </div>
      
      <div class="space-y-4">
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Daily Ceiling Amount</label>
            <div class="relative">
              <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500">₱</span>
              <input type="number" id="daily-ceiling" value="<?= $settingsData['daily_ceiling']['ceiling_amount'] ?? 50000 ?>" min="0" step="100" class="pl-8 w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Reset Frequency</label>
            <select id="ceiling-reset" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="daily" <?= (($settingsData['daily_ceiling']['reset_frequency'] ?? 'daily') == 'daily' ? 'selected' : '') ?>>Daily</option>
              <option value="weekly" <?= (($settingsData['daily_ceiling']['reset_frequency'] ?? 'daily') == 'weekly' ? 'selected' : '') ?>>Weekly</option>
              <option value="monthly" <?= (($settingsData['daily_ceiling']['reset_frequency'] ?? 'daily') == 'monthly' ? 'selected' : '') ?>>Monthly</option>
            </select>
          </div>
        </div>
        
        <div class="bg-blue-50 rounded-lg p-4">
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-blue-800">Today\'s Total Approved</span>
            <span id="today-total-approved" class="text-lg font-bold text-blue-600">₱0.00</span>
          </div>
          <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-blue-800">Total Daily Ceiling</span>
            <span id="total-daily-ceiling" class="text-lg font-bold text-blue-600">₱<?= number_format($settingsData['daily_ceiling']['ceiling_amount'] ?? 50000, 2) ?></span>
          </div>
          <div class="w-full bg-blue-200 rounded-full h-3">
            <div id="ceiling-utilization-bar" class="bg-blue-600 h-3 rounded-full transition-all duration-500" style="width: 0%"></div>
          </div>
          <div id="ceiling-utilization-text" class="text-xs text-blue-600 mt-1">0% of daily ceiling used</div>
          
          <!-- Real-time status indicator -->
          <div class="mt-3 pt-3 border-t border-blue-200">
            <div class="flex items-center justify-between">
              <span class="text-xs text-blue-700">Status:</span>
              <span id="ceiling-status" class="text-xs font-medium text-blue-600">✅ Within limits</span>
            </div>
            <div class="flex items-center justify-between mt-1">
              <span class="text-xs text-blue-700">Last Updated:</span>
              <span id="ceiling-last-updated" class="text-xs text-blue-600"><?= date('g:i:s A') ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>


  </section>

  <!-- Right column -->
  <aside class="space-y-6">
    <!-- Quick Actions -->
    <div class="card p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 grid place-items-center">
          <i class="fas fa-bolt"></i>
        </div>
        <h3 class="font-semibold text-slate-800">Quick Actions</h3>
      </div>
      
      <div class="space-y-3">
        <button id="save-settings-btn" class="w-full p-3 bg-indigo-50 text-indigo-700 rounded-lg hover:bg-indigo-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-save"></i>
            <div>
              <div class="font-medium">Save Settings</div>
              <div class="text-xs text-indigo-600">Apply all changes</div>
            </div>
          </div>
        </button>
        
        <button id="reset-settings-btn" class="w-full p-3 bg-orange-50 text-orange-700 rounded-lg hover:bg-orange-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-undo"></i>
            <div>
              <div class="font-medium">Reset to Default</div>
              <div class="text-xs text-orange-600">Restore original settings</div>
            </div>
          </div>
        </button>
        
      </div>
    </div>

    <!-- Data Management -->
    <div class="card p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-red-50 text-red-600 grid place-items-center">
          <i class="fas fa-database"></i>
        </div>
        <h3 class="font-semibold text-slate-800">Data Management</h3>
      </div>
      
      <div class="space-y-3">
        <button id="reset-transactions" class="w-full p-3 bg-orange-50 text-orange-700 rounded-lg hover:bg-orange-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-undo"></i>
            <div>
              <div class="font-medium">Reset Transactions</div>
              <div class="text-xs text-orange-600">Clear all transaction data</div>
            </div>
          </div>
        </button>
        
        <button id="reset-all-data" class="w-full p-3 bg-red-50 text-red-700 rounded-lg hover:bg-red-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-trash"></i>
            <div>
              <div class="font-medium">Reset All Data</div>
              <div class="text-xs text-red-600">Clear all system data</div>
            </div>
          </div>
        </button>
      </div>
    </div>


  </aside>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  // Save settings functionality
  const saveSettingsBtn = document.getElementById("save-settings");
  const saveSettingsBtn2 = document.getElementById("save-settings-btn");
  
  [saveSettingsBtn, saveSettingsBtn2].forEach(btn => {
    if (btn) {
      btn.addEventListener("click", async () => {
        try {
          // Collect all settings values
          const settings = {
            organization_name: document.getElementById("org-name").value,
            system_title: document.getElementById("system-title").value,
            currency: document.getElementById("currency").value,
            currency_symbol: document.getElementById("currency-symbol").value,
            timezone: document.getElementById("timezone").value,
            date_format: document.getElementById("date-format").value,
            email_notifications: document.getElementById("email-notifications").checked,
            budget_alerts: document.getElementById("budget-alerts").checked,
            daily_reports: document.getElementById("daily-reports").checked
          };
          
          // Make API call to save the settings
          const response = await fetch("settings.php?action=save", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(settings)
          });
          
          const result = await response.json();
          
          if (result.success) {
            showToast("success", "Settings Saved", "All settings have been updated successfully");
            // Refresh the page to show updated settings
            setTimeout(() => {
              location.reload();
            }, 1000);
          } else {
            throw new Error(result.message || "Failed to save settings");
          }
        } catch (error) {
          showToast("error", "Save Failed", "Failed to save settings. Please try again.");
        }
      });
    }
  });
  
  // Reset settings functionality
  const resetSettingsBtn = document.getElementById("reset-settings");
  const resetSettingsBtn2 = document.getElementById("reset-settings-btn");
  
  [resetSettingsBtn, resetSettingsBtn2].forEach(btn => {
    if (btn) {
      btn.addEventListener("click", async () => {
        if (confirm("Reset all settings to default values? This action cannot be undone.")) {
          try {
            const response = await fetch("settings.php?action=reset", {
              method: "POST",
              headers: {
                "Content-Type": "application/json"
              },
              body: JSON.stringify({})
            });
            
            const result = await response.json();
            
            if (result.success) {
              showToast("success", "Settings Reset", "Settings have been reset to default values");
              location.reload();
            } else {
              throw new Error(result.message || "Failed to reset settings");
            }
          } catch (error) {
            showToast("error", "Reset Failed", "Failed to reset settings. Please try again.");
          }
        }
      });
    }
  });
  
  // Other button functionalities
  
  // Data management functionality
  document.getElementById("reset-transactions").addEventListener("click", async () => {
    if (confirm("Are you sure you want to reset all transactions? This action cannot be undone and will delete all assistance requests, disbursements, and related data.")) {
      try {
        const response = await fetch("settings.php?action=reset_transactions", {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify({ confirm: true })
        });
        
        const result = await response.json();
        
        if (result.success) {
          showToast("success", "Transactions Reset", result.message || "All transactions have been reset successfully");
          setTimeout(() => {
            location.reload();
          }, 2000);
        } else {
          throw new Error(result.message || "Failed to reset transactions");
        }
      } catch (error) {
        showToast("error", "Reset Failed", "Failed to reset transactions. Please try again.");
      }
    }
  });
  
  document.getElementById("reset-all-data").addEventListener("click", async () => {
    if (confirm("Are you sure you want to reset ALL data? This will delete everything including funding sources, categories, and all transactions. This action cannot be undone!")) {
      if (confirm("This is your final warning. All data will be permanently deleted. Are you absolutely sure?")) {
        try {
          const response = await fetch("settings.php?action=reset_all_data", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify({ confirm: true })
          });
          
          const result = await response.json();
          
          if (result.success) {
            showToast("success", "All Data Reset", result.message || "All data has been reset successfully");
            setTimeout(() => {
              location.reload();
            }, 2000);
          } else {
            throw new Error(result.message || "Failed to reset all data");
          }
        } catch (error) {
          showToast("error", "Reset Failed", "Failed to reset all data. Please try again.");
        }
      }
    }
  });
  
  
  
  // Currency change handler
  document.getElementById("currency").addEventListener("change", function() {
    const currency = this.value;
    const symbolMap = {
      "PHP": "₱",
      "USD": "$",
      "EUR": "€"
    };
    
    document.getElementById("currency-symbol").value = symbolMap[currency] || "₱";
  });
  
  
  // Daily ceiling and category connection functionality
  const dailyCeilingInput = document.getElementById("daily-ceiling");
  const ceilingResetSelect = document.getElementById("ceiling-reset");
  
  if (dailyCeilingInput) {
    dailyCeilingInput.addEventListener("change", async function() {
      const newCeiling = parseFloat(this.value);
      if (newCeiling >= 0) {
        try {
          await updateDailyCeiling(newCeiling);
          showToast("success", "Daily Ceiling Updated", "Daily ceiling has been updated successfully");
          updateConnectionStatus();
          updateDailyCeilingDisplay();
        } catch (error) {
          showToast("error", "Update Failed", "Failed to update daily ceiling. Please try again.");
        }
      }
    });
  }
  
  if (ceilingResetSelect) {
    ceilingResetSelect.addEventListener("change", async function() {
      const resetFrequency = this.value;
      try {
        await updateCeilingResetFrequency(resetFrequency);
        showToast("success", "Reset Frequency Updated", "Ceiling reset frequency has been updated");
      } catch (error) {
        showToast("error", "Update Failed", "Failed to update reset frequency. Please try again.");
      }
    });
  }
  
  
  // Update daily ceiling display
  function updateDailyCeilingDisplay() {
    const todayTotalElement = document.getElementById("today-total-approved");
    const totalCeilingElement = document.getElementById("total-daily-ceiling");
    const utilizationBarElement = document.getElementById("ceiling-utilization-bar");
    const utilizationTextElement = document.getElementById("ceiling-utilization-text");
    const statusElement = document.getElementById("ceiling-status");
    const lastUpdatedElement = document.getElementById("ceiling-last-updated");
    
    if (todayTotalElement && totalCeilingElement) {
      const todayTotal = parseFloat(todayTotalElement.textContent.replace("₱", "").replace(/,/g, "")) || 0;
      const totalCeiling = parseFloat(totalCeilingElement.textContent.replace("₱", "").replace(/,/g, "")) || 0;
      const utilizationPercentage = totalCeiling > 0 ? (todayTotal / totalCeiling) * 100 : 0;
      
      if (utilizationBarElement) {
        utilizationBarElement.style.width = Math.min(utilizationPercentage, 100) + "%";
        // Update color based on utilization
        if (utilizationPercentage >= 100) {
          utilizationBarElement.className = "bg-red-500 h-3 rounded-full transition-all duration-500";
        } else if (utilizationPercentage >= 80) {
          utilizationBarElement.className = "bg-orange-500 h-3 rounded-full transition-all duration-500";
        } else {
          utilizationBarElement.className = "bg-green-500 h-3 rounded-full transition-all duration-500";
        }
      }
      
      if (utilizationTextElement) {
        utilizationTextElement.textContent = utilizationPercentage.toFixed(1) + "% of daily ceiling used";
      }
      
      if (statusElement) {
        if (utilizationPercentage >= 100) {
          statusElement.innerHTML = "⚠️ Exceeded";
          statusElement.className = "text-xs font-medium text-red-600";
        } else if (utilizationPercentage >= 80) {
          statusElement.innerHTML = "⚠️ High usage";
          statusElement.className = "text-xs font-medium text-orange-600";
        } else {
          statusElement.innerHTML = "✅ Within limits";
          statusElement.className = "text-xs font-medium text-green-600";
        }
      }
      
      if (lastUpdatedElement) {
        lastUpdatedElement.textContent = new Date().toLocaleTimeString();
      }
    }
  }
  
  
  
  // Initialize daily ceiling display
  updateDailyCeilingDisplay();
  
  // Load category connection data
  loadCategoryConnectionData();
  
  // Update connection status display
  function updateConnectionStatus() {
    const todayTotalElement = document.getElementById("today-total-approved");
    if (todayTotalElement) {
      // This would typically fetch updated data from the server
      // For now, we will just refresh the page to show updated values
      setTimeout(function() {
        location.reload();
      }, 1000);
    }
  }
  
  // Load category connection data from API
  async function loadCategoryConnectionData() {
    try {
      const response = await fetch("../api/assistance_api.php?action=daily_ceiling");
      if (response.ok) {
        const data = await response.json();
        if (data.success) {
          updateConnectionDisplay(data.data);
        }
      }
      
    } catch (error) {
      console.log("Failed to load connection data:", error);
    }
  }
  
  
  // API functions for updating settings
  async function updateDailyCeiling(amount) {
    const response = await fetch("../api/assistance_api.php?action=update_ceiling", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ ceiling_amount: amount })
    });
    
    if (!response.ok) {
      throw new Error("Failed to update daily ceiling");
    }
    
    return await response.json();
  }
  
  async function updateCeilingResetFrequency(frequency) {
    const response = await fetch("../api/assistance_api.php?action=update_ceiling_reset", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ reset_frequency: frequency })
    });
    
    if (!response.ok) {
      throw new Error("Failed to update reset frequency");
    }
    
    return await response.json();
  }
  
  
  // Update connection display
  function updateConnectionDisplay(data) {
    // Update daily ceiling display
    if (data.ceiling_amount && dailyCeilingInput) {
      dailyCeilingInput.value = data.ceiling_amount;
    }
    
    // Update total daily ceiling
    const totalCeilingElement = document.getElementById("total-daily-ceiling");
    if (totalCeilingElement && data.ceiling_amount) {
      totalCeilingElement.textContent = "₱" + parseFloat(data.ceiling_amount).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }
    
    // Update today total approved
    const todayTotalElement = document.getElementById("today-total-approved");
    if (todayTotalElement && data.today_total) {
      todayTotalElement.textContent = "₱" + parseFloat(data.today_total).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }
    
    // Update utilization bar
    updateUtilizationBar(data.ceiling_amount, data.today_total);
  }
  
  // Update utilization bar
  function updateUtilizationBar(ceiling, todayTotal) {
    const utilizationBar = document.getElementById("ceiling-utilization-bar");
    const utilizationText = document.getElementById("ceiling-utilization-text");
    
    if (utilizationBar && utilizationText && ceiling > 0) {
      const utilizationPercent = Math.min(100, (todayTotal / ceiling) * 100);
      utilizationBar.style.width = utilizationPercent + "%";
      utilizationText.textContent = utilizationPercent.toFixed(1) + "% of daily ceiling used";
    }
  }
  
  // Real-time updates for connection status
  function startRealTimeUpdates() {
    setInterval(async () => {
      try {
        const response = await fetch("../api/assistance_api.php?action=daily_ceiling");
        if (response.ok) {
          const data = await response.json();
          if (data.success) {
            updateConnectionDisplay(data.data);
          }
        }
      } catch (error) {
        console.log("Real-time update failed:", error);
      }
    }, 30000); // Update every 30 seconds
  }
  
  // Start real-time updates when page loads
  startRealTimeUpdates();
  
  // Missing functions for daily ceiling functionality
  async function updateDailyCeiling(newCeiling) {
    const response = await fetch("../api/assistance_api.php?action=update_ceiling", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ 
        ceiling_amount: newCeiling
      })
    });
    
    if (!response.ok) {
      throw new Error("Failed to update daily ceiling");
    }
    
    return await response.json();
  }
  
  async function updateCeilingResetFrequency(frequency) {
    const response = await fetch("../api/assistance_api.php?action=update_ceiling_reset", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ 
        reset_frequency: frequency
      })
    });
    
    if (!response.ok) {
      throw new Error("Failed to update reset frequency");
    }
    
    return await response.json();
  }
  
  function updateConnectionStatus() {
    // Update the connection status indicator
    const statusElement = document.getElementById("ceiling-status");
    if (statusElement) {
      statusElement.textContent = "✅ Connected";
      statusElement.className = "text-xs font-medium text-green-600";
    }
  }
  
  function updateDailyCeilingDisplay() {
    // Update the last updated timestamp
    const lastUpdatedElement = document.getElementById("ceiling-last-updated");
    if (lastUpdatedElement) {
      const now = new Date();
      lastUpdatedElement.textContent = now.toLocaleTimeString('en-US', { 
        hour: 'numeric', 
        minute: '2-digit', 
        second: '2-digit',
        hour12: true 
      });
    }
  }
});
</script>

<?php
// Capture the content and assign to pageContent for layout
$pageContent = ob_get_clean();

// Include the main layout
require_once __DIR__ . '/layout.php';
?>
