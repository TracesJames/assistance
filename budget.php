<?php
require_once 'config/database.php';
session_start();

// Get funding sources
try {
    $fundingSources = fetchAll("SELECT * FROM v_fund_status ORDER BY name");
} catch (Exception $e) {
    $fundingSources = fetchAll("SELECT 
        id, name, budget, allocated as used_amount, 
        (budget - allocated) as remaining_budget,
        CASE 
            WHEN budget > 0 THEN ROUND((allocated / budget) * 100, 2)
            ELSE 0 
        END as utilization_rate
    FROM funding_sources 
    WHERE status = 'Active' 
    ORDER BY name");
}

$totalBudget = array_sum(array_column($fundingSources, 'budget'));
$totalUsed = array_sum(array_column($fundingSources, 'used_amount'));
$totalRemaining = $totalBudget - $totalUsed;
$utilizationPercentage = $totalBudget > 0 ? round(($totalUsed / $totalBudget) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Management - Financial Assistance System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .glass-effect { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); }
        .card { background: #fff; border-radius: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.1); border: 1px solid rgba(255,255,255,0.2); }
        .modal { position: fixed; inset: 0; background: rgba(0,0,0,0.8); display: none; align-items: center; justify-content: center; z-index: 50; backdrop-filter: blur(8px); }
        .modal.show { display: flex; animation: fadeIn 0.3s ease-out; }
        .modal-content { background: #fff; border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); max-width: 90vw; width: 100%; transform: scale(0.9); transition: transform 0.3s ease; }
        .modal.show .modal-content { transform: scale(1); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4); }
        .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; padding: 12px 24px; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; }
        .btn-secondary:hover { background: #e2e8f0; border-color: #cbd5e1; }
        .progress-bar { background: linear-gradient(90deg, #10b981, #059669, #047857); height: 8px; border-radius: 4px; transition: width 0.5s ease; }
        .progress-bar.warning { background: linear-gradient(90deg, #f59e0b, #d97706, #b45309); }
        .progress-bar.danger { background: linear-gradient(90deg, #ef4444, #dc2626, #b91c1c); }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .animate-slide-up { animation: slideUp 0.5s ease-out; }
        .floating-card { transition: all 0.3s ease; }
        .floating-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
        .sidebar { width: 280px; background: linear-gradient(180deg, #1e293b 0%, #334155 100%); color: white; height: 100vh; position: fixed; left: 0; top: 0; z-index: 40; }
        .sidebar-content { padding: 2rem 1.5rem; height: 100%; display: flex; flex-direction: column; }
        .sidebar-header { margin-bottom: 2rem; }
        .sidebar-nav { flex: 1; }
        .sidebar-link { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.75rem; color: #cbd5e1; text-decoration: none; transition: all 0.3s ease; margin-bottom: 0.5rem; }
        .sidebar-link:hover { background: rgba(255, 255, 255, 0.1); color: white; }
        .sidebar-link.active { background: rgba(102, 126, 234, 0.2); color: white; border: 1px solid rgba(102, 126, 234, 0.3); }
        .main-content { margin-left: 280px; min-height: 100vh; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); }
        .content-wrapper { padding: 2rem; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <!-- Sidebar/Slider Menu -->
        <aside class="sidebar">
            <div class="sidebar-content">
                <div class="sidebar-header">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 grid place-items-center">
                            <i class="fas fa-hand-holding-heart text-2xl text-indigo-400"></i>
                        </div>
                        <div>
                            <p class="text-sm text-slate-300 leading-tight">Financial Management</p>
                            <h1 class="text-lg font-semibold text-white">Assistance Tracker</h1>
                        </div>
                    </div>
                </div>

                <nav class="sidebar-nav">
                    <a href="index.php" class="sidebar-link">
                        <i class="fas fa-th-large text-lg"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="daily-ceiling.php" class="sidebar-link">
                        <i class="fas fa-chart-pie text-lg"></i>
                        <span>Daily Ceiling</span>
                    </a>
                    <a href="budget.php" class="sidebar-link active">
                        <i class="fas fa-wallet text-lg"></i>
                        <span>Budget</span>
                    </a>
                    <a href="reports.php" class="sidebar-link">
                        <i class="fas fa-chart-bar text-lg"></i>
                        <span>Reports</span>
                    </a>
                    <a href="settings.php" class="sidebar-link">
                        <i class="fas fa-cog text-lg"></i>
                        <span>Settings</span>
                    </a>
                </nav>

                <div class="mt-auto p-4 rounded-xl bg-white/5">
                    <p class="text-xs text-slate-300">Today's Date</p>
                    <p class="font-semibold text-white"><?= date('l, F j, Y') ?></p>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-wrapper">
                <!-- Header -->
                <header class="mb-8">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-3xl font-bold text-slate-800">Budget Management</h2>
                            <p class="text-slate-600 text-lg">Manage funding sources and budget allocations for financial assistance programs.</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <button id="add-funding-source-btn" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i>Add New Source
                            </button>
                            <button id="refresh-data" class="btn-secondary">
                                <i class="fas fa-sync-alt mr-2"></i>Refresh
                            </button>
                        </div>
                    </div>
                </header>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-xl animate-slide-up">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-check-circle text-green-500"></i>
                        <span><?= htmlspecialchars($_SESSION['success_message']) ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-xl animate-slide-up">
                    <div class="flex items-center gap-3">
                        <i class="fas fa-exclamation-circle text-red-500"></i>
                        <span><?= htmlspecialchars($_SESSION['error_message']) ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Budget Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="card p-6 floating-card">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-100 grid place-items-center">
                                <i class="fas fa-coins text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm">Total Budget</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalBudget, 2) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="card p-6 floating-card">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-green-100 grid place-items-center">
                                <i class="fas fa-piggy-bank text-green-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm">Available</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalRemaining, 2) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="card p-6 floating-card">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-orange-100 grid place-items-center">
                                <i class="fas fa-chart-line text-orange-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm">Used</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalUsed, 2) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="card p-6 floating-card">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-purple-100 grid place-items-center">
                                <i class="fas fa-percentage text-purple-600 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-slate-500 text-sm">Utilization</p>
                                <p class="text-2xl font-bold text-slate-800"><?= $utilizationPercentage ?>%</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-8">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-800">Funding Sources</h2>
                        <p class="text-slate-600">Manage and monitor your budget allocations</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button id="add-funding-source-btn-2" class="btn-primary">
                            <i class="fas fa-plus mr-2"></i>Add New Source
                        </button>
                    </div>
                </div>

                <!-- Funding Sources Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php if (empty($fundingSources)): ?>
                    <div class="lg:col-span-2 xl:col-span-3">
                        <div class="card p-12 text-center">
                            <div class="w-20 h-20 rounded-full bg-slate-100 grid place-items-center mx-auto mb-6">
                                <i class="fas fa-wallet text-3xl text-slate-400"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-slate-700 mb-2">No Funding Sources Yet</h3>
                            <p class="text-slate-500 mb-6">Get started by adding your first funding source</p>
                            <button id="add-funding-source-empty" class="btn-primary">
                                <i class="fas fa-plus mr-2"></i>Add First Source
                            </button>
                        </div>
                    </div>
                    <?php else: ?>
                        <?php foreach ($fundingSources as $source): ?>
                        <?php 
                        $utilization = $source['budget'] > 0 ? round(($source['used_amount'] / $source['budget']) * 100, 1) : 0;
                        $progressClass = $utilization > 80 ? 'danger' : ($utilization > 60 ? 'warning' : '');
                        ?>
                        <div class="card p-6 floating-card">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex-1">
                                    <h3 class="font-semibold text-slate-800 text-lg mb-1"><?= htmlspecialchars($source['name']) ?></h3>
                                    <p class="text-slate-500 text-sm">Funding Source</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button onclick="editFundingSource(<?= $source['id'] ?>)" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition-colors grid place-items-center" title="Edit">
                                        <i class="fas fa-edit text-sm"></i>
                                    </button>
                                    <button onclick="deleteFundingSource(<?= $source['id'] ?>, '<?= htmlspecialchars($source['name']) ?>')" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition-colors grid place-items-center" title="Delete">
                                        <i class="fas fa-trash text-sm"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <div class="grid grid-cols-3 gap-3 text-center">
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Budget</p>
                                        <p class="font-semibold text-slate-800">₱<?= number_format($source['budget'], 2) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Used</p>
                                        <p class="font-semibold text-slate-800">₱<?= number_format($source['used_amount'], 2) ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-slate-500 mb-1">Available</p>
                                        <p class="font-semibold text-slate-800">₱<?= number_format($source['remaining_budget'], 2) ?></p>
                                    </div>
                                </div>
                                
                                <div class="space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-slate-600">Utilization</span>
                                        <span class="font-medium text-slate-800"><?= $utilization ?>%</span>
                                    </div>
                                    <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                                        <div class="progress-bar <?= $progressClass ?>" style="width: <?= $utilization ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Budget Insights -->
                <div class="mt-12">
                    <div class="card p-6">
                        <h3 class="text-xl font-semibold text-slate-800 mb-4">Budget Insights</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center p-4 bg-blue-50 rounded-xl">
                                <div class="w-12 h-12 rounded-xl bg-blue-100 grid place-items-center mx-auto mb-3">
                                    <i class="fas fa-chart-pie text-blue-600"></i>
                                </div>
                                <p class="text-sm text-slate-600 mb-1">Total Sources</p>
                                <p class="text-2xl font-bold text-blue-600"><?= count($fundingSources) ?></p>
                            </div>
                            
                            <div class="text-center p-4 bg-green-50 rounded-xl">
                                <div class="w-12 h-12 rounded-xl bg-green-100 grid place-items-center mx-auto mb-3">
                                    <i class="fas fa-check-circle text-green-600"></i>
                                </div>
                                <p class="text-sm text-slate-600 mb-1">Healthy Sources</p>
                                <p class="text-2xl font-bold text-green-600"><?= count(array_filter($fundingSources, function($s) { return ($s['budget'] > 0 && ($s['used_amount'] / $s['budget']) <= 0.6); })) ?></p>
                            </div>
                            
                            <div class="text-center p-4 bg-orange-50 rounded-xl">
                                <div class="w-12 h-12 rounded-xl bg-orange-100 grid place-items-center mx-auto mb-3">
                                    <i class="fas fa-exclamation-triangle text-orange-600"></i>
                                </div>
                                <p class="text-sm text-slate-600 mb-1">High Utilization</p>
                                <p class="text-2xl font-bold text-orange-600"><?= count(array_filter($fundingSources, function($s) { return ($s['budget'] > 0 && ($s['used_amount'] / $s['budget']) > 0.8); })) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Funding Source Modal -->
    <div id="funding-modal" class="modal">
        <div class="modal-content max-w-lg">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="modal-title" class="text-2xl font-bold text-slate-800">Add Funding Source</h3>
                    <button class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 transition-colors grid place-items-center" onclick="closeFundingModal()">
                        <i class="fas fa-times text-slate-600"></i>
                    </button>
                </div>
                
                <form id="funding-form" class="space-y-6">
                    <input type="hidden" id="source-id" name="id">
                    
                    <div>
                        <label for="source-name" class="block text-sm font-semibold text-slate-700 mb-2">Source Name</label>
                        <input type="text" id="source-name" name="name" required 
                               class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="e.g., General Fund, Special Projects">
                    </div>
                    
                    <div>
                        <label for="source-budget" class="block text-sm font-semibold text-slate-700 mb-2">Budget Amount (PHP)</label>
                        <input type="number" id="source-budget" name="budget" required step="0.01" min="0"
                               class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors"
                               placeholder="0.00">
                    </div>
                    
                    <div>
                        <label for="source-description" class="block text-sm font-semibold text-slate-700 mb-2">Description</label>
                        <textarea id="source-description" name="description" rows="3"
                                  class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors resize-none"
                                  placeholder="Brief description of this funding source"></textarea>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="source-start-date" class="block text-sm font-semibold text-slate-700 mb-2">Start Date</label>
                            <input type="date" id="source-start-date" name="start_date"
                                   class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                        </div>
                        <div>
                            <label for="source-end-date" class="block text-sm font-semibold text-slate-700 mb-2">End Date</label>
                            <input type="date" id="source-end-date" name="end_date"
                                   class="w-full px-4 py-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                        </div>
                    </div>
                    
                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="closeFundingModal()" class="btn-secondary flex-1">
                            Cancel
                        </button>
                        <button type="submit" class="btn-primary flex-1">
                            <i class="fas fa-save mr-2"></i>Save Source
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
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

        // Modal functions
        function openFundingModal() {
            document.getElementById("funding-modal").classList.add("show");
            document.getElementById("modal-title").textContent = "Add Funding Source";
            document.getElementById("funding-form").reset();
            document.getElementById("source-id").value = "";
        }

        function closeFundingModal() {
            document.getElementById("funding-modal").classList.remove("show");
        }

        // Edit funding source
        function editFundingSource(id) {
            const sources = <?= json_encode($fundingSources) ?>;
            const source = sources.find(s => s.id == id);
            if (!source) return;
            
            document.getElementById("modal-title").textContent = "Edit Funding Source";
            document.getElementById("source-id").value = source.id;
            document.getElementById("source-name").value = source.name;
            document.getElementById("source-budget").value = source.budget;
            document.getElementById("source-description").value = source.description || "";
            document.getElementById("source-start-date").value = source.start_date || "";
            document.getElementById("source-end-date").value = source.end_date || "";
            
            document.getElementById("funding-modal").classList.add("show");
        }

        // Delete funding source
        function deleteFundingSource(id, name) {
            if (!confirm(`Are you sure you want to delete "${name}"? This action cannot be undone.`)) {
                return;
            }
            
            try {
                fetch(`api/budget_api.php?action=delete_funding_source`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                    },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast("success", "Success", result.message);
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        // Handle specific error types
                        if (result.error_type === 'has_associated_requests') {
                            showDetailedError(result, id);
                        } else {
                            showToast("error", "Error", result.message || "Failed to delete funding source");
                        }
                    }
                })
                .catch(error => {
                    showToast("error", "Error", "Failed to delete funding source. Please try again.");
                });
            } catch (error) {
                showToast("error", "Error", "Failed to delete funding source. Please try again.");
            }
        }

        // Show detailed error with options
        function showDetailedError(result, sourceId) {
            const modal = document.createElement('div');
            modal.className = 'modal show';
            modal.innerHTML = `
                <div class="modal-content max-w-lg">
                    <div class="p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-full bg-red-100 grid place-items-center">
                                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-800">Cannot Delete Funding Source</h3>
                                <p class="text-slate-600">This funding source has associated assistance requests</p>
                            </div>
                        </div>
                        
                        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                            <p class="text-red-800 font-medium">${result.message}</p>
                        </div>
                        
                        <div class="mb-6">
                            <h4 class="font-semibold text-slate-800 mb-3">What you can do:</h4>
                            <ul class="space-y-2 text-sm text-slate-600">
                                ${result.suggestions.map(suggestion => `<li class="flex items-start gap-2"><i class="fas fa-arrow-right text-slate-400 mt-1"></i><span>${suggestion}</span></li>`).join('')}
                            </ul>
                        </div>
                        
                        <div class="flex gap-3">
                            <button onclick="markAsInactive(${sourceId})" class="btn-primary flex-1">
                                <i class="fas fa-eye-slash mr-2"></i>Mark as Inactive
                            </button>
                            <button onclick="closeErrorModal()" class="btn-secondary flex-1">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }

        // Mark funding source as inactive
        function markAsInactive(sourceId) {
            closeErrorModal();
            
            fetch(`api/budget_api.php?action=mark_funding_source_inactive`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({ id: sourceId })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast("success", "Success", result.message);
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast("error", "Error", result.message || "Failed to mark funding source as inactive");
                }
            })
            .catch(error => {
                showToast("error", "Error", "Failed to mark funding source as inactive. Please try again.");
            });
        }

        // Close error modal
        function closeErrorModal() {
            const modal = document.querySelector('.modal.show');
            if (modal) {
                modal.remove();
            }
        }

        // Form submission
        document.getElementById("funding-form").addEventListener("submit", function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            const isEdit = data.id !== "";
            
            const action = isEdit ? "update_funding_source" : "add_funding_source";
            
            fetch(`api/budget_api.php?action=${action}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast("success", "Success", result.message);
                    closeFundingModal();
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    throw new Error(result.message || "Failed to save funding source");
                }
            })
            .catch(error => {
                showToast("error", "Error", error.message || "Failed to save funding source");
            });
        });

        // Button event listeners
        document.getElementById("add-funding-source-btn").addEventListener("click", openFundingModal);
        document.getElementById("add-funding-source-btn-2").addEventListener("click", openFundingModal);
        document.getElementById("add-funding-source-empty").addEventListener("click", openFundingModal);
        document.getElementById("refresh-data").addEventListener("click", () => {
            location.reload();
            showToast("success", "Refreshed", "Budget data has been updated");
        });

        // Initialize
        document.addEventListener("DOMContentLoaded", function() {
            console.log("Budget page loaded successfully");
            // Clear session messages
            <?php 
            if (isset($_SESSION['success_message'])) unset($_SESSION['success_message']);
            if (isset($_SESSION['error_message'])) unset($_SESSION['error_message']);
            ?>
        });
    </script>
</body>
</html>
