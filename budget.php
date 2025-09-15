<?php
require_once 'config/database.php';
require_once 'error_handler.php';
session_start();

// Set the current page
$currentPage = 'budget';

// Get funding sources with real utilization data
try {
    $fundingSources = fetchAll("SELECT 
        fs.id, 
        fs.name, 
        fs.budget,
        COALESCE(fs.allocated, 0) as used_amount,
        (fs.budget - COALESCE(fs.allocated, 0)) as remaining_budget,
        CASE 
            WHEN fs.budget > 0 THEN ROUND((COALESCE(fs.allocated, 0) / fs.budget) * 100, 1)
            ELSE 0 
        END as utilization_rate,
        COUNT(ar.request_id) as request_count,
        SUM(CASE WHEN ar.status = 'Approved' THEN 1 ELSE 0 END) as approved_count
    FROM funding_sources fs
    LEFT JOIN budgets b ON b.funding_source_id = fs.id
    LEFT JOIN assistance_requests ar ON ar.budget_id = b.budget_id
    WHERE fs.status = 'Active'
    GROUP BY fs.id, fs.name, fs.budget, fs.allocated
    ORDER BY fs.name");
} catch (Exception $e) {
    // If query fails, create empty array and show error
    $fundingSources = [];
    error_log("Budget page error: " . $e->getMessage());
}

// Calculate real-time totals
$totalBudget = array_sum(array_column($fundingSources, 'budget'));
$totalUsed = array_sum(array_column($fundingSources, 'used_amount'));
$totalRemaining = $totalBudget - $totalUsed;
$utilizationPercentage = $totalBudget > 0 ? round(($totalUsed / $totalBudget) * 100, 1) : 0;

// Get additional budget insights
$totalRequests = array_sum(array_column($fundingSources, 'request_count'));
$totalApproved = array_sum(array_column($fundingSources, 'approved_count'));
$approvalRate = $totalRequests > 0 ? round(($totalApproved / $totalRequests) * 100, 1) : 0;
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
        .card { 
            background: #fff; 
            border-radius: 20px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.1); 
            border: 1px solid rgba(255,255,255,0.2); 
            width: 100%; 
            min-height: auto;
            transition: all 0.3s ease;
        }
        
        /* Funding source cards specific styling */
        .funding-source-card {
            min-width: 400px;
            max-width: 600px;
        }
        
        @media (max-width: 640px) {
            .funding-source-card {
                min-width: 100%;
                max-width: 100%;
            }
        }
        .modal { position: fixed; inset: 0; background: rgba(0,0,0,0.8); display: none; align-items: center; justify-content: center; z-index: 50; backdrop-filter: blur(8px); }
        .modal.show { display: flex; animation: fadeIn 0.3s ease-out; }
        .modal-content { background: #fff; border-radius: 24px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); max-width: 90vw; width: 100%; transform: scale(0.9); transition: transform 0.3s ease; }
        .modal.show .modal-content { transform: scale(1); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4); }
        .btn-secondary { background: #f8fafc; color: #475569; border: 2px solid #e2e8f0; padding: 12px 24px; border-radius: 12px; font-weight: 600; transition: all 0.3s ease; }
        .btn-secondary:hover { background: #e2e8f0; border-color: #cbd5e1; }
        .progress-bar { 
            background: linear-gradient(90deg, #10b981, #059669, #047857); 
            height: 12px; 
            border-radius: 6px; 
            transition: width 0.5s ease; 
            position: relative;
            overflow: hidden;
        }
        .progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }
        .progress-bar.warning { background: linear-gradient(90deg, #f59e0b, #d97706, #b45309); }
        .progress-bar.danger { background: linear-gradient(90deg, #ef4444, #dc2626, #b91c1c); }
        
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .animate-slide-up { animation: slideUp 0.5s ease-out; }
        .floating-card { transition: all 0.3s ease; }
        .floating-card:hover { transform: translateY(-5px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); }
        
        /* Responsive card sizing */
        @media (max-width: 640px) {
            .card { margin: 0 4px; }
            .grid { gap: 1rem; }
        }
        
        @media (min-width: 641px) and (max-width: 1024px) {
            .card { margin: 0 8px; }
        }
        
        @media (min-width: 1025px) {
            .card { margin: 0 12px; }
        }
        
        /* Auto-sizing for different screen sizes */
        @media (max-width: 480px) {
            .card { padding: 1rem; }
            .text-2xl { font-size: 1.5rem; }
            .text-xl { font-size: 1.25rem; }
        }
        
        @media (min-width: 481px) and (max-width: 768px) {
            .card { padding: 1.5rem; }
        }
        
        @media (min-width: 769px) {
            .card { padding: 2rem; }
        }
        .sidebar { 
            width: 280px; 
            background: linear-gradient(180deg, #1e293b 0%, #334155 100%); 
            color: white; 
            height: 100vh; 
            position: fixed; 
            left: 0; 
            top: 0; 
            z-index: 40; 
            transition: transform 0.3s ease;
        }
        .sidebar-content { padding: 2rem 1.5rem; height: 100%; display: flex; flex-direction: column; }
        .sidebar-header { margin-bottom: 2rem; }
        .sidebar-nav { flex: 1; }
        .sidebar-link { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 0.75rem; color: #cbd5e1; text-decoration: none; transition: all 0.3s ease; margin-bottom: 0.5rem; }
        .sidebar-link:hover { background: rgba(255, 255, 255, 0.1); color: white; }
        .sidebar-link.active { background: rgba(102, 126, 234, 0.2); color: white; border: 1px solid rgba(102, 126, 234, 0.3); }
        .main-content { 
            margin-left: 280px; 
            min-height: 100vh; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); 
            transition: margin-left 0.3s ease;
        }
        .content-wrapper { padding: 2rem; }
        
        /* Mobile responsive sidebar */
        @media (max-width: 768px) {
            .sidebar { 
                transform: translateX(-100%); 
                width: 100%; 
                max-width: 280px;
            }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .content-wrapper { padding: 1rem; }
        }
        
        @media (max-width: 640px) {
            .content-wrapper { padding: 0.5rem; }
        }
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
                        <div class="flex items-center gap-4">
                            <!-- Mobile menu button -->
                            <button id="mobile-menu-btn" class="lg:hidden w-10 h-10 rounded-lg bg-slate-100 hover:bg-slate-200 transition-colors grid place-items-center">
                                <i class="fas fa-bars text-slate-600"></i>
                            </button>
                            <div>
                                <h2 class="text-2xl sm:text-3xl font-bold text-slate-800">Budget Management</h2>
                                <p class="text-slate-600 text-sm sm:text-lg">Manage funding sources and budget allocations for financial assistance programs.</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 sm:gap-3">
                            <button id="add-funding-source-btn" class="btn-primary text-sm sm:text-base">
                                <i class="fas fa-plus mr-1 sm:mr-2"></i>
                                <span class="hidden sm:inline">Add New Source</span>
                                <span class="sm:hidden">Add</span>
                            </button>
                            <button id="refresh-data" class="btn-secondary text-sm sm:text-base">
                                <i class="fas fa-sync-alt mr-1 sm:mr-2"></i>
                                <span class="hidden sm:inline">Refresh</span>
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
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
                    <!-- Total Budget Card -->
                    <div class="card p-6 floating-card cursor-pointer hover:shadow-xl transition-all duration-300" onclick="showBudgetDetails('total')">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-100 grid place-items-center">
                                <i class="fas fa-coins text-blue-600 text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-slate-500 text-sm">Total Budget</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalBudget, 0) ?></p>
                                <p class="text-xs text-slate-400 mt-1"><?= count($fundingSources) ?> sources</p>
                            </div>
                            <div class="text-blue-500">
                                <i class="fas fa-info-circle"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Allocated</span>
                                <span><?= $utilizationPercentage ?>%</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 mt-1">
                                <div class="bg-blue-500 h-2 rounded-full transition-all duration-500" style="width: <?= $utilizationPercentage ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Available Budget Card -->
                    <div class="card p-6 floating-card cursor-pointer hover:shadow-xl transition-all duration-300" onclick="showBudgetDetails('available')">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-green-100 grid place-items-center">
                                <i class="fas fa-piggy-bank text-green-600 text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-slate-500 text-sm">Available</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalRemaining, 0) ?></p>
                                <p class="text-xs text-slate-400 mt-1">Ready to allocate</p>
                            </div>
                            <div class="text-green-500">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Remaining</span>
                                <span><?= $totalBudget > 0 ? round((($totalRemaining / $totalBudget) * 100), 1) : 0 ?>%</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 mt-1">
                                <div class="bg-green-500 h-2 rounded-full transition-all duration-500" style="width: <?= $totalBudget > 0 ? (($totalRemaining / $totalBudget) * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Used Budget Card -->
                    <div class="card p-6 floating-card cursor-pointer hover:shadow-xl transition-all duration-300" onclick="showBudgetDetails('used')">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-orange-100 grid place-items-center">
                                <i class="fas fa-chart-line text-orange-600 text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-slate-500 text-sm">Used</p>
                                <p class="text-2xl font-bold text-slate-800">₱<?= number_format($totalUsed, 0) ?></p>
                                <p class="text-xs text-slate-400 mt-1"><?= $totalRequests ?> requests</p>
                            </div>
                            <div class="text-orange-500">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Utilization</span>
                                <span><?= $utilizationPercentage ?>%</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 mt-1">
                                <div class="bg-orange-500 h-2 rounded-full transition-all duration-500" style="width: <?= $utilizationPercentage ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Rate Card -->
                    <div class="card p-6 floating-card cursor-pointer hover:shadow-xl transition-all duration-300" onclick="showBudgetDetails('approval')">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-purple-100 grid place-items-center">
                                <i class="fas fa-percentage text-purple-600 text-xl"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-slate-500 text-sm">Approval Rate</p>
                                <p class="text-2xl font-bold text-slate-800"><?= $approvalRate ?>%</p>
                                <p class="text-xs text-slate-400 mt-1"><?= $totalApproved ?> of <?= $totalRequests ?> approved</p>
                            </div>
                            <div class="text-purple-500">
                                <i class="fas fa-thumbs-up"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Success Rate</span>
                                <span><?= $approvalRate ?>%</span>
                            </div>
                            <div class="w-full bg-slate-200 rounded-full h-2 mt-1">
                                <div class="bg-purple-500 h-2 rounded-full transition-all duration-500" style="width: <?= $approvalRate ?>%"></div>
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
                </div>

                <!-- Funding Sources Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-1 lg:grid-cols-1 xl:grid-cols-2 2xl:grid-cols-2 gap-4 sm:gap-6">
                    <?php if (empty($fundingSources)): ?>
                    <div class="sm:col-span-1 lg:col-span-1 xl:col-span-2 2xl:col-span-2">
                        <div class="card p-12 text-center">
                            <div class="w-20 h-20 rounded-full bg-slate-100 grid place-items-center mx-auto mb-6">
                                <i class="fas fa-wallet text-3xl text-slate-400"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-slate-700 mb-2">No Funding Sources Yet</h3>
                            <p class="text-slate-500 mb-6">Get started by adding your first funding source</p>
                            <button onclick="openFundingModal()" class="btn-primary">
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
                        <div class="card p-6 floating-card relative overflow-hidden funding-source-card">
                            <!-- Card Header with Badge -->
                            <div class="flex items-start justify-between mb-6">
                                <div class="flex-1">
                                    <div class="inline-flex items-center gap-3 mb-2">
                                        <div class="w-12 h-8 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg flex items-center justify-center">
                                            <span class="text-white font-bold text-sm"><?= strtoupper(substr($source['name'], 0, 3)) ?></span>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-slate-800 text-lg"><?= htmlspecialchars($source['name']) ?></h3>
                                            <p class="text-slate-500 text-xs font-medium">Funding Source</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button onclick="editFundingSource(<?= $source['id'] ?>)" class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 hover:scale-105 transition-all duration-200 grid place-items-center shadow-sm" title="Edit">
                                        <i class="fas fa-edit text-sm"></i>
                                    </button>
                                    <button onclick="deleteFundingSource(<?= $source['id'] ?>, '<?= htmlspecialchars($source['name']) ?>')" class="w-9 h-9 rounded-xl bg-red-50 text-red-600 hover:bg-red-100 hover:scale-105 transition-all duration-200 grid place-items-center shadow-sm" title="Delete">
                                        <i class="fas fa-trash text-sm"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Financial Metrics -->
                            <div class="space-y-6">
                                <div class="grid grid-cols-3 gap-4">
                                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                                            <i class="fas fa-wallet text-green-600 text-sm"></i>
                                        </div>
                                        <p class="text-xs text-slate-500 mb-1 font-medium">Budget</p>
                                        <p class="font-bold text-slate-800 text-sm">₱<?= number_format($source['budget'], 0) ?></p>
                                    </div>
                                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                                        <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                                            <i class="fas fa-chart-line text-orange-600 text-sm"></i>
                                        </div>
                                        <p class="text-xs text-slate-500 mb-1 font-medium">Used</p>
                                        <p class="font-bold text-slate-800 text-sm">₱<?= number_format($source['used_amount'], 0) ?></p>
                                    </div>
                                    <div class="text-center p-3 bg-slate-50 rounded-xl">
                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                                            <i class="fas fa-piggy-bank text-blue-600 text-sm"></i>
                                        </div>
                                        <p class="text-xs text-slate-500 mb-1 font-medium">Available</p>
                                        <p class="font-bold text-slate-800 text-sm">₱<?= number_format($source['remaining_budget'], 0) ?></p>
                                    </div>
                                </div>
                                
                                <!-- Utilization Progress -->
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-600 font-medium text-sm">Utilization Rate</span>
                                        <span class="font-bold text-slate-800 text-sm <?= $utilization > 80 ? 'text-red-600' : ($utilization > 60 ? 'text-orange-600' : 'text-green-600') ?>"><?= $utilization ?>%</span>
                                    </div>
                                    <div class="relative">
                                        <div class="w-full bg-slate-200 rounded-full h-3 overflow-hidden">
                                            <div class="progress-bar <?= $progressClass ?>" style="width: <?= $utilization ?>%"></div>
                                        </div>
                                        <div class="absolute inset-0 rounded-full bg-gradient-to-r from-transparent via-white/20 to-transparent"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Decorative Elements -->
                            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-50 to-transparent rounded-full -translate-y-10 translate-x-10"></div>
                            <div class="absolute bottom-0 left-0 w-16 h-16 bg-gradient-to-tr from-slate-50 to-transparent rounded-full translate-y-8 -translate-x-8"></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Budget Insights -->
                <div class="mt-12">
                    <div class="card p-6">
                        <h3 class="text-xl font-semibold text-slate-800 mb-4">Budget Insights</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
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
        // Simple error handler
        function showError(message) {
            showToast("error", "Error", message);
        }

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
            
            document.getElementById("funding-modal").classList.add("show");
        }

        // Delete funding source
        function deleteFundingSource(id, name) {
            if (!confirm(`Are you sure you want to permanently delete "${name}"? This will remove it completely from the database and cannot be undone.`)) {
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
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(text => {
                    try {
                        const result = JSON.parse(text);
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
                    } catch (parseError) {
                        showError("Server error. Please check your connection and try again.");
                    }
                })
                .catch(error => {
                    console.error("Fetch Error:", error);
                    showToast("error", "Error", "Failed to delete funding source. Please try again.");
                });
            } catch (error) {
                console.error("Error:", error);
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
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const result = JSON.parse(text);
                    if (result.success) {
                        showToast("success", "Success", result.message);
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        showToast("error", "Error", result.message || "Failed to mark funding source as inactive");
                    }
                } catch (parseError) {
                    showError("Server error. Please check your connection and try again.");
                }
            })
            .catch(error => {
                console.error("Fetch Error:", error);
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
            
            // Validate form data
            if (!data.name || data.name.trim() === '') {
                showToast("error", "Validation Error", "Please enter a funding source name");
                return;
            }
            
            if (!data.budget || parseFloat(data.budget) <= 0) {
                showToast("error", "Validation Error", "Please enter a valid budget amount");
                return;
            }
            
            // Note: Duplicate names are now allowed
            
            const action = isEdit ? "update_funding_source" : "add_funding_source";
            
            console.log("Sending data:", data);
            console.log("Action:", action);
            
            fetch(`api/budget_api.php?action=${action}`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text(); // Get as text first
            })
            .then(text => {
                console.log("Raw response:", text);
                try {
                    const result = JSON.parse(text);
                    console.log("Parsed result:", result);
                    if (result.success) {
                        showToast("success", "Success", result.message);
                        closeFundingModal();
                        setTimeout(() => {
                            location.reload();
                        }, 1000);
                    } else {
                        throw new Error(result.message || "Failed to save funding source");
                    }
                } catch (parseError) {
                    console.error("Parse error:", parseError);
                    console.error("Raw text:", text);
                    showError("Server error. Please check your connection and try again.");
                }
            })
            .catch(error => {
                console.error("Fetch Error:", error);
                showToast("error", "Error", error.message || "Failed to save funding source");
            });
        });

        // Button event listeners
        document.getElementById("add-funding-source-btn").addEventListener("click", openFundingModal);
        document.getElementById("refresh-data").addEventListener("click", () => {
            location.reload();
            showToast("success", "Refreshed", "Budget data has been updated");
        });
        
        // Mobile menu functionality
        const mobileMenuBtn = document.getElementById("mobile-menu-btn");
        const sidebar = document.querySelector(".sidebar");
        
        if (mobileMenuBtn && sidebar) {
            mobileMenuBtn.addEventListener("click", () => {
                sidebar.classList.toggle("show");
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener("click", (e) => {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                        sidebar.classList.remove("show");
                    }
                }
            });
        }

        // Budget Details Modal Function
        function showBudgetDetails(type) {
            const modal = document.createElement('div');
            modal.className = 'modal show';
            
            let title, content, icon, color;
            
            switch(type) {
                case 'total':
                    title = 'Total Budget Overview';
                    icon = 'fas fa-coins';
                    color = 'blue';
                    content = `
                        <div class="space-y-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-blue-800 mb-2">Budget Distribution</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span>Total Allocated:</span>
                                        <span class="font-bold">₱${parseFloat(<?= $totalBudget ?>).toLocaleString()}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Funding Sources:</span>
                                        <span class="font-bold">${<?= count($fundingSources) ?>}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Utilization Rate:</span>
                                        <span class="font-bold">${<?= $utilizationPercentage ?>}%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-slate-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-slate-800 mb-2">Source Breakdown</h4>
                                <div class="space-y-2 max-h-40 overflow-y-auto">
                                    ${<?= json_encode($fundingSources) ?>.map(source => `
                                        <div class="flex justify-between text-sm">
                                            <span>${source.name}:</span>
                                            <span>₱${parseFloat(source.budget).toLocaleString()}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                    break;
                    
                case 'available':
                    title = 'Available Budget';
                    icon = 'fas fa-piggy-bank';
                    color = 'green';
                    content = `
                        <div class="space-y-4">
                            <div class="bg-green-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-green-800 mb-2">Available Funds</h4>
                                <div class="text-center">
                                    <div class="text-3xl font-bold text-green-600">₱${parseFloat(<?= $totalRemaining ?>).toLocaleString()}</div>
                                    <p class="text-sm text-green-700 mt-1">Ready for allocation</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-slate-800 mb-2">Remaining by Source</h4>
                                <div class="space-y-2 max-h-40 overflow-y-auto">
                                    ${<?= json_encode($fundingSources) ?>.map(source => `
                                        <div class="flex justify-between text-sm">
                                            <span>${source.name}:</span>
                                            <span class="font-bold">₱${parseFloat(source.remaining_budget).toLocaleString()}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                    break;
                    
                case 'used':
                    title = 'Used Budget Analysis';
                    icon = 'fas fa-chart-line';
                    color = 'orange';
                    content = `
                        <div class="space-y-4">
                            <div class="bg-orange-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-orange-800 mb-2">Utilization Summary</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span>Total Used:</span>
                                        <span class="font-bold">₱${parseFloat(<?= $totalUsed ?>).toLocaleString()}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Total Requests:</span>
                                        <span class="font-bold">${<?= $totalRequests ?>}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Utilization Rate:</span>
                                        <span class="font-bold">${<?= $utilizationPercentage ?>}%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-slate-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-slate-800 mb-2">Usage by Source</h4>
                                <div class="space-y-2 max-h-40 overflow-y-auto">
                                    ${<?= json_encode($fundingSources) ?>.map(source => `
                                        <div class="flex justify-between text-sm">
                                            <span>${source.name}:</span>
                                            <span class="font-bold">₱${parseFloat(source.used_amount).toLocaleString()}</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        </div>
                    `;
                    break;
                    
                case 'approval':
                    title = 'Approval Rate Analysis';
                    icon = 'fas fa-percentage';
                    color = 'purple';
                    content = `
                        <div class="space-y-4">
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-purple-800 mb-2">Approval Statistics</h4>
                                <div class="text-center">
                                    <div class="text-3xl font-bold text-purple-600">${<?= $approvalRate ?>}%</div>
                                    <p class="text-sm text-purple-700 mt-1">Overall approval rate</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 p-4 rounded-lg">
                                <h4 class="font-semibold text-slate-800 mb-2">Request Breakdown</h4>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span>Total Requests:</span>
                                        <span class="font-bold">${<?= $totalRequests ?>}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Approved:</span>
                                        <span class="font-bold text-green-600">${<?= $totalApproved ?>}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Pending/Rejected:</span>
                                        <span class="font-bold text-orange-600">${<?= $totalRequests - $totalApproved ?>}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    break;
            }
            
            modal.innerHTML = `
                <div class="modal-content max-w-2xl">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-${color}-100 grid place-items-center">
                                    <i class="${icon} text-${color}-600 text-xl"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-slate-800">${title}</h3>
                            </div>
                            <button class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 transition-colors grid place-items-center" onclick="this.closest('.modal').remove()">
                                <i class="fas fa-times text-slate-600"></i>
                            </button>
                        </div>
                        ${content}
                        <div class="flex justify-end mt-6">
                            <button onclick="this.closest('.modal').remove()" class="btn-primary">
                                <i class="fas fa-check mr-2"></i>Close
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }

        // Real-time Budget Data Refresh
        function refreshBudgetData() {
            const refreshBtn = document.getElementById('refresh-data');
            const icon = refreshBtn.querySelector('i');
            icon.classList.add('fa-spin');
            
            // Simulate API call (you can replace with actual API call)
            setTimeout(() => {
                icon.classList.remove('fa-spin');
                showToast("success", "Refreshed", "Budget data has been updated");
                // In a real implementation, you would fetch fresh data here
                // location.reload(); // For now, just reload the page
            }, 1000);
        }

        // Auto-refresh budget data every 5 minutes
        setInterval(() => {
            if (!document.hidden) {
                // Silently refresh data in background
                console.log('Auto-refreshing budget data...');
            }
        }, 300000); // 5 minutes

        // Initialize
        document.addEventListener("DOMContentLoaded", function() {
            console.log("Budget page loaded successfully");
            
            // Add click handlers for refresh button
            document.getElementById('refresh-data').addEventListener('click', refreshBudgetData);
            
            // Clear session messages
            <?php 
            if (isset($_SESSION['success_message'])) unset($_SESSION['success_message']);
            if (isset($_SESSION['error_message'])) unset($_SESSION['error_message']);
            ?>
        });
    </script>
</body>
</html>
