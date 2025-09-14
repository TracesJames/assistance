<?php
// Advanced Settings View with Master Controls
// Data is passed from SettingsController

// Get message if any
$message = null;
if (method_exists($controller, 'getMessage')) {
    $message = $controller->getMessage();
}

// Get data with fallbacks
$systemSettings = $settingsData['system_settings'] ?? [];
$categories = $settingsData['assistance_categories'] ?? [];
$fundingSources = $settingsData['funding_sources'] ?? [];
$dbStats = $settingsData['database_stats'] ?? [];
$systemHealth = $settingsData['system_health'] ?? [];
$recentActivity = $settingsData['recent_activity'] ?? [];
$backups = $settingsData['backups'] ?? [];
?>

<div class="min-h-screen bg-slate-50">
  <!-- Header -->
  <div class="bg-white shadow-sm border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-red-100 text-red-600 grid place-items-center">
            <i class="fas fa-cogs text-sm"></i>
          </div>
          <div>
            <h1 class="text-xl font-semibold text-slate-800">Advanced System Settings</h1>
            <p class="text-sm text-slate-500">Master control panel - Use with extreme caution</p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <div class="flex items-center gap-2 px-3 py-1 bg-red-100 text-red-800 rounded-full text-xs">
            <i class="fas fa-exclamation-triangle"></i>
            <span>MASTER ACCESS</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Message Display -->
  <?php if ($message): ?>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
    <div class="alert alert-<?php echo $message['type']; ?> p-4 rounded-lg border">
      <div class="flex items-center gap-2">
        <i class="fas fa-<?php echo $message['type'] === 'success' ? 'check-circle' : ($message['type'] === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
        <span><?php echo htmlspecialchars($message['message']); ?></span>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Content -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <!-- System Health Dashboard -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
      <!-- Database Status -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Database Status</p>
            <p class="text-2xl font-bold <?php echo $systemHealth['checks']['database']['status'] === 'ok' ? 'text-green-600' : 'text-red-600'; ?>">
              <?php echo $systemHealth['checks']['database']['status'] === 'ok' ? 'Connected' : 'Error'; ?>
            </p>
            <p class="text-sm text-slate-500 mt-1"><?php echo $systemHealth['checks']['database']['message'] ?? 'Unknown'; ?></p>
          </div>
          <div class="w-12 h-12 rounded-lg <?php echo $systemHealth['checks']['database']['status'] === 'ok' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?> grid place-items-center">
            <i class="fas fa-database text-xl"></i>
          </div>
        </div>
      </div>

      <!-- System Health -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">System Health</p>
            <p class="text-2xl font-bold <?php echo $systemHealth['status'] === 'healthy' ? 'text-green-600' : ($systemHealth['status'] === 'warning' ? 'text-yellow-600' : 'text-red-600'); ?>">
              <?php echo ucfirst($systemHealth['status'] ?? 'Unknown'); ?>
            </p>
            <p class="text-sm text-slate-500 mt-1">Overall status</p>
          </div>
          <div class="w-12 h-12 rounded-lg <?php echo $systemHealth['status'] === 'healthy' ? 'bg-green-100 text-green-600' : ($systemHealth['status'] === 'warning' ? 'bg-yellow-100 text-yellow-600' : 'bg-red-100 text-red-600'); ?> grid place-items-center">
            <i class="fas fa-heartbeat text-xl"></i>
          </div>
        </div>
      </div>

      <!-- Database Size -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Database Size</p>
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format($dbStats['database_size_mb'] ?? 0, 2); ?> MB</p>
            <p class="text-sm text-slate-500 mt-1">Total storage used</p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-blue-100 text-blue-600 grid place-items-center">
            <i class="fas fa-hdd text-xl"></i>
          </div>
        </div>
      </div>

      <!-- Total Records -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm font-medium text-slate-600">Total Records</p>
            <p class="text-2xl font-bold text-purple-600"><?php echo number_format(($dbStats['assistance_requests'] ?? 0) + ($dbStats['assistance_categories'] ?? 0) + ($dbStats['funding_sources'] ?? 0)); ?></p>
            <p class="text-sm text-slate-500 mt-1">Across all tables</p>
          </div>
          <div class="w-12 h-12 rounded-lg bg-purple-100 text-purple-600 grid place-items-center">
            <i class="fas fa-list text-xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Master Controls -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
      
      <!-- System Settings -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-6">
          <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 grid place-items-center">
            <i class="fas fa-cog"></i>
          </div>
          <div>
            <h3 class="text-lg font-semibold text-slate-800">System Configuration</h3>
            <p class="text-sm text-slate-500">Basic system settings and preferences</p>
          </div>
        </div>
        
        <form method="POST" class="space-y-4">
          <input type="hidden" name="action" value="update_system_settings">
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Organization Name</label>
              <input type="text" name="organization_name" value="<?php echo htmlspecialchars($systemSettings['organization_name'] ?? ''); ?>" 
                     class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">System Title</label>
              <input type="text" name="system_title" value="<?php echo htmlspecialchars($systemSettings['system_title'] ?? ''); ?>" 
                     class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Currency</label>
              <select name="currency" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <option value="PHP" <?php echo ($systemSettings['currency'] ?? '') === 'PHP' ? 'selected' : ''; ?>>PHP - Philippine Peso</option>
                <option value="USD" <?php echo ($systemSettings['currency'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                <option value="EUR" <?php echo ($systemSettings['currency'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR - Euro</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Currency Symbol</label>
              <input type="text" name="currency_symbol" value="<?php echo htmlspecialchars($systemSettings['currency_symbol'] ?? '₱'); ?>" 
                     class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Timezone</label>
              <select name="timezone" class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <option value="Asia/Manila" <?php echo ($systemSettings['timezone'] ?? '') === 'Asia/Manila' ? 'selected' : ''; ?>>Asia/Manila</option>
                <option value="UTC" <?php echo ($systemSettings['timezone'] ?? '') === 'UTC' ? 'selected' : ''; ?>>UTC</option>
                <option value="America/New_York" <?php echo ($systemSettings['timezone'] ?? '') === 'America/New_York' ? 'selected' : ''; ?>>America/New_York</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-2">Max File Size (bytes)</label>
              <input type="number" name="max_file_size" value="<?php echo htmlspecialchars($systemSettings['max_file_size'] ?? '5242880'); ?>" 
                     class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
          </div>
          
          <div class="flex items-center gap-4">
            <label class="flex items-center gap-2">
              <input type="checkbox" name="auto_backup" <?php echo ($systemSettings['auto_backup'] ?? '1') === '1' ? 'checked' : ''; ?> 
                     class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
              <span class="text-sm text-slate-700">Enable Auto Backup</span>
            </label>
            
            <label class="flex items-center gap-2">
              <input type="checkbox" name="maintenance_mode" <?php echo ($systemSettings['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?> 
                     class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
              <span class="text-sm text-slate-700">Maintenance Mode</span>
            </label>
          </div>
          
          <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-save mr-2"></i>Update System Settings
          </button>
        </form>
      </div>

      <!-- Database Management -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-6">
          <div class="w-8 h-8 rounded-lg bg-red-100 text-red-600 grid place-items-center">
            <i class="fas fa-database"></i>
          </div>
          <div>
            <h3 class="text-lg font-semibold text-slate-800">Database Management</h3>
            <p class="text-sm text-slate-500">Master database controls - DANGER ZONE</p>
          </div>
        </div>
        
        <div class="space-y-4">
          <!-- Backup Database -->
          <form method="POST" class="border border-slate-200 rounded-lg p-4">
            <input type="hidden" name="action" value="backup_database">
            <div class="flex items-center justify-between">
              <div>
                <h4 class="font-medium text-slate-800">Create Database Backup</h4>
                <p class="text-sm text-slate-500">Export all data to SQL file</p>
              </div>
              <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                <i class="fas fa-download mr-2"></i>Backup Now
              </button>
            </div>
          </form>
          
          <!-- Clear All Data -->
          <form method="POST" class="border border-orange-200 rounded-lg p-4 bg-orange-50">
            <input type="hidden" name="action" value="clear_all_data">
            <div class="flex items-center justify-between">
              <div>
                <h4 class="font-medium text-slate-800">Clear All Data</h4>
                <p class="text-sm text-slate-500">Remove all records but keep structure</p>
              </div>
              <div class="flex items-center gap-2">
                <input type="text" name="confirm_clear" placeholder="Type: CLEAR ALL" 
                       class="px-3 py-1 border border-orange-300 rounded text-sm">
                <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition-colors">
                  <i class="fas fa-trash mr-2"></i>Clear Data
                </button>
              </div>
            </div>
          </form>
          
          <!-- Reset Database -->
          <form method="POST" class="border border-red-200 rounded-lg p-4 bg-red-50">
            <input type="hidden" name="action" value="reset_database">
            <div class="flex items-center justify-between">
              <div>
                <h4 class="font-medium text-slate-800">Reset Database</h4>
                <p class="text-sm text-slate-500">Drop and recreate all tables</p>
              </div>
              <div class="flex items-center gap-2">
                <input type="text" name="confirm_reset" placeholder="Type: RESET" 
                       class="px-3 py-1 border border-red-300 rounded text-sm">
                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                  <i class="fas fa-bomb mr-2"></i>Reset DB
                </button>
              </div>
            </div>
          </form>
          
          <!-- System Reset -->
          <form method="POST" class="border border-red-300 rounded-lg p-4 bg-red-100">
            <input type="hidden" name="action" value="reset_system">
            <div class="flex items-center justify-between">
              <div>
                <h4 class="font-medium text-red-800">FACTORY RESET</h4>
                <p class="text-sm text-red-600">Complete system reset to defaults</p>
              </div>
              <div class="flex items-center gap-2">
                <input type="text" name="confirm_system_reset" placeholder="Type: RESET SYSTEM" 
                       class="px-3 py-1 border border-red-400 rounded text-sm">
                <button type="submit" class="bg-red-700 text-white px-4 py-2 rounded-lg hover:bg-red-800 transition-colors">
                  <i class="fas fa-exclamation-triangle mr-2"></i>RESET SYSTEM
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Data Tables -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
      
      <!-- Assistance Categories Management -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Assistance Categories</h3>
          <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors text-sm">
            <i class="fas fa-plus mr-2"></i>Add Category
          </button>
        </div>
        
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead>
              <tr class="border-b border-slate-200">
                <th class="text-left py-3 px-4 font-medium text-slate-600">Name</th>
                <th class="text-right py-3 px-4 font-medium text-slate-600">Max Amount</th>
                <th class="text-center py-3 px-4 font-medium text-slate-600">Status</th>
                <th class="text-center py-3 px-4 font-medium text-slate-600">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $category): ?>
              <tr class="border-b border-slate-100 hover:bg-slate-50">
                <td class="py-3 px-4">
                  <div class="flex items-center gap-2">
                    <i class="<?php echo htmlspecialchars($category['icon'] ?? 'fas fa-circle'); ?> text-blue-500"></i>
                    <span class="font-medium text-slate-800"><?php echo htmlspecialchars($category['name']); ?></span>
                  </div>
                </td>
                <td class="py-3 px-4 text-right text-slate-600">₱<?php echo number_format($category['max_amount'], 2); ?></td>
                <td class="py-3 px-4 text-center">
                  <span class="px-2 py-1 rounded-full text-xs <?php echo $category['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                    <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                  </span>
                </td>
                <td class="py-3 px-4 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <button class="text-blue-600 hover:text-blue-800">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button class="text-red-600 hover:text-red-800">
                      <i class="fas fa-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Funding Sources Management -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
          <h3 class="text-lg font-semibold text-slate-800">Funding Sources</h3>
          <button class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors text-sm">
            <i class="fas fa-plus mr-2"></i>Add Source
          </button>
        </div>
        
        <div class="space-y-4">
          <?php foreach ($fundingSources as $source): ?>
          <div class="border border-slate-200 rounded-lg p-4">
            <div class="flex items-center justify-between mb-2">
              <h4 class="font-medium text-slate-800"><?php echo htmlspecialchars($source['name']); ?></h4>
              <span class="px-2 py-1 rounded-full text-xs <?php echo $source['status'] === 'Active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                <?php echo htmlspecialchars($source['status']); ?>
              </span>
            </div>
            <div class="grid grid-cols-3 gap-4 text-sm">
              <div>
                <span class="text-slate-500">Budget:</span>
                <span class="font-medium">₱<?php echo number_format($source['budget'], 2); ?></span>
              </div>
              <div>
                <span class="text-slate-500">Used:</span>
                <span class="font-medium">₱<?php echo number_format($source['allocated'], 2); ?></span>
              </div>
              <div>
                <span class="text-slate-500">Remaining:</span>
                <span class="font-medium">₱<?php echo number_format($source['remaining'], 2); ?></span>
              </div>
            </div>
            <div class="mt-2 flex items-center gap-2">
              <button class="text-blue-600 hover:text-blue-800 text-sm">
                <i class="fas fa-edit mr-1"></i>Edit
              </button>
              <button class="text-red-600 hover:text-red-800 text-sm">
                <i class="fas fa-trash mr-1"></i>Delete
              </button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- System Information -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      
      <!-- Recent Activity -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-lg font-semibold text-slate-800 mb-6">Recent Activity</h3>
        <div class="space-y-3">
          <?php foreach (array_slice($recentActivity, 0, 5) as $activity): ?>
          <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 grid place-items-center">
              <i class="fas fa-file-alt text-sm"></i>
            </div>
            <div class="flex-1">
              <p class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($activity['beneficiary_name'] ?? 'Unknown'); ?></p>
              <p class="text-xs text-slate-500"><?php echo htmlspecialchars($activity['category_name'] ?? ''); ?> - ₱<?php echo number_format($activity['approved_amount'] ?? 0, 2); ?></p>
            </div>
            <span class="text-xs text-slate-500"><?php echo date('M j', strtotime($activity['created_at'])); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Backup List -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <h3 class="text-lg font-semibold text-slate-800 mb-6">Available Backups</h3>
        <div class="space-y-3">
          <?php foreach (array_slice($backups, 0, 5) as $backup): ?>
          <div class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg">
            <div class="w-8 h-8 rounded-lg bg-green-100 text-green-600 grid place-items-center">
              <i class="fas fa-download text-sm"></i>
            </div>
            <div class="flex-1">
              <p class="text-sm font-medium text-slate-800"><?php echo htmlspecialchars($backup['filename']); ?></p>
              <p class="text-xs text-slate-500"><?php echo number_format($backup['size'] / 1024, 1); ?> KB - <?php echo $backup['created']; ?></p>
            </div>
            <button class="text-blue-600 hover:text-blue-800">
              <i class="fas fa-download"></i>
            </button>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<style>
.alert {
  border-left: 4px solid;
}

.alert-success {
  background-color: #f0fdf4;
  border-color: #22c55e;
  color: #166534;
}

.alert-error {
  background-color: #fef2f2;
  border-color: #ef4444;
  color: #991b1b;
}

.alert-info {
  background-color: #eff6ff;
  border-color: #3b82f6;
  color: #1e40af;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide messages after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
    
    // Confirm dangerous actions
    const dangerousForms = document.querySelectorAll('form[action*="reset"], form[action*="clear"]');
    dangerousForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const action = this.querySelector('input[name="action"]').value;
            let message = '';
            
            switch(action) {
                case 'clear_all_data':
                    message = 'Are you sure you want to clear ALL data? This action cannot be undone!';
                    break;
                case 'reset_database':
                    message = 'Are you sure you want to reset the database? This will delete ALL data and recreate tables!';
                    break;
                case 'reset_system':
                    message = 'Are you sure you want to perform a FACTORY RESET? This will completely reset the system to defaults!';
                    break;
            }
            
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});
</script>
