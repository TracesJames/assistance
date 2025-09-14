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
          <i class="fas fa-chart-pie"></i><span>Daily Ceiling</span>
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
        <p class="text-xs text-slate-300">Today's Date</p>
        <p id="today" class="font-semibold"><?= date('l, F j, Y') ?></p>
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

    // Common event listeners
    document.addEventListener('DOMContentLoaded', function() {
      // Set today's date
      const todayElement = document.getElementById('today');
      if (todayElement) {
        todayElement.textContent = todayFmt();
      }
      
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
    });
  </script>
</body>
</html>
