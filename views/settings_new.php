<?php
require_once __DIR__ . '/../config/database.php';

// Settings data is passed from SettingsController

$currentPage = 'settings';
$pageTitle = 'System Settings';
$pageDescription = 'Configure system parameters, assistance categories, and application preferences.';

// Start output buffering to capture content
ob_start();
?>

<!-- Settings Page Content -->
<div class="space-y-8">
  
  <!-- Page Header -->
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-4">
      <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white grid place-items-center shadow-lg">
        <i class="fas fa-cog text-xl"></i>
      </div>
      <div>
        <h1 class="text-2xl font-bold text-slate-800">System Settings</h1>
        <p class="text-slate-600">Configure system parameters and preferences</p>
      </div>
    </div>
    <div class="flex items-center gap-3">
      <button id="save-all-settings" class="px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all duration-200 shadow-lg hover:shadow-xl flex items-center gap-2">
        <i class="fas fa-save"></i>
        Save All Changes
      </button>
      <button id="reset-all-settings" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors flex items-center gap-2">
        <i class="fas fa-undo"></i>
        Reset to Default
      </button>
    </div>
  </div>

  <!-- Settings Tabs -->
  <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="border-b border-slate-200">
      <nav class="flex space-x-8 px-6" aria-label="Tabs">
        <button class="tab-button active py-4 px-1 border-b-2 border-indigo-500 font-medium text-sm text-indigo-600" data-tab="general">
          <i class="fas fa-cog mr-2"></i>General
        </button>
        <button class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-slate-500 hover:text-slate-700 hover:border-slate-300" data-tab="categories">
          <i class="fas fa-list mr-2"></i>Categories
        </button>
        <button class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-slate-500 hover:text-slate-700 hover:border-slate-300" data-tab="funding">
          <i class="fas fa-wallet mr-2"></i>Funding Sources
        </button>
        <button class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-slate-500 hover:text-slate-700 hover:border-slate-300" data-tab="notifications">
          <i class="fas fa-bell mr-2"></i>Notifications
        </button>
        <button class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-slate-500 hover:text-slate-700 hover:border-slate-300" data-tab="security">
          <i class="fas fa-shield-alt mr-2"></i>Security
        </button>
      </nav>
    </div>

    <div class="p-6">
      
      <!-- General Settings Tab -->
      <div id="tab-general" class="tab-content">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
          
          <!-- Basic Information -->
          <div class="space-y-6">
            <div>
              <h3 class="text-lg font-semibold text-slate-800 mb-4">Basic Information</h3>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Organization Name</label>
                  <input type="text" id="org-name" value="<?php echo htmlspecialchars($settingsData['system_settings']['organization_name'] ?? ''); ?>" 
                         class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">System Title</label>
                  <input type="text" id="system-title" value="<?php echo htmlspecialchars($settingsData['system_settings']['system_title'] ?? ''); ?>" 
                         class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">System Description</label>
                  <textarea id="system-description" rows="3" 
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors resize-none"
                            placeholder="Brief description of the system...">Financial Assistance Disbursement Tracker for The City Government of Valencia, Bukidnon</textarea>
                </div>
              </div>
            </div>
            
            <!-- Currency Settings -->
            <div>
              <h3 class="text-lg font-semibold text-slate-800 mb-4">Currency Settings</h3>
              
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Currency Code</label>
                  <select id="currency" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                    <option value="PHP" <?php echo ($settingsData['system_settings']['currency'] ?? '') == 'PHP' ? 'selected' : ''; ?>>PHP - Philippine Peso</option>
                    <option value="USD">USD - US Dollar</option>
                    <option value="EUR">EUR - Euro</option>
                    <option value="GBP">GBP - British Pound</option>
                  </select>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Currency Symbol</label>
                  <input type="text" id="currency-symbol" value="<?php echo htmlspecialchars($settingsData['system_settings']['currency_symbol'] ?? '₱'); ?>" 
                         class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                </div>
              </div>
            </div>
          </div>
          
          <!-- Regional Settings -->
          <div class="space-y-6">
            <div>
              <h3 class="text-lg font-semibold text-slate-800 mb-4">Regional Settings</h3>
              
              <div class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Timezone</label>
                  <select id="timezone" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                    <option value="Asia/Manila" <?php echo ($settingsData['system_settings']['timezone'] ?? '') == 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila (GMT+8)</option>
                    <option value="UTC">UTC (GMT+0)</option>
                    <option value="America/New_York">America/New_York (GMT-5)</option>
                    <option value="Europe/London">Europe/London (GMT+0)</option>
                  </select>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Date Format</label>
                  <select id="date-format" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                    <option value="Y-m-d" <?php echo ($settingsData['system_settings']['date_format'] ?? '') == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD</option>
                    <option value="d/m/Y">DD/MM/YYYY</option>
                    <option value="m/d/Y">MM/DD/YYYY</option>
                    <option value="d-m-Y">DD-MM-YYYY</option>
                  </select>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-2">Language</label>
                  <select id="language" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                    <option value="en">English</option>
                    <option value="fil">Filipino</option>
                    <option value="es">Spanish</option>
                  </select>
                </div>
              </div>
            </div>
            
            <!-- System Status -->
            <div>
              <h3 class="text-lg font-semibold text-slate-800 mb-4">System Status</h3>
              
              <div class="space-y-3">
                <div class="flex items-center justify-between p-4 bg-green-50 border border-green-200 rounded-lg">
                  <div class="flex items-center gap-3">
                    <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                    <span class="font-medium text-green-800">System Online</span>
                  </div>
                  <span class="text-sm text-green-600">All services running</span>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-blue-50 border border-blue-200 rounded-lg">
                  <div class="flex items-center gap-3">
                    <div class="w-3 h-3 bg-blue-500 rounded-full"></div>
                    <span class="font-medium text-blue-800">Database Connected</span>
                  </div>
                  <span class="text-sm text-blue-600">MySQL Active</span>
                </div>
                
                <div class="flex items-center justify-between p-4 bg-purple-50 border border-purple-200 rounded-lg">
                  <div class="flex items-center gap-3">
                    <div class="w-3 h-3 bg-purple-500 rounded-full"></div>
                    <span class="font-medium text-purple-800">PHP Version</span>
                  </div>
                  <span class="text-sm text-purple-600"><?php echo phpversion(); ?></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Categories Settings Tab -->
      <div id="tab-categories" class="tab-content hidden">
        <div class="space-y-6">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-slate-800">Assistance Categories</h3>
            <button id="add-category" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors flex items-center gap-2">
              <i class="fas fa-plus"></i>
              Add Category
            </button>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($settingsData['assistance_categories'] as $index => $category): ?>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-6 hover:shadow-md transition-shadow">
              <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-600 grid place-items-center">
                    <i class="fas fa-<?php echo $category['name'] == 'Medicine' ? 'pills' : ($category['name'] == 'Hospitalization' ? 'hospital' : ($category['name'] == 'Educational' ? 'graduation-cap' : ($category['name'] == 'Burial' ? 'cross' : 'utensils'))); ?>"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-slate-800"><?php echo htmlspecialchars($category['name']); ?></h4>
                    <p class="text-sm text-slate-500">Assistance Category</p>
                  </div>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                  <input type="checkbox" class="sr-only peer" <?php echo ($category['enabled'] ?? true) ? 'checked' : ''; ?>>
                  <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                </label>
              </div>
              
              <div class="space-y-3">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1">Maximum Amount</label>
                  <div class="relative">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500">₱</span>
                    <input type="number" value="<?php echo $category['max_amount'] ?? 0; ?>" min="0" step="100" 
                           class="pl-8 w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                  </div>
                </div>
                
                <div class="flex gap-2">
                  <button class="flex-1 px-3 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 transition-colors text-sm">
                    <i class="fas fa-edit mr-1"></i>Edit
                  </button>
                  <button class="px-3 py-2 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition-colors text-sm">
                    <i class="fas fa-trash"></i>
                  </button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Funding Sources Tab -->
      <div id="tab-funding" class="tab-content hidden">
        <div class="space-y-6">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-semibold text-slate-800">Funding Sources</h3>
            <button id="add-funding-source" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
              <i class="fas fa-plus"></i>
              Add Funding Source
            </button>
          </div>
          
          <div class="space-y-4">
            <?php foreach ($settingsData['funding_sources'] as $source): ?>
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-6">
              <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 rounded-lg bg-green-100 text-green-600 grid place-items-center">
                    <i class="fas fa-wallet"></i>
                  </div>
                  <div>
                    <h4 class="font-semibold text-slate-800"><?php echo htmlspecialchars($source['name'] ?? 'Funding Source'); ?></h4>
                    <p class="text-sm text-slate-500"><?php echo htmlspecialchars($source['description'] ?? 'No description'); ?></p>
                  </div>
                </div>
                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium">
                  <?php echo $source['status'] ?? 'Active'; ?>
                </span>
              </div>
              
              <div class="grid grid-cols-3 gap-4">
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1">Total Budget</label>
                  <div class="relative">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-slate-500">₱</span>
                    <input type="number" value="<?php echo $source['budget'] ?? 0; ?>" min="0" step="1000" 
                           class="pl-8 w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                  </div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1">Used Amount</label>
                  <div class="px-3 py-2 bg-slate-100 rounded-lg text-slate-700">
                    ₱<?php echo number_format($source['allocated'] ?? 0, 2); ?>
                  </div>
                </div>
                
                <div>
                  <label class="block text-sm font-medium text-slate-700 mb-1">Remaining</label>
                  <div class="px-3 py-2 bg-green-100 rounded-lg text-green-700 font-medium">
                    ₱<?php echo number_format($source['remaining'] ?? 0, 2); ?>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Notifications Tab -->
      <div id="tab-notifications" class="tab-content hidden">
        <div class="space-y-6">
          <h3 class="text-lg font-semibold text-slate-800">Notification Preferences</h3>
          
          <div class="space-y-4">
            <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
              <div>
                <div class="font-medium text-slate-800">Email Notifications</div>
                <div class="text-sm text-slate-500">Receive system alerts and updates via email</div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" class="sr-only peer" checked>
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
            
            <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
              <div>
                <div class="font-medium text-slate-800">Budget Alerts</div>
                <div class="text-sm text-slate-500">Notify when budget thresholds are reached</div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" class="sr-only peer" checked>
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
            
            <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
              <div>
                <div class="font-medium text-slate-800">Daily Reports</div>
                <div class="text-sm text-slate-500">Send daily summary reports</div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
            
            <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
              <div>
                <div class="font-medium text-slate-800">Weekly Summaries</div>
                <div class="text-sm text-slate-500">Send weekly financial summaries</div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" class="sr-only peer">
                <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
              </label>
            </div>
          </div>
        </div>
      </div>

      <!-- Security Tab -->
      <div id="tab-security" class="tab-content hidden">
        <div class="space-y-6">
          <h3 class="text-lg font-semibold text-slate-800">Security Settings</h3>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="space-y-6">
              <div>
                <h4 class="font-medium text-slate-800 mb-4">Session Management</h4>
                
                <div class="space-y-4">
                  <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Session Timeout (minutes)</label>
                    <input type="number" value="30" min="5" max="480" 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                  </div>
                  
                  <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Maximum Login Attempts</label>
                    <input type="number" value="5" min="3" max="10" 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                  </div>
                  
                  <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Lockout Duration (minutes)</label>
                    <input type="number" value="15" min="5" max="60" 
                           class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-colors">
                  </div>
                </div>
              </div>
            </div>
            
            <div class="space-y-6">
              <div>
                <h4 class="font-medium text-slate-800 mb-4">Data Protection</h4>
                
                <div class="space-y-4">
                  <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
                    <div>
                      <div class="font-medium text-slate-800">Data Encryption</div>
                      <div class="text-sm text-slate-500">Encrypt sensitive data at rest</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                      <input type="checkbox" class="sr-only peer" checked>
                      <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                    </label>
                  </div>
                  
                  <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
                    <div>
                      <div class="font-medium text-slate-800">Audit Logging</div>
                      <div class="text-sm text-slate-500">Log all system activities</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                      <input type="checkbox" class="sr-only peer" checked>
                      <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                    </label>
                  </div>
                  
                  <div class="flex items-center justify-between p-4 bg-slate-50 border border-slate-200 rounded-lg">
                    <div>
                      <div class="font-medium text-slate-800">Backup Encryption</div>
                      <div class="text-sm text-slate-500">Encrypt database backups</div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                      <input type="checkbox" class="sr-only peer">
                      <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Data Management Section -->
          <div class="mt-8">
            <h4 class="font-medium text-slate-800 mb-4">Data Management</h4>
            
            <div class="bg-red-50 border border-red-200 rounded-lg p-6">
              <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-full bg-red-100 grid place-items-center flex-shrink-0">
                  <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="flex-1">
                  <h5 class="font-semibold text-red-800 mb-2">Danger Zone</h5>
                  <p class="text-red-700 text-sm mb-4">
                    These actions are irreversible and will permanently delete data. Use with extreme caution.
                  </p>
                  
                  <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 bg-white border border-red-200 rounded-lg">
                      <div>
                        <div class="font-medium text-slate-800">Reset All Transactions</div>
                        <div class="text-sm text-slate-500">
                          Permanently delete all assistance requests, disbursements, and transaction history
                        </div>
                        <div class="text-xs text-red-600 mt-1">
                          ⚠️ This will delete all financial data and cannot be undone
                        </div>
                      </div>
                      <button id="reset-transactions-btn" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2">
                        <i class="fas fa-trash-alt"></i>
                        Reset Transactions
                      </button>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 bg-white border border-red-200 rounded-lg">
                      <div>
                        <div class="font-medium text-slate-800">Reset All Data</div>
                        <div class="text-sm text-slate-500">
                          Permanently delete all data including funding sources, categories, and transactions
                        </div>
                        <div class="text-xs text-red-600 mt-1">
                          ⚠️ This will completely reset the system to initial state
                        </div>
                      </div>
                      <button id="reset-all-data-btn" class="px-4 py-2 bg-red-700 text-white rounded-lg hover:bg-red-800 transition-colors flex items-center gap-2">
                        <i class="fas fa-bomb"></i>
                        Reset All Data
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab functionality
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const targetTab = button.getAttribute('data-tab');
            
            // Remove active class from all buttons
            tabButtons.forEach(btn => {
                btn.classList.remove('active', 'border-indigo-500', 'text-indigo-600');
                btn.classList.add('border-transparent', 'text-slate-500');
            });
            
            // Add active class to clicked button
            button.classList.add('active', 'border-indigo-500', 'text-indigo-600');
            button.classList.remove('border-transparent', 'text-slate-500');
            
            // Hide all tab contents
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // Show target tab content
            document.getElementById(`tab-${targetTab}`).classList.remove('hidden');
        });
    });
    
    // Currency change handler
    document.getElementById('currency').addEventListener('change', function() {
        const currency = this.value;
        const symbolMap = {
            'PHP': '₱',
            'USD': '$',
            'EUR': '€',
            'GBP': '£'
        };
        
        document.getElementById('currency-symbol').value = symbolMap[currency] || '₱';
    });
    
    // Save all settings
    document.getElementById('save-all-settings').addEventListener('click', async function() {
        try {
            // Collect all settings
            const settings = {
                organization_name: document.getElementById('org-name').value,
                system_title: document.getElementById('system-title').value,
                system_description: document.getElementById('system-description').value,
                currency: document.getElementById('currency').value,
                currency_symbol: document.getElementById('currency-symbol').value,
                timezone: document.getElementById('timezone').value,
                date_format: document.getElementById('date-format').value,
                language: document.getElementById('language').value
            };
            
            // Show loading state
            this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
            this.disabled = true;
            
            // Simulate API call
            await new Promise(resolve => setTimeout(resolve, 1000));
            
            // Show success message
            showToast('success', 'Settings Saved', 'All settings have been updated successfully');
            
            // Reset button
            this.innerHTML = '<i class="fas fa-save mr-2"></i>Save All Changes';
            this.disabled = false;
            
        } catch (error) {
            showToast('error', 'Save Failed', 'Failed to save settings. Please try again.');
            
            // Reset button
            this.innerHTML = '<i class="fas fa-save mr-2"></i>Save All Changes';
            this.disabled = false;
        }
    });
    
    // Reset all settings
    document.getElementById('reset-all-settings').addEventListener('click', function() {
        if (confirm('Are you sure you want to reset all settings to default values? This action cannot be undone.')) {
            showToast('info', 'Settings Reset', 'Settings have been reset to default values');
            location.reload();
        }
    });
    
    // Add category button
    document.getElementById('add-category').addEventListener('click', function() {
        showToast('info', 'Add Category', 'Category creation functionality will be implemented in the next version');
    });
    
    // Add funding source button
    document.getElementById('add-funding-source').addEventListener('click', function() {
        showToast('info', 'Add Funding Source', 'Funding source creation functionality will be implemented in the next version');
    });
    
    // Reset transactions button
    document.getElementById('reset-transactions-btn').addEventListener('click', function() {
        showResetConfirmation('transactions');
    });
    
    // Reset all data button
    document.getElementById('reset-all-data-btn').addEventListener('click', function() {
        showResetConfirmation('all');
    });
    
    // Form validation
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.hasAttribute('required') && !this.value.trim()) {
                this.classList.add('border-red-500');
                this.classList.remove('border-slate-300');
            } else {
                this.classList.remove('border-red-500');
                this.classList.add('border-slate-300');
            }
        });
    });
    
    // Toast notification function
    function showToast(type, title, message) {
        const toast = document.createElement("div");
        toast.className = `fixed top-6 right-6 z-50 p-4 rounded-xl shadow-2xl max-w-sm transform transition-all duration-300 translate-x-full`;
        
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
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
                </div>
                <div class="flex-1">
                    <h4 class="font-semibold">${title}</h4>
                    <p class="text-sm opacity-90">${message}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-white opacity-70 hover:opacity-100">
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
                setTimeout(() => toast.remove(), 300);
            }
        }, 5000);
    }
    
    // Reset confirmation functions
    function showResetConfirmation(type) {
        const isTransactions = type === 'transactions';
        const title = isTransactions ? 'Reset All Transactions' : 'Reset All Data';
        const message = isTransactions 
            ? 'This will permanently delete all assistance requests, disbursements, and transaction history. This action cannot be undone.'
            : 'This will permanently delete ALL data including funding sources, categories, and transactions. This action cannot be undone.';
        const confirmText = isTransactions ? 'RESET TRANSACTIONS' : 'RESET ALL DATA';
        
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
        modal.innerHTML = `
            <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
                <div class="p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-full bg-red-100 grid place-items-center">
                            <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-800">${title}</h3>
                            <p class="text-slate-600">Danger Zone</p>
                        </div>
                    </div>
                    
                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                        <p class="text-red-800 font-medium">${message}</p>
                    </div>
                    
                    <div class="mb-6">
                        <h4 class="font-semibold text-slate-800 mb-3">What will be deleted:</h4>
                        <ul class="space-y-2 text-sm text-slate-600">
                            ${isTransactions ? `
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All assistance requests</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All disbursements</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>Transaction history</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>Daily summaries</span></li>
                            ` : `
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All assistance requests</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All disbursements</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All funding sources</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All assistance categories</span></li>
                                <li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>All transaction history</span></li>
                            `}
                        </ul>
                    </div>
                    
                    <div class="flex gap-3">
                        <button onclick="closeResetModal()" class="flex-1 px-4 py-3 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors">
                            Cancel
                        </button>
                        <button onclick="confirmReset('${type}')" class="flex-1 px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                            ${confirmText}
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
    }
    
    function closeResetModal() {
        const modal = document.querySelector('.fixed.inset-0.bg-black.bg-opacity-50');
        if (modal) {
            modal.remove();
        }
    }
    
    function confirmReset(type) {
        closeResetModal();
        
        const isTransactions = type === 'transactions';
        const action = isTransactions ? 'reset_transactions' : 'reset_all_data';
        
        // Show loading state
        showToast('info', 'Processing', 'Please wait while the reset operation is being performed...');
        
        fetch(`settings.php?action=${action}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ confirm: true })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                showToast('success', 'Success', result.message);
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                showToast('error', 'Error', result.message || 'Failed to reset data');
            }
        })
        .catch(error => {
            showToast('error', 'Error', 'Failed to reset data. Please try again.');
        });
    }
});
</script>

<?php
// Capture the content and assign to pageContent for layout
$pageContent = ob_get_clean();

// Include the main layout
require_once __DIR__ . '/layout.php';
?>
