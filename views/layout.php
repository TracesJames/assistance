<?php
// Set timezone to Philippine Standard Time
date_default_timezone_set('Asia/Manila');

// Set default current page if not defined
if (!isset($currentPage)) {
    $currentPage = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $pageTitle ?? 'Financial Assistance Disbursement Tracker' ?> - The City Government of Valencia, Bukidnon</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    :root{--sidebar:#0f172a}
    html,body{height:100%}
    body{font-family:'Inter',system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,'Apple Color Emoji','Segoe UI Emoji','Segoe UI Symbol'}
    .card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 1px 2px rgba(0,0,0,.04);}
    .pill{padding:.25rem .5rem;border-radius:9999px;font-size:.75rem;font-weight:600}
    .muted{color:#6b7280}
    .progress{height:6px}
    .sidebar-link{display:flex;align-items:center;gap:.625rem;padding:.625rem .75rem;border-radius:.75rem;color:#cbd5e1;transition:all 0.2s ease}
    .sidebar-link:hover{background:rgba(255,255,255,.06);color:#fff;transform:translateX(4px)}
    .sidebar-link.active{background:rgba(255,255,255,.12);color:#fff}
    .backdrop{position:fixed;inset:0;background:rgba(2,6,23,.5);display:none;align-items:center;justify-content:center;z-index:50;backdrop-filter:blur(4px)}
    .backdrop.show{display:flex}
    .modal{position:fixed;inset:0;background:rgba(2,6,23,.5);display:none;align-items:center;justify-content:center;z-index:50;backdrop-filter:blur(4px)}
    .modal.show{display:flex}
    .modal-content{background:#fff;border-radius:14px;box-shadow:0 20px 25px -5px rgba(0,0,0,.1),0 10px 10px -5px rgba(0,0,0,.04);max-width:90vw;width:100%}
    .modal-header{display:flex;align-items:center;justify-content:between;padding:1.5rem;border-bottom:1px solid #e5e7eb}
    .modal-close{background:none;border:none;color:#9ca3af;cursor:pointer;padding:.5rem;border-radius:.375rem;transition:all 0.2s ease}
    .modal-close:hover{background:#f3f4f6;color:#6b7280}
    .fade-in{animation:fadeIn 0.3s ease-in}
    @keyframes fadeIn{from{opacity:0;transform:translateY(-20px)}to{opacity:1;transform:translateY(0)}}
    @keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}
    @keyframes flash{0%,50%,100%{opacity:1}25%,75%{opacity:0.3}}
    @keyframes slideInRight{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}
    @keyframes bounce{0%,20%,53%,80%,100%{transform:translate3d(0,0,0)}40%,43%{transform:translate3d(0,-8px,0)}70%{transform:translate3d(0,-4px,0)}90%{transform:translate3d(0,-2px,0)}}
  </style>
</head>
<body class="bg-slate-50">
  <!-- Shell -->
  <div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-64 bg-[var(--sidebar)] text-white px-4 py-5 flex flex-col shadow-xl">
      <div class="flex items-center gap-3 px-2 mb-6">
        <div class="w-9 h-9 rounded-xl bg-indigo-500/20 grid place-items-center">
          <i class="fas fa-hand-holding-heart text-indigo-400"></i>
        </div>
        <div>
          <p class="text-sm text-slate-300 leading-tight">Financial Management System</p>
          <h1 class="text-lg font-semibold">Assistance Tracker</h1>
        </div>
      </div>

      <nav class="space-y-1">
        <a href="index.php" class="sidebar-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
          <i class="fas fa-th-large"></i><span>Dashboard</span>
          <?php if ($currentPage === 'dashboard' && isset($dashboardData)): ?>
          <div class="ml-auto text-right">
            <div class="pill bg-emerald-500/15 text-emerald-300 text-xs">₱<?= number_format($dashboardData['daily_summary']['ceiling_amount'] ?? 0, 2) ?></div>
            <div class="text-xs text-slate-400 mt-1">
              <?php 
              $totalBudget = array_sum(array_column($dashboardData['funding_sources'], 'budget'));
              $ceilingPercentage = $totalBudget > 0 ? round(($dashboardData['daily_summary']['ceiling_amount'] / $totalBudget) * 100, 1) : 0;
              echo $ceilingPercentage . '% of budget';
              ?>
            </div>
          </div>
          <?php endif; ?>
        </a>
        
        <a href="daily-ceiling.php" class="sidebar-link <?= $currentPage === 'daily-ceiling' ? 'active' : '' ?>">
          <i class="fas fa-chart-line"></i><span>Daily Ceiling</span>
        </a>
        
        <a href="budget.php" class="sidebar-link <?= $currentPage === 'budget' ? 'active' : '' ?>">
          <i class="fas fa-wallet"></i><span>Budget</span>
        </a>
        
        <a href="reports.php" class="sidebar-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
          <i class="fas fa-chart-bar"></i><span>Reports</span>
        </a>
        
        <a href="settings.php" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
          <i class="fas fa-cog"></i><span>Settings</span>
        </a>
      </nav>

      <div class="mt-6 p-3 rounded-xl bg-white/5">
        <div class="flex items-center justify-between mb-2">
          <p class="text-xs text-slate-300">Philippine Standard Time</p>
          <div class="flex items-center gap-1">
            <div id="time-sync-indicator" class="w-2 h-2 rounded-full bg-green-500 animate-pulse cursor-pointer" title="Click to sync time"></div>
            <span class="text-xs text-slate-400">Live</span>
          </div>
        </div>
        <p id="today" class="font-semibold text-sm"><?= date('l, F j, Y') ?></p>
        <p id="current-time" class="text-xs text-slate-400 mt-1"><?= date('g:i:s A') ?></p>
        <p id="timezone-info" class="text-xs text-slate-500 mt-1">UTC+8 (Asia/Manila)</p>
        
        <!-- Auto-refresh status indicator -->
        <div id="auto-refresh-status" class="mt-3 pt-3 border-t border-white/10">
          <div class="flex items-center justify-between">
            <span class="text-xs text-slate-300">Auto-refresh</span>
            <div class="flex items-center">
              <div id="auto-refresh-indicator" class="w-2 h-2 rounded-full bg-green-500 mr-2"></div>
              <span id="auto-refresh-interval" class="text-xs text-slate-400">10s</span>
            </div>
          </div>
        </div>
      </div>

      <div class="mt-auto pt-6 text-xs text-slate-400">
        <div class="flex items-center gap-2 mb-2">
          <i class="fas fa-shield-alt text-green-400"></i>
          <span>System Status: Active</span>
        </div>
        <div class="text-xs text-slate-500">Database Connected</div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 px-6 py-6 lg:px-8">
      <header class="mb-6">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-2xl font-bold text-slate-800"><?= $pageTitle ?? 'Dashboard' ?></h2>
            <p class="muted"><?= $pageDescription ?? 'Overview of assistance tracking and fund management.' ?></p>
          </div>
          <div class="flex items-center gap-3">
            <!-- Auto-refresh indicator -->
            <div id="auto-refresh-indicator" class="flex items-center text-xs text-green-600 bg-green-50 px-2 py-1 rounded-full">
              <div class="w-2 h-2 rounded-full bg-green-500 mr-2 animate-pulse"></div>
              <span id="auto-refresh-interval">3s</span>
            </div>
            <?php if (isset($headerActions)): ?>
              <?= $headerActions ?>
            <?php else: ?>
            <button id="refresh-data" class="px-4 py-2 rounded-lg border hover:bg-slate-50 text-sm">
              <i class="fas fa-sync-alt mr-2"></i>Refresh
            </button>
            <button id="export-data" class="px-4 py-2 rounded-lg border hover:bg-slate-50 text-sm">
              <i class="fas fa-download mr-2"></i>Export
            </button>
            <?php endif; ?>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <div class="space-y-6">
        <?= $pageContent ?>
      </div>
    </main>
  </div>

  <!-- Notification Toast -->
  <div id="toast" class="fixed top-4 right-4 z-50 hidden">
    <div class="bg-white border rounded-lg shadow-lg p-4 max-w-sm">
      <div class="flex items-center gap-3">
        <div id="toast-icon" class="w-5 h-5"></div>
        <div>
          <div id="toast-title" class="font-medium text-slate-800"></div>
          <div id="toast-message" class="text-sm text-slate-600"></div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Common utility functions
    const peso = n => `₱${Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:2, maximumFractionDigits:2})}`;
    const todayFmt = () => new Date().toLocaleDateString('en-PH', {weekday:'long', year:'numeric', month:'long', day:'numeric'});
    
    // Toast notification system
    function showToast(type, title, message) {
      const toast = document.getElementById('toast');
      const icon = document.getElementById('toast-icon');
      const toastTitle = document.getElementById('toast-title');
      const toastMessage = document.getElementById('toast-message');

      const icons = {
        success: '<i class="fas fa-check-circle text-green-500"></i>',
        error: '<i class="fas fa-exclamation-circle text-red-500"></i>',
        warning: '<i class="fas fa-exclamation-triangle text-yellow-500"></i>',
        info: '<i class="fas fa-info-circle text-blue-500"></i>'
      };

      icon.innerHTML = icons[type] || icons.info;
      toastTitle.textContent = title;
      toastMessage.textContent = message;

      toast.classList.remove('hidden');
      toast.classList.add('fade-in');

      setTimeout(() => {
        toast.classList.add('hidden');
      }, 4000);
    }

    // Real-time clock for Philippine Standard Time (GMT+8)
    function updatePhilippineTime() {
      const now = new Date();
      // Convert to Philippine time (UTC+8)
      const philippineTime = new Date(now.getTime() + (8 * 60 * 60 * 1000));
      
      const todayElement = document.getElementById('today');
      const timeElement = document.getElementById('current-time');
      
      if (todayElement) {
        todayElement.textContent = philippineTime.toLocaleDateString('en-PH', {
          weekday: 'long',
          year: 'numeric',
          month: 'long',
          day: 'numeric'
        });
      }
      
      if (timeElement) {
        timeElement.textContent = philippineTime.toLocaleTimeString('en-PH', {
          hour: 'numeric',
          minute: '2-digit',
          second: '2-digit',
          hour12: true
        });
      }
    }

    // Common event listeners
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize and start real-time clock
      updatePhilippineTime();
      setInterval(updatePhilippineTime, 1000); // Update every second
      
      // Refresh data functionality
      const refreshBtn = document.getElementById('refresh-data');
      if (refreshBtn) {
        refreshBtn.addEventListener('click', async () => {
          try {
            location.reload();
            showToast('success', 'Data Refreshed', 'Page data has been updated');
          } catch (error) {
            showToast('error', 'Refresh Failed', 'Failed to refresh data');
          }
        });
      }

      // Export functionality
      const exportBtn = document.getElementById('export-data');
      if (exportBtn) {
        exportBtn.addEventListener('click', async () => {
          try {
            showToast('info', 'Export Feature', 'Export functionality will be implemented in the next version');
          } catch (error) {
            showToast('error', 'Export Failed', 'Failed to export data');
          }
        });
      }

      // =====================================================
      // REAL-TIME TIME SYNCHRONIZATION
      // =====================================================
      
      // Philippine Standard Time (UTC+8) configuration
      const PHILIPPINE_TIMEZONE = 'Asia/Manila';
      const UTC_OFFSET = 8; // UTC+8
      
      // Function to get current Philippine time
      function getPhilippineTime() {
        const now = new Date();
        
        // Use Intl.DateTimeFormat to get Philippine time directly
        const options = {
          timeZone: 'Asia/Manila',
          weekday: 'long',
          year: 'numeric',
          month: 'long',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
          hour12: true
        };
        
        // Get formatted date and time
        const dateFormatter = new Intl.DateTimeFormat('en-US', {
          timeZone: 'Asia/Manila',
          weekday: 'long',
          year: 'numeric',
          month: 'long',
          day: 'numeric'
        });
        
        const timeFormatter = new Intl.DateTimeFormat('en-US', {
          timeZone: 'Asia/Manila',
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
          hour12: true
        });
        
        const dateStr = dateFormatter.format(now);
        const timeStr = timeFormatter.format(now);
        
        return {
          date: dateStr,
          time: timeStr,
          timestamp: now.getTime()
        };
      }
      
      // Function to update time display
      function updateTimeDisplay() {
        try {
          const philippineTime = getPhilippineTime();
          
          // Update date and time elements
          const todayElement = document.getElementById('today');
          const currentTimeElement = document.getElementById('current-time');
          const timeSyncIndicator = document.getElementById('time-sync-indicator');
          
          if (todayElement) {
            todayElement.textContent = philippineTime.date;
          }
          
          if (currentTimeElement) {
            currentTimeElement.textContent = philippineTime.time;
          }
          
          // Update sync indicator
          if (timeSyncIndicator) {
            timeSyncIndicator.className = 'w-2 h-2 rounded-full bg-green-500 animate-pulse';
            timeSyncIndicator.title = `Time Synced - ${philippineTime.time}`;
          }
          
          // Update last updated time in reports if present
          const lastUpdatedElement = document.getElementById('last-updated');
          if (lastUpdatedElement) {
            lastUpdatedElement.textContent = `Updated: ${philippineTime.date} ${philippineTime.time}`;
          }
          
        } catch (error) {
          console.error('Error updating time display:', error);
          
          // Fallback to server time if client-side time fails
          const timeSyncIndicator = document.getElementById('time-sync-indicator');
          if (timeSyncIndicator) {
            timeSyncIndicator.className = 'w-2 h-2 rounded-full bg-yellow-500';
            timeSyncIndicator.title = 'Using server time';
          }
        }
      }
      
      // Function to sync with server time
      async function syncWithServerTime() {
        try {
          const response = await fetch('api/assistance_api.php?action=server_time');
          if (response.ok) {
            const data = await response.json();
            if (data.success) {
              const serverTime = new Date(data.data.server_time);
              const clientTime = new Date();
              const timeDiff = serverTime.getTime() - clientTime.getTime();
              
              // Store time difference for future calculations
              window.timeOffset = timeDiff;
              
              console.log('Time synced with server. Offset:', timeDiff, 'ms');
              console.log('Server time:', data.data.server_time);
              console.log('Client time:', clientTime.toISOString());
              console.log('Formatted server time:', data.data.formatted_time);
            }
          }
        } catch (error) {
          console.log('Server time sync failed, using client time:', error);
        }
      }
      
      // Debug function to check time accuracy
      function debugTimeSync() {
        const now = new Date();
        const philippineTime = getPhilippineTime();
        
        console.log('=== Time Debug Info ===');
        console.log('Client time (UTC):', now.toISOString());
        console.log('Client time (local):', now.toString());
        console.log('Philippine time (calculated):', philippineTime.time);
        console.log('Philippine date (calculated):', philippineTime.date);
        console.log('Timezone offset:', now.getTimezoneOffset());
        console.log('Browser timezone:', Intl.DateTimeFormat().resolvedOptions().timeZone);
        console.log('========================');
        
        // Show debug info in a toast
        showToast('info', 'Time Debug', `Client: ${now.toLocaleString()}<br>Philippine: ${philippineTime.time}`);
      }
      
      // Function to get synchronized time
      function getSynchronizedTime() {
        const now = new Date();
        if (window.timeOffset) {
          now.setTime(now.getTime() + window.timeOffset);
        }
        return now;
      }
      
      // Initialize time synchronization
      function initializeTimeSync() {
        // Initial sync with server
        syncWithServerTime();
        
        // Update time display immediately
        updateTimeDisplay();
        
        // Update time every second
        setInterval(updateTimeDisplay, 1000);
        
        // Re-sync with server every 5 minutes
        setInterval(syncWithServerTime, 5 * 60 * 1000);
        
        // Update time sync indicator
        const timeSyncIndicator = document.getElementById('time-sync-indicator');
        if (timeSyncIndicator) {
          timeSyncIndicator.addEventListener('click', () => {
            syncWithServerTime();
            debugTimeSync();
            showToast('info', 'Time Sync', 'Synchronizing with server time...');
          });
        }
      }
      
      // Start time synchronization when page loads
      document.addEventListener('DOMContentLoaded', initializeTimeSync);
      
      // Also start immediately if DOM is already loaded
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeTimeSync);
      } else {
        initializeTimeSync();
      }
      
      // Add keyboard shortcut for time debugging (Ctrl+Shift+T)
      document.addEventListener('keydown', (e) => {
        if (e.ctrlKey && e.shiftKey && e.key === 'T') {
          e.preventDefault();
          debugTimeSync();
          syncWithServerTime();
        }
      });
    });
  </script>
</body>
</html>
