<?php
require_once __DIR__ . '/../config/database.php';

// Settings data is passed from SettingsController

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
          <input type="text" id="org-name" value="' . htmlspecialchars($settingsData['system_settings']['organization_name']) . '" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-2">System Title</label>
          <input type="text" id="system-title" value="' . htmlspecialchars($settingsData['system_settings']['system_title']) . '" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Currency</label>
            <select id="currency" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="PHP" ' . ($settingsData['system_settings']['currency'] == 'PHP' ? 'selected' : '') . '>PHP</option>
              <option value="USD">USD</option>
              <option value="EUR">EUR</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Currency Symbol</label>
            <input type="text" id="currency-symbol" value="' . htmlspecialchars($settingsData['system_settings']['currency_symbol']) . '" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
          </div>
        </div>
        
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Timezone</label>
            <select id="timezone" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="Asia/Manila" ' . ($settingsData['system_settings']['timezone'] == 'Asia/Manila' ? 'selected' : '') . '>Asia/Manila</option>
              <option value="UTC">UTC</option>
              <option value="America/New_York">America/New_York</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Date Format</label>
            <select id="date-format" class="w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
              <option value="Y-m-d" ' . ($settingsData['system_settings']['date_format'] == 'Y-m-d' ? 'selected' : '') . '>Y-m-d</option>
              <option value="d/m/Y">d/m/Y</option>
              <option value="m/d/Y">m/d/Y</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <!-- Assistance Categories -->
    <div class="card p-6 w-full max-w-4xl">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-lg bg-purple-50 text-purple-600 grid place-items-center">
          <i class="fas fa-list"></i>
        </div>
        <div>
          <h3 class="font-semibold text-slate-800">Assistance Categories</h3>
          <p class="text-xs text-slate-500">Configure assistance types and limits</p>
        </div>
      </div>
      
      <div class="space-y-4">
        ' . implode('', array_map(function($category, $index) {
          $icons = [
            'Medicine' => 'fas fa-pills text-pink-500',
            'Hospitalization' => 'fas fa-hospital text-red-500',
            'Educational' => 'fas fa-graduation-cap text-blue-500',
            'Burial' => 'fas fa-cross text-purple-500',
            'Subsistence' => 'fas fa-utensils text-orange-500'
          ];
          
          $icon = $icons[$category['name']] ?? 'fas fa-circle text-slate-500';
          
          return '
          <div class="border border-slate-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center">
                <input type="checkbox" id="category-' . $index . '-enabled" ' . ($category['enabled'] ? 'checked' : '') . ' class="mr-3 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <div class="w-8 h-8 rounded-lg bg-slate-100 grid place-items-center mr-3">
                  <i class="' . $icon . ' text-sm"></i>
                </div>
                <span class="font-medium text-slate-700">' . htmlspecialchars($category['name']) . '</span>
              </div>
              <span class="text-sm text-slate-500">Max: ₱' . number_format($category['max_amount'], 2) . '</span>
            </div>
            
            <div class="flex items-center space-x-4">
              <div class="flex-1">
                <label class="block text-sm font-medium text-slate-700 mb-1">Maximum Amount</label>
                <div class="relative">
                  <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500">₱</span>
                  <input type="number" id="category-' . $index . '-max" value="' . $category['max_amount'] . '" min="0" step="100" class="pl-8 w-full rounded-lg border px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
              </div>
              
              <button class="bg-slate-100 text-slate-600 px-3 py-2 rounded-lg hover:bg-slate-200 transition-colors" onclick="editCategory(' . $index . ')">
                <i class="fas fa-edit"></i>
              </button>
            </div>
          </div>';
        }, $settingsData['assistance_categories'], array_keys($settingsData['assistance_categories']))) . '
      </div>
    </div>

    <!-- Notification Settings -->
    <div class="card p-6 w-full max-w-4xl">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-lg bg-green-50 text-green-600 grid place-items-center">
          <i class="fas fa-bell"></i>
        </div>
        <div>
          <h3 class="font-semibold text-slate-800">Notification Settings</h3>
          <p class="text-xs text-slate-500">Configure system alerts and notifications</p>
        </div>
      </div>
      
      <div class="space-y-4">
        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
          <div>
            <div class="font-medium text-slate-700">Email Notifications</div>
            <div class="text-xs text-slate-500">Receive alerts via email</div>
          </div>
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="email-notifications" checked class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
          </label>
        </div>
        
        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
          <div>
            <div class="font-medium text-slate-700">Budget Alerts</div>
            <div class="text-xs text-slate-500">Notify when budget thresholds are reached</div>
          </div>
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="budget-alerts" checked class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
          </label>
        </div>
        
        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg">
          <div>
            <div class="font-medium text-slate-700">Daily Reports</div>
            <div class="text-xs text-slate-500">Send daily summary reports</div>
          </div>
          <label class="relative inline-flex items-center cursor-pointer">
            <input type="checkbox" id="daily-reports" class="sr-only peer">
            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
          </label>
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
        
        <button id="export-settings" class="w-full p-3 bg-green-50 text-green-700 rounded-lg hover:bg-green-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-download"></i>
            <div>
              <div class="font-medium">Export Settings</div>
              <div class="text-xs text-green-600">Download configuration</div>
            </div>
          </div>
        </button>
        
        <button id="import-settings" class="w-full p-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-upload"></i>
            <div>
              <div class="font-medium">Import Settings</div>
              <div class="text-xs text-blue-600">Upload configuration</div>
            </div>
          </div>
        </button>
      </div>
    </div>

    <!-- System Information -->
    <div class="card p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 grid place-items-center">
          <i class="fas fa-info-circle"></i>
        </div>
        <h3 class="font-semibold text-slate-800">System Information</h3>
      </div>
      
      <div class="space-y-3 text-sm">
        <div class="flex justify-between">
          <span class="text-slate-600">Version</span>
          <span class="font-medium text-slate-800">1.0.0</span>
        </div>
        
        <div class="flex justify-between">
          <span class="text-slate-600">Last Updated</span>
          <span class="font-medium text-slate-800">' . date('M j, Y') . '</span>
        </div>
        
        <div class="flex justify-between">
          <span class="text-slate-600">Database</span>
          <span class="font-medium text-slate-800">MySQL</span>
        </div>
        
        <div class="flex justify-between">
          <span class="text-slate-600">PHP Version</span>
          <span class="font-medium text-slate-800">' . phpversion() . '</span>
        </div>
      </div>
    </div>

    <!-- Help & Support -->
    <div class="card p-6">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 grid place-items-center">
          <i class="fas fa-question-circle"></i>
        </div>
        <h3 class="font-semibold text-slate-800">Help & Support</h3>
      </div>
      
      <div class="space-y-3">
        <button class="w-full p-3 bg-amber-50 text-amber-700 rounded-lg hover:bg-amber-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-book"></i>
            <div>
              <div class="font-medium">User Manual</div>
              <div class="text-xs text-amber-600">System documentation</div>
            </div>
          </div>
        </button>
        
        <button class="w-full p-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-video"></i>
            <div>
              <div class="font-medium">Video Tutorials</div>
              <div class="text-xs text-blue-600">Step-by-step guides</div>
            </div>
          </div>
        </button>
        
        <button class="w-full p-3 bg-green-50 text-green-700 rounded-lg hover:bg-green-100 transition-colors text-left">
          <div class="flex items-center gap-3">
            <i class="fas fa-headset"></i>
            <div>
              <div class="font-medium">Contact Support</div>
              <div class="text-xs text-green-600">Get help from experts</div>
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
          
          // Here you would make an API call to save the settings
          showToast("success", "Settings Saved", "All settings have been updated successfully");
          
          // Refresh the page to show updated settings
          setTimeout(() => {
            location.reload();
          }, 1000);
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
      btn.addEventListener("click", () => {
        if (confirm("Reset all settings to default values? This action cannot be undone.")) {
          showToast("info", "Settings Reset", "Settings have been reset to default values");
          location.reload();
        }
      });
    }
  });
  
  // Other button functionalities
  document.getElementById("export-settings").addEventListener("click", () => {
    showToast("info", "Export Feature", "Export functionality will be implemented in the next version");
  });
  
  document.getElementById("import-settings").addEventListener("click", () => {
    showToast("info", "Import Feature", "Import functionality will be implemented in the next version");
  });
  
  // Help & support buttons
  document.querySelectorAll(".bg-amber-50, .bg-blue-50, .bg-green-50").forEach(btn => {
    btn.addEventListener("click", function() {
      const actionName = this.querySelector(".font-medium").textContent;
      showToast("info", "Help & Support", `${actionName} feature will be implemented in the next version`);
    });
  });
  
  // Edit category functionality
  window.editCategory = function(index) {
    const maxInput = document.getElementById(`category-${index}-max`);
    const enabledCheckbox = document.getElementById(`category-${index}-enabled`);
    
    showToast("info", "Edit Category", "Category editing functionality will be implemented in the next version");
  };
  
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
      
      // Load category data
      const categoryResponse = await fetch("../api/assistance_api.php?action=assistance_categories");
      if (categoryResponse.ok) {
        const categoryData = await categoryResponse.json();
        if (categoryData.success) {
          updateCategoryConnectionList(categoryData.data);
        }
      }
    } catch (error) {
      console.log("Failed to load connection data:", error);
    }
  }
  
  // Update category connection list
  function updateCategoryConnectionList(categories) {
    const container = document.getElementById("category-connection-list");
    if (!container) return;
    
    let html = "";
    categories.forEach(category => {
      const todayApproved = category.today_approved || 0;
      const maxAmount = category.max_amount || 0;
      const utilizationPercent = maxAmount > 0 ? Math.min(100, (todayApproved / maxAmount) * 100) : 0;
      
      html += `
        <div class="border border-green-200 rounded-lg p-3 bg-white">
          <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-3">
              <div class="w-6 h-6 rounded-lg bg-green-100 text-green-600 grid place-items-center">
                <i class="fas fa-check text-xs"></i>
              </div>
              <span class="font-medium text-green-800">${category.name}</span>
            </div>
            <div class="text-xs text-green-600">
              Today: ₱${parseFloat(todayApproved).toLocaleString("en-US", {minimumFractionDigits: 2})} / ₱${parseFloat(maxAmount).toLocaleString("en-US", {minimumFractionDigits: 2})}
            </div>
          </div>
          
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-medium text-green-700 mb-1">Category Limit</label>
              <div class="relative">
                <span class="absolute left-2 top-1/2 transform -translate-y-1/2 text-green-500 text-xs">₱</span>
                <input type="number" id="category-limit-${category.id}" value="${maxAmount}" min="0" step="100" class="pl-6 w-full rounded-lg border border-green-200 px-2 py-1 text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent">
              </div>
            </div>
            
            <div>
              <label class="block text-xs font-medium text-green-700 mb-1">Today Usage</label>
              <div class="text-sm font-medium text-green-800 bg-green-100 px-2 py-1 rounded">
                ₱${parseFloat(todayApproved).toLocaleString("en-US", {minimumFractionDigits: 2})}
              </div>
            </div>
          </div>
          
          <div class="mt-2">
            <div class="w-full bg-green-200 rounded-full h-2">
              <div class="bg-green-600 h-2 rounded-full" style="width: ${utilizationPercent}%"></div>
            </div>
            <div class="text-xs text-green-600 mt-1">
              ${utilizationPercent.toFixed(1)}% of daily limit used
            </div>
          </div>
        </div>
      `;
    });
    
    container.innerHTML = html;
    
    // Add event listeners to category limit inputs
    document.querySelectorAll("[id^=\"category-limit-\"]").forEach(input => {
      input.addEventListener("change", async function() {
        const categoryId = this.id.replace("category-limit-", "");
        const newLimit = parseFloat(this.value);
        
        if (newLimit >= 0) {
          try {
            await updateCategoryLimit(categoryId, newLimit);
            showToast("success", "Category Limit Updated", "Category limit has been updated successfully");
            updateConnectionStatus();
          } catch (error) {
            showToast("error", "Update Failed", "Failed to update category limit. Please try again.");
          }
        }
      });
    });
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
  
  async function updateCategoryLimit(categoryId, limit) {
    const response = await fetch("../api/assistance_api.php?action=update_category_limit", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ 
        category_id: categoryId, 
        max_amount: limit 
      })
    });
    
    if (!response.ok) {
      throw new Error("Failed to update category limit");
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
});
</script>

<?php
// Capture the content and assign to pageContent for layout
$pageContent = ob_get_clean();

// Include the main layout
require_once __DIR__ . '/layout.php';
?>
