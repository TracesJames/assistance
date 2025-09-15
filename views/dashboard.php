<!-- Top Metrics Header Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">

    <!-- Processed Today -->
    <div class="group bg-gradient-to-br from-white to-green-50 rounded-xl shadow-lg hover:shadow-xl border-l-4 border-green-500 p-5 h-36 flex items-center transition-all duration-300 hover:scale-105 hover:border-green-600">
        <!-- Green check icon on the left -->
        <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-green-200 rounded-xl flex items-center justify-center shadow-md group-hover:shadow-lg transition-shadow duration-300 mr-4">
            <i class="fas fa-check-circle text-green-600 text-lg"></i>
        </div>
        
        <div class="flex-1">
            <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">Processed Today</p>
            <p class="text-2xl font-bold text-gray-900 mb-1"><?php echo $dashboardData['stats']['approved_requests']; ?></p>
            <p class="text-xs text-gray-500">Requests completed</p>
        </div>
    </div>

    <!-- Today's Balance -->
    <div class="group bg-gradient-to-br from-white to-orange-50 rounded-xl shadow-lg hover:shadow-xl border-l-4 border-orange-500 p-5 h-36 flex items-center transition-all duration-300 hover:scale-105 hover:border-orange-600">
        <!-- Orange wallet icon on the left -->
        <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-orange-200 rounded-xl flex items-center justify-center shadow-md group-hover:shadow-lg transition-shadow duration-300 mr-4">
            <i class="fas fa-wallet text-orange-600 text-lg"></i>
        </div>
        
        <div class="flex-1">
            <!-- Today's Balance -->
            <div>
                <p class="text-sm font-semibold text-gray-800 mb-1">Today's Balance</p>
                <?php 
                    $currentCeiling = $dashboardData['daily_ceiling']['current_ceiling'] ?? 0;
                    $todaySpending = array_sum(array_column($dashboardData['assistance_categories'], 'amount'));
                    $remaining = $currentCeiling - $todaySpending;
                    
                    if ($currentCeiling > 0) {
                        // Show balance when ceiling is set
                        echo '<p id="daily-ceiling-remaining-value" class="text-2xl font-bold text-orange-600">₱' . number_format($remaining ?? 0, 2) . '</p>';
                    } else {
                        // Show "Not Set" when ceiling is not set
                        echo '<p class="text-2xl font-bold text-red-600 mb-2">Not Set</p>';
                        echo '<button id="set-daily-ceiling-btn" class="px-3 py-1 bg-orange-600 text-white text-xs rounded-lg hover:bg-orange-700 transition-colors">Set Daily Ceiling</button>';
                    }
                ?>
            </div>
        </div>
    </div>

    <!-- Available Funds -->
    <div class="group bg-gradient-to-br from-white to-purple-50 rounded-xl shadow-lg hover:shadow-xl border-l-4 border-purple-500 p-5 h-36 flex items-center transition-all duration-300 hover:scale-105 hover:border-purple-600">
        <!-- Purple wallet icon on the left -->
        <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-purple-200 rounded-xl flex items-center justify-center shadow-md group-hover:shadow-lg transition-shadow duration-300 mr-4">
            <i class="fas fa-wallet text-purple-600 text-lg"></i>
        </div>
        
        <div class="flex-1">
            <!-- Total Budget -->
            <div class="mb-3">
                <p class="text-sm font-semibold text-gray-800 mb-1">Total Budget:</p>
                <p class="text-2xl font-bold text-green-600">₱<?php 
                    $totalBudget = array_sum(array_column($dashboardData['funding_sources'], 'budget'));
                    echo number_format($totalBudget, 0);
                ?></p>
            </div>
            
            <!-- Available Funds -->
            <div>
                <p class="text-sm font-semibold text-gray-800 mb-1">Total Available Fund:</p>
                <p id="available-funds-main-value" class="text-2xl font-bold text-purple-600">₱<?php 
                    $grandTotal = array_sum(array_column($dashboardData['assistance_categories'], 'amount'));
                    $availableFunds = $totalBudget - $grandTotal;
                    echo number_format($availableFunds, 2);
                ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Main Dashboard Content - 3 Column Layout -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column - Total Approved Today -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center mb-6">
                    <div class="bg-purple-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Total Approved Today</h2>
                        <p class="text-gray-600">Breakdown by assistance category</p>
                    </div>
                </div>
                
                <div class="space-y-4">
                    <?php 
                    $categoryColors = [
                        'medicine' => 'bg-blue-100 text-blue-800',
                        'hospitalization' => 'bg-red-100 text-red-800', 
                        'educational' => 'bg-green-100 text-green-800',
                        'burial' => 'bg-purple-100 text-purple-800',
                        'subsistence' => 'bg-orange-100 text-orange-800'
                    ];
                    foreach ($dashboardData['assistance_categories'] as $key => $category): 
                    ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <div class="px-3 py-1 rounded-full text-sm font-medium mr-3 <?php echo $categoryColors[$key] ?? 'bg-gray-100 text-gray-800'; ?>">
                                <?php echo $category['name']; ?>
                            </div>
                        </div>
                        <span id="category-amount-<?php echo strtolower($category['name']); ?>" class="text-lg font-semibold text-gray-800">₱<?php echo number_format($category['amount'], 2); ?></span>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="border-t pt-4 mt-6">
                        <div class="flex items-center justify-between">
                            <span class="text-lg font-semibold text-gray-800">TOTAL</span>
                            <span id="grand-total" class="text-2xl font-bold text-purple-600">₱<?php echo number_format(array_sum(array_column($dashboardData['assistance_categories'], 'amount')), 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
    <!-- Middle Column - Select Assistance Type -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center mb-6">
                    <div class="bg-purple-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-bolt text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Select Assistance Type</h2>
                        <p class="text-gray-600">Choose category for new request</p>
                    </div>
                </div>
                
                <div class="space-y-3">
                    <!-- Medicine -->
                    <button class="w-full p-4 rounded-lg bg-blue-600 text-white hover:bg-blue-700 shadow flex items-center gap-3 transition-colors" 
                            data-category="Medicine" 
                            data-category-id="1"
                            onclick="selectCategory('Medicine', 1)">
                      <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center">
                        <i class="fas fa-pills text-white"></i>
                      </div>
                      <div class="text-left">
                        <div class="font-semibold">Medicine</div>
                        <div class="text-xs text-blue-100">Medical assistance</div>
                      </div>
                    </button>

                    <!-- Hospitalization -->
                    <button class="w-full p-4 rounded-lg bg-green-600 text-white hover:bg-green-700 shadow flex items-center gap-3 transition-colors" 
                            data-category="Hospitalization" 
                            data-category-id="2"
                            onclick="selectCategory('Hospitalization', 2)">
                      <div class="w-10 h-10 rounded-lg bg-green-500 flex items-center justify-center">
                        <i class="fas fa-hospital text-white"></i>
                      </div>
                      <div class="text-left">
                        <div class="font-semibold">Hospitalization</div>
                        <div class="text-xs text-green-100">Hospital bills</div>
                      </div>
                    </button>

                    <!-- Educational -->
                    <button class="w-full p-4 rounded-lg bg-yellow-500 text-gray-900 hover:bg-yellow-600 shadow flex items-center gap-3 transition-colors" 
                            data-category="Educational" 
                            data-category-id="3"
                            onclick="selectCategory('Educational', 3)">
                      <div class="w-10 h-10 rounded-lg bg-yellow-400 flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-gray-900"></i>
                      </div>
                      <div class="text-left">
                        <div class="font-semibold">Educational</div>
                        <div class="text-xs text-yellow-800">School expenses</div>
                      </div>
                    </button>

                    <!-- Burial -->
                    <button class="w-full p-4 rounded-lg bg-purple-600 text-white hover:bg-purple-700 shadow flex items-center gap-3 transition-colors" 
                            data-category="Burial" 
                            data-category-id="4"
                            onclick="selectCategory('Burial', 4)">
                      <div class="w-10 h-10 rounded-lg bg-purple-500 flex items-center justify-center">
                        <i class="fas fa-cross text-white"></i>
                      </div>
                      <div class="text-left">
                        <div class="font-semibold">Burial</div>
                        <div class="text-xs text-purple-100">Funeral expenses</div>
                      </div>
                    </button>

                    <!-- Subsistence -->
                    <button class="w-full p-4 rounded-lg bg-orange-600 text-white hover:bg-orange-700 shadow flex items-center gap-3 transition-colors" 
                            data-category="Subsistence" 
                            data-category-id="5"
                            onclick="selectCategory('Subsistence', 5)">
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
    
    <!-- Right Column - Daily Monitoring & Funding Sources -->
    <div class="space-y-6">
        <!-- Daily Monitoring -->
        <div class="bg-white rounded-lg shadow-md p-6 h-96">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="bg-blue-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-chart-pie text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Daily Monitoring</h2>
                        <p class="text-sm text-gray-500">Real-time spending tracking</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <button id="set-recommended-ceiling" class="px-3 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700 transition-colors" title="Set Recommended Ceiling">
                        <i class="fas fa-magic mr-1"></i>Auto Set
                    </button>
                    <button id="refresh-ceiling" class="p-2 text-gray-400 hover:text-blue-600 transition-colors" title="Refresh Data">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button id="toggle-auto-refresh" class="p-2 text-gray-400 hover:text-green-600 transition-colors" title="Toggle Auto-Refresh">
                        <i class="fas fa-play" id="auto-refresh-icon"></i>
                    </button>
                    <div id="ceiling-status" class="w-3 h-3 rounded-full bg-green-500" title="Live"></div>
        </div>
    </div>
    
            <div class="space-y-4">
                <!-- Current Ceiling -->
                <div class="flex items-center justify-between p-4 bg-blue-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-chart-pie text-blue-500 mr-3"></i>
                        <span class="text-gray-700">Current Ceiling:</span>
        </div>
                    <span id="current-ceiling" class="font-semibold text-blue-600">₱<?php echo number_format($dashboardData['daily_ceiling']['current_ceiling'] ?? 0, 2); ?></span>
    </div>
    
                
                <!-- Total Approved Amount -->
                <div class="flex items-center justify-between p-4 bg-orange-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-money-bill-wave text-orange-500 mr-3"></i>
                        <span class="text-gray-700">Total Approved Amount:</span>
                    </div>
                    <span id="today-spending" class="font-semibold text-orange-600">₱<?php echo number_format(array_sum(array_column($dashboardData['assistance_categories'], 'amount')), 2); ?></span>
                </div>
                
                <!-- Progress Bar -->
                <div class="mt-4">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-600">Daily Progress</span>
                        <span id="progress-percentage" class="font-medium"><?php echo number_format($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 1); ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-4 relative">
                        <div id="progress-bar" class="h-4 rounded-full transition-all duration-500" style="width: <?php echo min($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 100); ?>%; background: linear-gradient(90deg, <?php echo ($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0) > 80 ? '#ef4444' : (($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0) > 60 ? '#f59e0b' : '#3b82f6'); ?>, <?php echo ($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0) > 80 ? '#dc2626' : (($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0) > 60 ? '#d97706' : '#2563eb'); ?>)"></div>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span id="progress-text" class="text-xs font-medium text-white drop-shadow-sm">
                                <?php echo number_format($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 1); ?>%
                            </span>
                        </div>
                    </div>
                    
                    <!-- Status Message -->
                    <div id="ceiling-status-message" class="mt-2 text-xs text-center">
                        <?php 
                        $utilizationPercentage = $dashboardData['daily_ceiling']['utilization_percentage'] ?? 0;
                        if ($utilizationPercentage >= 100) {
                            echo '<span class="text-red-600 font-medium">⚠️ Daily ceiling exceeded!</span>';
                        } elseif ($utilizationPercentage >= 80) {
                            echo '<span class="text-orange-600 font-medium">⚠️ Approaching daily limit</span>';
                        } elseif ($utilizationPercentage >= 60) {
                            echo '<span class="text-yellow-600 font-medium">📊 Moderate usage</span>';
                        } else {
                            echo '<span class="text-green-600 font-medium">✅ Within safe limits</span>';
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="mt-4 pt-4 border-t border-gray-200">
                    <div class="flex space-x-2">
                        <button id="view-details" class="flex-1 px-3 py-2 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors text-sm">
                            <i class="fas fa-eye mr-1"></i>View Details
                        </button>
                        <button id="adjust-ceiling" class="flex-1 px-3 py-2 bg-green-50 text-green-600 rounded-lg hover:bg-green-100 transition-colors text-sm">
                            <i class="fas fa-cog mr-1"></i>Set Daily Ceiling
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- Assistance Request Modal -->
<div id="assistance-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div id="modal-category-icon" class="w-10 h-10 rounded-lg mr-3 flex items-center justify-center">
                        <i id="modal-category-icon-class" class="text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800">Create Assistance Request</h3>
                        <p id="modal-category-name" class="text-sm text-gray-600">Category</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <!-- Real-time indicator -->
                    <div id="realtime-indicator" class="flex items-center text-xs text-green-600 hidden">
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse mr-1"></div>
                        <span>Live Updates</span>
                    </div>
                    <button onclick="closeAssistanceModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <form id="assistance-form" class="space-y-4">
                <input type="hidden" id="category-id" name="assistance_type_id">
                <input type="hidden" id="category-name" name="category_name">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Requested Amount</label>
                    <input type="number" id="requested-amount" name="amount" required step="0.01" min="0"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           placeholder="0.00">
                    
                    <!-- Daily Ceiling Status -->
                    <div id="daily-ceiling-status" class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-blue-800">Daily Ceiling Status</span>
                            <span id="ceiling-utilization" class="text-sm font-bold text-blue-600">0%</span>
                        </div>
                        <div class="w-full bg-blue-200 rounded-full h-2 mb-2">
                            <div id="ceiling-progress-bar" class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-blue-700">
                            <span id="ceiling-spent">₱0.00 spent</span>
                            <span id="ceiling-remaining">₱0.00 remaining</span>
                        </div>
                        <div id="ceiling-warning" class="mt-2 text-xs text-red-600 hidden">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <span>This request may exceed daily ceiling limit</span>
                        </div>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                              placeholder="Brief description of the assistance needed"></textarea>
                </div>
                
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeAssistanceModal()" 
                            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </button>
                    <button type="submit" id="submit-request"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-paper-plane mr-2"></i>Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Global variables
let currentCategoryData = {};
let categoryTotals = {
    'medicine': <?php echo $dashboardData['assistance_categories']['medicine']['amount'] ?? 0; ?>,
    'hospitalization': <?php echo $dashboardData['assistance_categories']['hospitalization']['amount'] ?? 0; ?>,
    'educational': <?php echo $dashboardData['assistance_categories']['educational']['amount'] ?? 0; ?>,
    'burial': <?php echo $dashboardData['assistance_categories']['burial']['amount'] ?? 0; ?>,
    'subsistence': <?php echo $dashboardData['assistance_categories']['subsistence']['amount'] ?? 0; ?>
};

// Category selection function
window.selectCategory = function(categoryName, categoryId) {
    try {
        currentCategoryData = {
            name: categoryName,
            id: categoryId
        };
        
        // Set modal data
        const categoryIdElement = document.getElementById('category-id');
        const categoryNameElement = document.getElementById('category-name');
        const modalCategoryNameElement = document.getElementById('modal-category-name');
        
        if (categoryIdElement) categoryIdElement.value = categoryId;
        if (categoryNameElement) categoryNameElement.value = categoryName;
        if (modalCategoryNameElement) modalCategoryNameElement.textContent = categoryName;
        
        // Set modal icon and colors based on category
        const modalIcon = document.getElementById('modal-category-icon');
        const modalIconClass = document.getElementById('modal-category-icon-class');
        
        const categoryStyles = {
            'Medicine': { bg: 'bg-blue-500', icon: 'fas fa-pills' },
            'Hospitalization': { bg: 'bg-green-500', icon: 'fas fa-hospital' },
            'Educational': { bg: 'bg-yellow-500', icon: 'fas fa-graduation-cap' },
            'Burial': { bg: 'bg-purple-500', icon: 'fas fa-cross' },
            'Subsistence': { bg: 'bg-orange-500', icon: 'fas fa-home' }
        };
        
        const style = categoryStyles[categoryName];
        if (modalIcon && style) {
            modalIcon.className = `w-10 h-10 rounded-lg mr-3 flex items-center justify-center ${style.bg}`;
        }
        if (modalIconClass && style) {
            modalIconClass.className = `${style.icon} text-white`;
        }
        
        // Load daily ceiling data when modal opens
        loadDailyCeilingData();
        
        // Start real-time updates for Available Funds when modal opens
        startRealTimeUpdates();
        
        // Show modal
        const modal = document.getElementById('assistance-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        
        // Focus on first input
        setTimeout(() => {
            const amountInput = document.getElementById('requested-amount');
            if (amountInput) {
                amountInput.focus();
            }
        }, 100);
    } catch (error) {
        console.error('Error in selectCategory:', error);
        alert('Error opening assistance request form. Please try again.');
    }
}

// Close modal function
window.closeAssistanceModal = function() {
    document.getElementById('assistance-modal').classList.add('hidden');
    document.getElementById('assistance-modal').classList.remove('flex');
    document.getElementById('assistance-form').reset();
    
    // Stop real-time updates when modal is closed
    stopRealTimeUpdates();
}

// Real-time update system for Available Funds
let realTimeUpdateInterval = null;
let isModalOpen = false;

// Start real-time updates when assistance modal is open
function startRealTimeUpdates() {
    if (realTimeUpdateInterval) {
        clearInterval(realTimeUpdateInterval);
    }
    
    isModalOpen = true;
    console.log('Starting real-time updates for Available Funds');
    
    // Show real-time indicator
    const indicator = document.getElementById('realtime-indicator');
    if (indicator) {
        indicator.classList.remove('hidden');
    }
    
    // Update every 2 seconds when modal is open for real-time experience
    realTimeUpdateInterval = setInterval(async () => {
        if (isModalOpen) {
            await refreshAvailableFunds();
        }
    }, 2000);
}

// Stop real-time updates when modal is closed
function stopRealTimeUpdates() {
    if (realTimeUpdateInterval) {
        clearInterval(realTimeUpdateInterval);
        realTimeUpdateInterval = null;
    }
    isModalOpen = false;
    
    // Hide real-time indicator
    const indicator = document.getElementById('realtime-indicator');
    if (indicator) {
        indicator.classList.add('hidden');
    }
    
    console.log('Stopped real-time updates for Available Funds');
}

// Refresh Available Funds data
async function refreshAvailableFunds() {
    try {
        const response = await fetch('api/assistance_api.php?action=dashboard_data');
        if (response.ok) {
            const result = await response.json();
            if (result.success && result.data) {
                updateAvailableFundsDisplay(result.data);
                updateTotalBudgetDisplay(result.data);
                updateGrandTotalDisplay(result.data);
            }
        }
    } catch (error) {
        console.log('Real-time update failed:', error);
    }
}

// Update Available Funds display
function updateAvailableFundsDisplay(data) {
    try {
        // Ensure we have valid data structure
        const fundingSources = data.funding_sources || [];
        const assistanceCategories = data.assistance_categories || {};
        
        const totalBudget = fundingSources.reduce((sum, source) => {
            const budget = parseFloat(source.budget) || 0;
            return sum + budget;
        }, 0);
        
        const grandTotal = Object.values(assistanceCategories).reduce((sum, category) => {
            const amount = parseFloat(category.amount) || 0;
            return sum + amount;
        }, 0);
        
        const availableFunds = totalBudget - grandTotal;
        
        // Ensure we have valid numbers
        const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
        const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
        const validAvailableFunds = isNaN(availableFunds) ? 0 : availableFunds;
        
        const availableFundsElement = document.getElementById('available-funds-value');
        if (availableFundsElement) {
            availableFundsElement.textContent = `₱${validAvailableFunds.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
        }
    } catch (error) {
        console.error('Error updating Available Funds display:', error);
        const availableFundsElement = document.getElementById('available-funds-value');
        if (availableFundsElement) {
            availableFundsElement.textContent = '₱0';
        }
    }
}

// Update Total Budget display
function updateTotalBudgetDisplay(data) {
    try {
        // Ensure we have valid data structure
        const fundingSources = data.funding_sources || [];
        
        const totalBudget = fundingSources.reduce((sum, source) => {
            const budget = parseFloat(source.budget) || 0;
            return sum + budget;
        }, 0);
        
        // Ensure we have a valid number
        const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
        
        const totalBudgetElement = document.getElementById('total-budget-value');
        if (totalBudgetElement) {
            totalBudgetElement.textContent = `₱${validTotalBudget.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
        }
    } catch (error) {
        console.error('Error updating Total Budget display:', error);
        const totalBudgetElement = document.getElementById('total-budget-value');
        if (totalBudgetElement) {
            totalBudgetElement.textContent = '₱0';
        }
    }
}

// Update Grand Total display
function updateGrandTotalDisplay(data) {
    try {
        // Ensure we have valid data structure
        const assistanceCategories = data.assistance_categories || {};
        
        const grandTotal = Object.values(assistanceCategories).reduce((sum, category) => {
            const amount = parseFloat(category.amount) || 0;
            return sum + amount;
        }, 0);
        
        // Ensure we have a valid number
        const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
        
        const grandTotalElement = document.getElementById('grand-total');
        if (grandTotalElement) {
            grandTotalElement.textContent = `₱${validGrandTotal.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
        }
    } catch (error) {
        console.error('Error updating Grand Total display:', error);
        const grandTotalElement = document.getElementById('grand-total');
        if (grandTotalElement) {
            grandTotalElement.textContent = '₱0';
        }
    }
}

// Daily ceiling validation for request form
let dailyCeilingData = {
    current_ceiling: 0,
    current_spent: 0,
    remaining_ceiling: 0
};

// Load daily ceiling data when modal opens
async function loadDailyCeilingData() {
    try {
        const response = await fetch('api/assistance_api.php?action=daily_ceiling');
        if (response.ok) {
            const result = await response.json();
            if (result.success) {
                dailyCeilingData = {
                    current_ceiling: result.data.current_ceiling || 0,
                    current_spent: result.data.current_spent || 0,
                    remaining_ceiling: result.data.remaining_ceiling || 0
                };
                updateDailyCeilingDisplay();
            } else {
                console.warn('API returned error:', result.message);
            }
        } else {
            console.warn('Failed to fetch daily ceiling data:', response.status);
        }
    } catch (error) {
        console.error('Failed to load daily ceiling data:', error);
    }
}

// Update daily ceiling display in request form
function updateDailyCeilingDisplay() {
    const utilizationPercent = dailyCeilingData.current_ceiling > 0 ? 
        (dailyCeilingData.current_spent / dailyCeilingData.current_ceiling) * 100 : 0;
    
    // Update utilization percentage
    const utilizationElement = document.getElementById('ceiling-utilization');
    if (utilizationElement) {
        utilizationElement.textContent = `${utilizationPercent.toFixed(1)}%`;
    }
    
    // Update progress bar
    const progressBar = document.getElementById('ceiling-progress-bar');
    if (progressBar) {
        progressBar.style.width = `${Math.min(utilizationPercent, 100)}%`;
        
        // Change color based on utilization
        if (utilizationPercent > 80) {
            progressBar.className = 'bg-red-600 h-2 rounded-full transition-all duration-300';
        } else if (utilizationPercent > 60) {
            progressBar.className = 'bg-orange-600 h-2 rounded-full transition-all duration-300';
        } else {
            progressBar.className = 'bg-blue-600 h-2 rounded-full transition-all duration-300';
        }
    }
    
    // Update spent and remaining amounts
    const spentElement = document.getElementById('ceiling-spent');
    if (spentElement) {
        spentElement.textContent = `₱${dailyCeilingData.current_spent.toLocaleString('en-PH', {minimumFractionDigits: 2})} spent`;
    }
    
    const remainingElement = document.getElementById('ceiling-remaining');
    if (remainingElement) {
        remainingElement.textContent = `₱${dailyCeilingData.remaining_ceiling.toLocaleString('en-PH', {minimumFractionDigits: 2})} remaining`;
    }
}

// Check if requested amount exceeds ceiling
function checkRequestAmount() {
    const requestedAmount = parseFloat(document.getElementById('requested-amount').value) || 0;
    const totalAfterRequest = dailyCeilingData.current_spent + requestedAmount;
    const warningElement = document.getElementById('ceiling-warning');
    
    if (warningElement) {
        if (totalAfterRequest > dailyCeilingData.current_ceiling) {
            warningElement.classList.remove('hidden');
            warningElement.innerHTML = `
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>This request will exceed daily ceiling by ₱${(totalAfterRequest - dailyCeilingData.current_ceiling).toLocaleString('en-PH', {minimumFractionDigits: 2})}</span>
            `;
        } else if (totalAfterRequest > dailyCeilingData.current_ceiling * 0.8) {
            warningElement.classList.remove('hidden');
            warningElement.innerHTML = `
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <span>This request will use ${((totalAfterRequest / dailyCeilingData.current_ceiling) * 100).toFixed(1)}% of daily ceiling</span>
            `;
        } else {
            warningElement.classList.add('hidden');
        }
    }
}


// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard loaded with assistance request functionality');
    updateCategoryTotals();
    
    // Initialize daily ceiling monitoring
    initializeDailyCeilingMonitoring();
    
    // Initial sync of Daily Ceiling Monitoring with Grand Total
    syncDailyCeilingWithGrandTotal();
    
    // Add event listener for amount input
    const amountInput = document.getElementById('requested-amount');
    if (amountInput) {
        amountInput.addEventListener('input', checkRequestAmount);
    }
    
    // Initialize auto-refresh system
    autoRefreshSystem = new AutoRefreshSystem();
    
    // Set initial transaction counts
    setTimeout(() => {
        if (autoRefreshSystem) {
            const grandTotal = parseFloat(document.getElementById('grand-total').textContent.replace('₱', '').replace(/,/g, '')) || 0;
            const processedCount = parseInt(document.querySelector('.text-2xl.font-bold.text-gray-900.mt-1').textContent) || 0;
            
            autoRefreshSystem.lastTransactionAmount = grandTotal;
            autoRefreshSystem.lastTransactionCount = processedCount;
            
            // Update sidebar status
            autoRefreshSystem.updateSidebarStatus();
            
            console.log('Auto-refresh system initialized with baseline:', {
                amount: grandTotal,
                count: processedCount
            });
        }
    }, 1000);
});

// Form submission
document.getElementById('assistance-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submit-request');
    const originalText = submitBtn.innerHTML;
    
    try {
        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
        
        // Get form data
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        
        // Add auto-approve flag for dashboard requests
        data.auto_approve = true;
        
        // Submit request
        const response = await fetch('api/assistance_api.php?action=create_request', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.status === 201) {
            // Success - update the category total in real-time
            const categoryKey = currentCategoryData.name.toLowerCase();
            const amount = parseFloat(data.amount);
            
            // Update the specific category amount
            const categoryElement = document.getElementById(`category-amount-${categoryKey}`);
            if (categoryElement) {
                const currentAmount = parseFloat(categoryElement.textContent.replace('₱', '').replace(/,/g, '')) || 0;
                const newAmount = currentAmount + amount;
                categoryElement.textContent = `₱${newAmount.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
                
                // Add highlight effect
                categoryElement.style.backgroundColor = '#fef3c7';
                categoryElement.style.transition = 'background-color 0.5s ease';
                setTimeout(() => {
                    categoryElement.style.backgroundColor = '';
                }, 1000);
            }
            
            // Update grand total
            updateGrandTotal();
            
            // Update daily ceiling display
            updateDailyCeilingDisplayWithAmount(amount);
            
            // Show success message
            showToast('success', 'Request Approved', `Assistance request has been approved for ₱${amount.toLocaleString('en-PH', {minimumFractionDigits: 2})}.`);
            
            // Close modal
            closeAssistanceModal();
            
        } else {
            throw new Error(result.message || 'Failed to submit request');
        }
        
    } catch (error) {
        console.error('Error submitting request:', error);
        showToast('error', 'Submission Failed', error.message || 'Failed to submit assistance request. Please try again.');
    } finally {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});

// Initialize daily ceiling monitoring functionality
function initializeDailyCeilingMonitoring() {
    // Start real-time monitoring
    startDailyCeilingMonitoring();
    
    // Add event listeners for daily ceiling card buttons
    const refreshButton = document.getElementById('refresh-ceiling');
    const viewDetailsButton = document.getElementById('view-details');
    const adjustCeilingButton = document.getElementById('adjust-ceiling');
    
    // Refresh button functionality
    if (refreshButton) {
        refreshButton.addEventListener('click', async () => {
            const icon = refreshButton.querySelector('i');
            icon.classList.add('fa-spin');
            
            try {
                const response = await fetch('api/assistance_api.php?action=daily_ceiling_data');
                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        updateDailyCeilingFromAPI(result.data);
                        showToast('success', 'Data Refreshed', 'Daily ceiling data has been updated');
                    }
                }
            } catch (error) {
                showToast('error', 'Refresh Failed', 'Failed to refresh daily ceiling data');
            } finally {
                setTimeout(() => {
                    icon.classList.remove('fa-spin');
                }, 1000);
            }
        });
    }
    
    // View details button functionality
    if (viewDetailsButton) {
        viewDetailsButton.addEventListener('click', () => {
            // Open daily ceiling details modal or navigate to detailed view
            showDailyCeilingDetails();
        });
    }
    
    // Adjust ceiling button functionality
    if (adjustCeilingButton) {
        adjustCeilingButton.addEventListener('click', () => {
            // Open ceiling adjustment modal
            showCeilingAdjustmentModal();
        });
    }
    
    // Auto-refresh toggle button functionality
    const toggleAutoRefreshButton = document.getElementById('toggle-auto-refresh');
    if (toggleAutoRefreshButton) {
        toggleAutoRefreshButton.addEventListener('click', () => {
            if (autoRefreshSystem) {
                const isActive = autoRefreshSystem.toggleAutoRefresh();
                const icon = document.getElementById('auto-refresh-icon');
                
                if (isActive) {
                    icon.className = 'fas fa-pause';
                    toggleAutoRefreshButton.title = 'Pause Auto-Refresh';
                    toggleAutoRefreshButton.classList.remove('text-gray-400');
                    toggleAutoRefreshButton.classList.add('text-green-600');
                    showToast('success', 'Auto-Refresh', 'Auto-refresh enabled');
                } else {
                    icon.className = 'fas fa-play';
                    toggleAutoRefreshButton.title = 'Start Auto-Refresh';
                    toggleAutoRefreshButton.classList.remove('text-green-600');
                    toggleAutoRefreshButton.classList.add('text-gray-400');
                    showToast('info', 'Auto-Refresh', 'Auto-refresh paused');
                }
            }
        });
    }
}

// Show daily ceiling details
function showDailyCeilingDetails() {
    // Create a detailed view modal
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-3 rounded-lg mr-4">
                            <i class="fas fa-chart-pie text-blue-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Daily Ceiling Details</h3>
                            <p class="text-sm text-gray-600">Comprehensive spending analysis</p>
                        </div>
                    </div>
                    <button onclick="this.closest('.fixed').remove()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <div class="text-sm text-blue-600 font-medium">Current Ceiling</div>
                            <div id="modal-current-ceiling" class="text-2xl font-bold text-blue-800">₱0.00</div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <div class="text-sm text-green-600 font-medium">Recommended</div>
                            <div id="modal-recommended-ceiling" class="text-2xl font-bold text-green-800">₱0.00</div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-orange-50 p-4 rounded-lg">
                            <div class="text-sm text-orange-600 font-medium">Total Approved Amount</div>
                            <div id="modal-today-spending" class="text-2xl font-bold text-orange-800">₱0.00</div>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <div class="text-sm text-purple-600 font-medium">Remaining</div>
                            <div id="modal-remaining-budget" class="text-2xl font-bold text-purple-800">₱0.00</div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="text-sm text-gray-600 font-medium mb-2">Usage Progress</div>
                        <div class="w-full bg-gray-200 rounded-full h-6 relative">
                            <div id="modal-progress-bar" class="h-6 rounded-full transition-all duration-500" style="width: 0%"></div>
                            <div class="absolute inset-0 flex items-center justify-center">
                                <span id="modal-progress-text" class="text-sm font-medium text-white drop-shadow-sm">0%</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button onclick="this.closest('.fixed').remove()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Populate modal with current data
    setTimeout(() => {
        const currentCeiling = document.getElementById('current-ceiling').textContent;
        const recommendedCeiling = document.getElementById('recommended-ceiling').textContent;
        const todaySpending = document.getElementById('today-spending').textContent;
        const remainingBudget = document.getElementById('remaining-budget').textContent;
        const usagePercentage = document.getElementById('usage-percentage').textContent;
        
        document.getElementById('modal-current-ceiling').textContent = currentCeiling;
        document.getElementById('modal-recommended-ceiling').textContent = recommendedCeiling;
        document.getElementById('modal-today-spending').textContent = todaySpending;
        document.getElementById('modal-remaining-budget').textContent = remainingBudget;
        document.getElementById('modal-progress-text').textContent = usagePercentage;
        
        const percentage = parseFloat(usagePercentage);
        const progressBar = document.getElementById('modal-progress-bar');
        progressBar.style.width = `${Math.min(percentage, 100)}%`;
        
        // Set color based on usage
        if (percentage >= 100) {
            progressBar.style.background = 'linear-gradient(90deg, #ef4444, #dc2626)';
        } else if (percentage >= 80) {
            progressBar.style.background = 'linear-gradient(90deg, #f59e0b, #d97706)';
        } else if (percentage >= 60) {
            progressBar.style.background = 'linear-gradient(90deg, #eab308, #ca8a04)';
        } else {
            progressBar.style.background = 'linear-gradient(90deg, #3b82f6, #2563eb)';
        }
    }, 100);
}

// Show ceiling adjustment modal
function showCeilingAdjustmentModal() {
    const currentCeiling = parseFloat(document.getElementById('current-ceiling').textContent.replace('₱', '').replace(/,/g, '')) || 0;
    
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <div class="bg-green-100 p-3 rounded-lg mr-4">
                            <i class="fas fa-cog text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Adjust Daily Ceiling</h3>
                            <p class="text-sm text-gray-600">Update daily spending limit</p>
                        </div>
                    </div>
                    <button onclick="this.closest('.fixed').remove()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="ceiling-adjustment-form" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">New Daily Ceiling Amount</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">₱</span>
                            <input type="number" id="new-ceiling-amount" value="${currentCeiling}" min="0" step="100" required
                                   class="pl-8 w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                    </div>
                    
                    <div class="flex gap-3 pt-4">
                        <button type="button" onclick="this.closest('.fixed').remove()" 
                                class="flex-1 px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button type="submit" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            <i class="fas fa-save mr-2"></i>Update Ceiling
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Add form submission handler
    document.getElementById('ceiling-adjustment-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const newAmount = parseFloat(document.getElementById('new-ceiling-amount').value);
        
        try {
            const response = await fetch('api/assistance_api.php?action=update_ceiling', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ceiling_amount: newAmount
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('success', 'Ceiling Updated', 'Daily ceiling has been updated successfully');
                modal.remove();
                
                // Refresh the daily ceiling data
                setTimeout(async () => {
                    try {
                        const refreshResponse = await fetch('api/assistance_api.php?action=daily_ceiling_data');
                        if (refreshResponse.ok) {
                            const refreshResult = await refreshResponse.json();
                            if (refreshResult.success) {
                                updateDailyCeilingFromAPI(refreshResult.data);
                            }
                        }
                    } catch (error) {
                        console.log('Failed to refresh data after ceiling update:', error);
                    }
                }, 500);
            } else {
                throw new Error(result.message || 'Failed to update ceiling');
            }
        } catch (error) {
            showToast('error', 'Update Failed', 'Failed to update daily ceiling. Please try again.');
        }
    });
}


// Update category totals display
function updateCategoryTotals() {
    let grandTotal = 0;
    
    Object.keys(categoryTotals).forEach(category => {
        const element = document.getElementById(`category-amount-${category}`);
        if (element) {
            element.textContent = `₱${categoryTotals[category].toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
            grandTotal += categoryTotals[category];
        }
    });
    
    // Update grand total
    updateGrandTotal();
}

// Update grand total
function updateGrandTotal() {
    const grandTotalElement = document.getElementById('grand-total');
    if (grandTotalElement) {
        let total = 0;
        
        // Sum all category amounts
        const categoryElements = document.querySelectorAll('[id^="category-amount-"]');
        categoryElements.forEach(element => {
            const amount = parseFloat(element.textContent.replace('₱', '').replace(/,/g, '')) || 0;
            total += amount;
        });
        
        grandTotalElement.textContent = `₱${total.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        
        // Update Available Funds (Total Budget - Grand Total)
        updateAvailableFundsFromGrandTotal(total);
        
        // Sync the Daily Ceiling Monitoring card with the new Grand Total
        syncDailyCeilingWithGrandTotal();
    }
}

// Update Available Funds based on Grand Total (Total Budget - Grand Total)
function updateAvailableFundsFromGrandTotal(grandTotal) {
    // Get total budget from funding sources
    const availableFundsElement = document.querySelector('#available-funds-value');
    if (!availableFundsElement) {
        console.warn('Available funds element not found');
        return;
    }
    
    const totalBudgetElement = availableFundsElement.nextElementSibling;
    let totalBudget = 0;
    
    if (totalBudgetElement) {
        // Extract total budget from the text "Total Budget - Grand Total = ₱X,XXX - ₱X,XXX"
        const budgetText = totalBudgetElement.textContent;
        const budgetMatch = budgetText.match(/Total Budget - Grand Total = ₱([0-9,]+)/);
        if (budgetMatch) {
            totalBudget = parseFloat(budgetMatch[1].replace(/,/g, '')) || 0;
        }
    }
    
    // Ensure we have valid numbers
    const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
    const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
    
    // Calculate available funds
    const availableFunds = validTotalBudget - validGrandTotal;
    
    // Update available funds display - only update if element exists
    if (availableFundsElement) {
        availableFundsElement.textContent = `₱${availableFunds.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
    }
    
    // Update the main available funds card
    const mainAvailableFundsElement = document.getElementById('available-funds-main-value');
    if (mainAvailableFundsElement) {
        mainAvailableFundsElement.textContent = `₱${availableFunds.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
    }
    
    // Update the calculation text
    if (totalBudgetElement) {
        totalBudgetElement.textContent = `Total Budget - Grand Total = ₱${validTotalBudget.toLocaleString('en-PH', {minimumFractionDigits: 0})} - ₱${validGrandTotal.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
    }
    
    // Also update the Total Budget card
    const budgetElement = document.getElementById('total-budget-value');
    if (budgetElement) {
        budgetElement.textContent = `₱${validTotalBudget.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
    }
}

// Sync Daily Ceiling Monitoring card with Grand Total
function syncDailyCeilingWithGrandTotal() {
    const grandTotalElement = document.getElementById('grand-total');
    const currentSpendingElement = document.getElementById('today-spending');
    const remainingBudgetElement = document.getElementById('remaining-budget');
    const usagePercentageElement = document.getElementById('usage-percentage');
    const progressPercentageElement = document.getElementById('progress-percentage');
    const progressBarElement = document.getElementById('progress-bar');
    const progressTextElement = document.getElementById('progress-text');
    const statusMessageElement = document.getElementById('ceiling-status-message');
    
    if (grandTotalElement && currentSpendingElement) {
        // Get the current Grand Total value
        const grandTotal = parseFloat(grandTotalElement.textContent.replace('₱', '').replace(/,/g, '')) || 0;
        
        // Update Today's Spending to match the Grand Total
        currentSpendingElement.textContent = `₱${grandTotal.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        
        // Update remaining budget
        if (remainingBudgetElement) {
            const currentCeiling = parseFloat(document.getElementById('current-ceiling').textContent.replace('₱', '').replace(/,/g, '')) || 0;
            const newRemaining = Math.max(0, currentCeiling - grandTotal);
            remainingBudgetElement.textContent = `₱${newRemaining.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        }
        
        // Update usage percentage
        const currentCeiling = parseFloat(document.getElementById('current-ceiling').textContent.replace('₱', '').replace(/,/g, '')) || 0;
        const newUsagePercentage = currentCeiling > 0 ? (grandTotal / currentCeiling) * 100 : 0;
        
        if (usagePercentageElement) {
            usagePercentageElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        if (progressPercentageElement) {
            progressPercentageElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        if (progressTextElement) {
            progressTextElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        // Update progress bar
        if (progressBarElement) {
            const percentage = Math.min(newUsagePercentage, 100);
            progressBarElement.style.width = `${percentage}%`;
            
            // Update color based on usage
            let color1, color2;
            if (percentage >= 100) {
                color1 = '#ef4444'; color2 = '#dc2626'; // Red
            } else if (percentage >= 80) {
                color1 = '#f59e0b'; color2 = '#d97706'; // Orange
            } else if (percentage >= 60) {
                color1 = '#eab308'; color2 = '#ca8a04'; // Yellow
            } else {
                color1 = '#3b82f6'; color2 = '#2563eb'; // Blue
            }
            
            progressBarElement.style.background = `linear-gradient(90deg, ${color1}, ${color2})`;
        }
        
        // Update status message
        if (statusMessageElement) {
            let statusMessage, statusClass;
            if (newUsagePercentage >= 100) {
                statusMessage = '⚠️ Daily ceiling exceeded!';
                statusClass = 'text-red-600 font-medium';
            } else if (newUsagePercentage >= 80) {
                statusMessage = '⚠️ Approaching daily limit';
                statusClass = 'text-orange-600 font-medium';
            } else if (newUsagePercentage >= 60) {
                statusMessage = '📊 Moderate usage';
                statusClass = 'text-yellow-600 font-medium';
            } else {
                statusMessage = '✅ Within safe limits';
                statusClass = 'text-green-600 font-medium';
            }
            
            statusMessageElement.innerHTML = `<span class="${statusClass}">${statusMessage}</span>`;
        }
    }
}

// Update daily ceiling display with amount
function updateDailyCeilingDisplayWithAmount(amount) {
    // Update total approved in daily summary
    const totalApprovedElement = document.querySelector('.bg-white.rounded-lg.shadow-md.p-6 .space-y-4 .flex.items-center.justify-between.p-3.bg-gray-50.rounded-lg .font-semibold.text-gray-800');
    if (totalApprovedElement) {
        const currentTotal = parseFloat(totalApprovedElement.textContent.replace('₱', '').replace(/,/g, '')) || 0;
        const newTotal = currentTotal + amount;
        totalApprovedElement.textContent = `₱${newTotal.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
    }
    
    // Update utilization rate
    const utilizationElement = document.querySelector('.bg-white.rounded-lg.shadow-md.p-6 .space-y-4 .flex.items-center.justify-between.p-3.bg-gray-50.rounded-lg .font-semibold.text-purple-600');
    if (utilizationElement) {
        const currentTotal = parseFloat(totalApprovedElement.textContent.replace('₱', '').replace(/,/g, '')) || 0;
        const availableFunds = 1000000; // This should be dynamic
        const utilization = (currentTotal / availableFunds) * 100;
        utilizationElement.textContent = `${utilization.toFixed(1)}%`;
    }
    
    // Update daily ceiling monitoring card
    updateDailyCeilingCard(amount);
}

// Update daily ceiling monitoring card
function updateDailyCeilingCard(amount) {
    // Get the Grand Total from the Total Approved Today section
    const grandTotalElement = document.getElementById('grand-total');
    const currentSpendingElement = document.getElementById('today-spending');
    const remainingBudgetElement = document.getElementById('remaining-budget');
    const usagePercentageElement = document.getElementById('usage-percentage');
    const progressPercentageElement = document.getElementById('progress-percentage');
    const progressBarElement = document.getElementById('progress-bar');
    const progressTextElement = document.getElementById('progress-text');
    const statusMessageElement = document.getElementById('ceiling-status-message');
    
    if (grandTotalElement && currentSpendingElement) {
        // Get the current Grand Total value
        const grandTotal = parseFloat(grandTotalElement.textContent.replace('₱', '').replace(/,/g, '')) || 0;
        
        // Update Today's Spending to match the Grand Total
        currentSpendingElement.textContent = `₱${grandTotal.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        
        // Update remaining budget
        if (remainingBudgetElement) {
            const currentCeiling = parseFloat(document.getElementById('current-ceiling').textContent.replace('₱', '').replace(/,/g, '')) || 0;
            const newRemaining = Math.max(0, currentCeiling - grandTotal);
            remainingBudgetElement.textContent = `₱${newRemaining.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        }
        
        // Update usage percentage
        const currentCeiling = parseFloat(document.getElementById('current-ceiling').textContent.replace('₱', '').replace(/,/g, '')) || 0;
        const newUsagePercentage = currentCeiling > 0 ? (grandTotal / currentCeiling) * 100 : 0;
        
        if (usagePercentageElement) {
            usagePercentageElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        if (progressPercentageElement) {
            progressPercentageElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        if (progressTextElement) {
            progressTextElement.textContent = `${newUsagePercentage.toFixed(1)}%`;
        }
        
        // Update progress bar
        if (progressBarElement) {
            const percentage = Math.min(newUsagePercentage, 100);
            progressBarElement.style.width = `${percentage}%`;
            
            // Update color based on usage
            let color1, color2;
            if (percentage >= 100) {
                color1 = '#ef4444'; color2 = '#dc2626'; // Red
            } else if (percentage >= 80) {
                color1 = '#f59e0b'; color2 = '#d97706'; // Orange
            } else if (percentage >= 60) {
                color1 = '#eab308'; color2 = '#ca8a04'; // Yellow
            } else {
                color1 = '#3b82f6'; color2 = '#2563eb'; // Blue
            }
            
            progressBarElement.style.background = `linear-gradient(90deg, ${color1}, ${color2})`;
        }
        
        // Update status message
        if (statusMessageElement) {
            let statusMessage, statusClass;
            if (newUsagePercentage >= 100) {
                statusMessage = '⚠️ Daily ceiling exceeded!';
                statusClass = 'text-red-600 font-medium';
            } else if (newUsagePercentage >= 80) {
                statusMessage = '⚠️ Approaching daily limit';
                statusClass = 'text-orange-600 font-medium';
            } else if (newUsagePercentage >= 60) {
                statusMessage = '📊 Moderate usage';
                statusClass = 'text-yellow-600 font-medium';
            } else {
                statusMessage = '✅ Within safe limits';
                statusClass = 'text-green-600 font-medium';
            }
            
            statusMessageElement.innerHTML = `<span class="${statusClass}">${statusMessage}</span>`;
        }
    }
}

// Real-time daily ceiling monitoring
function startDailyCeilingMonitoring() {
    // Refresh data every 30 seconds
    setInterval(async () => {
        try {
            const response = await fetch('api/assistance_api.php?action=daily_ceiling_data');
            if (response.ok) {
                const result = await response.json();
                if (result.success) {
                    updateDailyCeilingFromAPI(result.data);
                }
            }
        } catch (error) {
            console.log('Failed to update daily ceiling data:', error);
        }
    }, 30000);
}

// Auto-refresh system for new transactions
class AutoRefreshSystem {
    constructor() {
        this.refreshInterval = 3000; // 3 seconds for aggressive refresh
        this.lastTransactionCount = 0;
        this.lastTransactionAmount = 0;
        this.lastCheckTime = null;
        this.isActive = true;
        this.refreshTimer = null;
        this.notificationQueue = [];
        this.lastDataHash = null; // Track data changes
        this.init();
    }

    init() {
        console.log('Auto-refresh system initialized');
        this.startAutoRefresh();
        this.setupVisibilityHandling();
        this.setupNotificationSystem();
    }

    startAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
        }

        this.refreshTimer = setInterval(async () => {
            if (this.isActive && !document.hidden) {
                await this.checkForNewTransactions();
            }
        }, this.refreshInterval);

        console.log(`Auto-refresh started with ${this.refreshInterval/1000}s interval`);
    }

    stopAutoRefresh() {
        if (this.refreshTimer) {
            clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
        console.log('Auto-refresh stopped');
    }

    async checkForNewTransactions() {
        try {
            // First, check for dashboard data changes (more comprehensive)
            const dashboardResponse = await fetch('api/assistance_api.php?action=dashboard_data');
            if (dashboardResponse.ok) {
                const dashboardResult = await dashboardResponse.json();
                if (dashboardResult.success && dashboardResult.data) {
                    const currentDataHash = this.generateDataHash(dashboardResult.data);
                    
                    // If data has changed, update the dashboard
                    if (this.lastDataHash !== null && this.lastDataHash !== currentDataHash) {
                        console.log('Dashboard data changed - refreshing all elements');
                        this.updateAllDashboardElements(dashboardResult.data);
                        this.showTransactionNotification();
                    }
                    
                    this.lastDataHash = currentDataHash;
                }
            }

            // Also check for new transactions specifically
            const params = new URLSearchParams({
                action: 'check_new_transactions',
                last_amount: this.lastTransactionAmount,
                last_count: this.lastTransactionCount,
                last_check: this.lastCheckTime || ''
            });

            const response = await fetch(`api/assistance_api.php?${params}`);
            if (!response.ok) return;

            const result = await response.json();
            if (!result.success) return;

            const data = result.data;
            
            // Update last known values
            this.lastTransactionAmount = data.current_total_amount || 0;
            this.lastTransactionCount = data.current_total_count || 0;
            this.lastCheckTime = data.timestamp;

            // Check for new transactions
            if (data.has_new_transactions) {
                this.handleNewTransactions(data.new_amount, data.new_count, data);
            }

            // Update dashboard display with current data
            this.updateDashboardDisplayFromTransactionData(data);

        } catch (error) {
            console.error('Error checking for new transactions:', error);
        }
    }

    handleNewTransactions(newAmount, newCount, data) {
        console.log(`New transactions detected: ${newCount} requests, ₱${newAmount.toLocaleString()}`);

        // Show notification
        this.showNewTransactionNotification(newAmount, newCount);

        // Update dashboard with animation
        this.animateDashboardUpdate(data);

        // Add to notification queue for persistent display
        this.addToNotificationQueue({
            type: 'new_transaction',
            amount: newAmount,
            count: newCount,
            timestamp: new Date(),
            data: data
        });
    }

    showNewTransactionNotification(amount, count) {
        const message = count === 1 
            ? `New transaction: ₱${amount.toLocaleString('en-PH', {minimumFractionDigits: 2})}`
            : `${count} new transactions: ₱${amount.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;

        // Show enhanced toast notification
        this.showEnhancedToast('success', 'New Transaction', message, {
            icon: 'fas fa-plus-circle',
            duration: 5000,
            sound: true
        });

        // Show browser notification if permission granted
        this.showBrowserNotification('New Transaction', message);
    }

    showEnhancedToast(type, title, message, options = {}) {
        const toast = document.createElement('div');
        toast.className = `fixed top-6 right-6 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-500 translate-x-full`;
        
        const colors = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            warning: 'bg-yellow-500 text-white',
            info: 'bg-blue-500 text-white'
        };
        
        toast.className += ' ' + colors[type];
        
        const icon = options.icon || (type === 'success' ? 'fas fa-check-circle' : 
                     type === 'error' ? 'fas fa-exclamation-circle' : 
                     type === 'warning' ? 'fas fa-exclamation-triangle' : 'fas fa-info-circle');
        
        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <i class="${icon} text-lg animate-bounce"></i>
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
        setTimeout(() => toast.classList.remove('translate-x-full'), 100);
        
        // Auto remove after duration
        const duration = options.duration || 5000;
        setTimeout(() => {
            if (toast.parentElement) {
                toast.classList.add('translate-x-full');
                setTimeout(() => toast.remove(), 500);
            }
        }, duration);
    }

    showBrowserNotification(title, message) {
        if ('Notification' in window && Notification.permission === 'granted') {
            const notification = new Notification(title, {
                body: message,
                icon: '/favicon.ico',
                badge: '/favicon.ico',
                tag: 'new-transaction',
                requireInteraction: false,
                silent: false
            });
            
            // Auto close after 5 seconds
            setTimeout(() => {
                notification.close();
            }, 5000);
        }
    }

    animateDashboardUpdate(data) {
        // Animate the grand total update
        const grandTotalElement = document.getElementById('grand-total');
        if (grandTotalElement) {
            grandTotalElement.style.transform = 'scale(1.1)';
            grandTotalElement.style.transition = 'transform 0.3s ease';
            grandTotalElement.style.boxShadow = '0 0 20px rgba(16, 185, 129, 0.5)';
            setTimeout(() => {
                grandTotalElement.style.transform = 'scale(1)';
                grandTotalElement.style.boxShadow = '';
            }, 300);
        }

        // Animate total budget update
        const budgetElement = document.getElementById('total-budget-value');
        if (budgetElement) {
            budgetElement.style.color = '#10b981';
            budgetElement.style.transition = 'color 0.5s ease';
            budgetElement.style.textShadow = '0 0 10px rgba(16, 185, 129, 0.5)';
            setTimeout(() => {
                budgetElement.style.color = '';
                budgetElement.style.textShadow = '';
            }, 1000);
        }

        // Add pulsing effect to processed today card
        const processedCard = document.querySelector('.group.bg-gradient-to-br.from-white.to-green-50');
        if (processedCard) {
            processedCard.style.animation = 'pulse 1s ease-in-out';
            setTimeout(() => {
                processedCard.style.animation = '';
            }, 1000);
        }

        // Add flash effect to daily ceiling status
        const ceilingStatus = document.getElementById('ceiling-status');
        if (ceilingStatus) {
            ceilingStatus.style.animation = 'flash 0.5s ease-in-out 3';
            setTimeout(() => {
                ceilingStatus.style.animation = '';
            }, 1500);
        }

        // Update daily ceiling monitoring
        this.updateDailyCeilingMonitoring(data);
    }

    updateDashboardDisplay(data) {
        // Update category totals
        if (data.assistance_categories) {
            Object.keys(data.assistance_categories).forEach(category => {
                const categoryData = data.assistance_categories[category];
                const element = document.getElementById(`category-amount-${category}`);
                if (element) {
                    const currentAmount = parseFloat(element.textContent.replace('₱', '').replace(/,/g, '')) || 0;
                    const newAmount = categoryData.amount || 0;
                    
                    if (Math.abs(currentAmount - newAmount) > 0.01) {
                        element.textContent = `₱${newAmount.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
                        
                        // Add highlight effect for updated amounts
                        element.style.backgroundColor = '#fef3c7';
                        element.style.transition = 'background-color 0.5s ease';
                        setTimeout(() => {
                            element.style.backgroundColor = '';
                        }, 1000);
                    }
                }
            });
        }

        // Update grand total
        this.updateGrandTotal();

        // Update daily summary
        this.updateDailySummary(data.daily_summary);

        // Update stats
        this.updateStats(data.stats);
    }

    updateDashboardDisplayFromTransactionData(data) {
        // Update category totals from transaction data
        if (data.category_breakdown) {
            data.category_breakdown.forEach(category => {
                const categoryKey = category.category_name.toLowerCase();
                const element = document.getElementById(`category-amount-${categoryKey}`);
                if (element) {
                    const currentAmount = parseFloat(element.textContent.replace('₱', '').replace(/,/g, '')) || 0;
                    const newAmount = category.total_amount || 0;
                    
                    if (Math.abs(currentAmount - newAmount) > 0.01) {
                        element.textContent = `₱${newAmount.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
                        
                        // Add highlight effect for updated amounts
                        element.style.backgroundColor = '#fef3c7';
                        element.style.transition = 'background-color 0.5s ease';
                        setTimeout(() => {
                            element.style.backgroundColor = '';
                        }, 1000);
                    }
                }
            });
        }

        // Update grand total
        this.updateGrandTotal();

        // Update processed count
        const processedElement = document.querySelector('.text-2xl.font-bold.text-gray-900.mt-1');
        if (processedElement && data.current_total_count !== undefined) {
            processedElement.textContent = data.current_total_count;
        }

        // Update daily ceiling monitoring
        syncDailyCeilingWithGrandTotal();
    }

    updateDailySummary(summary) {
        if (!summary) return;

        // Update processed today count
        const processedElement = document.querySelector('.text-2xl.font-bold.text-gray-900.mt-1');
        if (processedElement && summary.approved_requests !== undefined) {
            processedElement.textContent = summary.approved_requests;
        }

        // Update available funds (Total Budget - Grand Total)
        const totalBudget = summary.funding_sources?.reduce((sum, source) => sum + (source.budget || 0), 0) || 0;
        const grandTotal = summary.assistance_categories ? 
            Object.values(summary.assistance_categories).reduce((sum, category) => sum + (category.amount || 0), 0) : 0;
        const availableFunds = totalBudget - grandTotal;
        
        const availableFundsElement = document.getElementById('available-funds-value');
        if (availableFundsElement) {
            availableFundsElement.textContent = `₱${availableFunds.toLocaleString()}`;
        }

        // Update total budget
        const budgetElement = document.getElementById('total-budget-value');
        if (budgetElement) {
            budgetElement.textContent = `₱${totalBudget.toLocaleString()}`;
        }
    }

    updateStats(stats) {
        if (!stats) return;

        // Update any stats displays if they exist
        const statsElements = document.querySelectorAll('[data-stat]');
        statsElements.forEach(element => {
            const statType = element.getAttribute('data-stat');
            if (stats[statType] !== undefined) {
                element.textContent = stats[statType];
            }
        });
    }

    updateDailyCeilingMonitoring(data) {
        if (!data.daily_ceiling) return;

        // Update current ceiling
        const currentCeilingElement = document.getElementById('current-ceiling');
        if (currentCeilingElement) {
            currentCeilingElement.textContent = `₱${data.daily_ceiling.current_ceiling.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        }

        // Update recommended ceiling
        const recommendedCeilingElement = document.getElementById('recommended-ceiling');
        if (recommendedCeilingElement) {
            recommendedCeilingElement.textContent = `₱${data.daily_ceiling.recommended_ceiling.toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        }

        // Sync with grand total for today's spending
        syncDailyCeilingWithGrandTotal();
    }

    addToNotificationQueue(notification) {
        this.notificationQueue.push(notification);
        
        // Keep only last 10 notifications
        if (this.notificationQueue.length > 10) {
            this.notificationQueue.shift();
        }

        // Update notification display
        this.updateNotificationDisplay();
    }

    updateNotificationDisplay() {
        // Create or update notification panel
        let notificationPanel = document.getElementById('notification-panel');
        if (!notificationPanel) {
            notificationPanel = this.createNotificationPanel();
        }

        // Update notification content
        const notificationContent = document.getElementById('notification-content');
        if (notificationContent) {
            notificationContent.innerHTML = this.notificationQueue
                .slice(-5) // Show last 5 notifications
                .map(notif => `
                    <div class="notification-item p-2 border-b border-gray-200 last:border-b-0">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-2 h-2 bg-green-500 rounded-full mr-2"></div>
                                <span class="text-sm text-gray-700">${notif.type === 'new_transaction' ? 'New Transaction' : 'Update'}</span>
                            </div>
                            <span class="text-xs text-gray-500">${this.formatTime(notif.timestamp)}</span>
                        </div>
                        <div class="text-xs text-gray-600 mt-1">
                            ${notif.count} transaction(s) - ₱${notif.amount.toLocaleString('en-PH', {minimumFractionDigits: 2})}
                        </div>
                    </div>
                `).join('');
        }
    }

    createNotificationPanel() {
        const panel = document.createElement('div');
        panel.id = 'notification-panel';
        panel.className = 'fixed top-20 right-4 w-80 bg-white rounded-lg shadow-lg border z-40 max-h-96 overflow-y-auto';
        panel.innerHTML = `
            <div class="p-3 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-800">Recent Activity</h3>
                    <button onclick="document.getElementById('notification-panel').remove()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </div>
            <div id="notification-content" class="p-2">
                <!-- Notifications will be populated here -->
            </div>
        `;
        document.body.appendChild(panel);
        return panel;
    }

    formatTime(timestamp) {
        const now = new Date();
        const diff = now - timestamp;
        const minutes = Math.floor(diff / 60000);
        
        if (minutes < 1) return 'Just now';
        if (minutes < 60) return `${minutes}m ago`;
        
        const hours = Math.floor(minutes / 60);
        if (hours < 24) return `${hours}h ago`;
        
        return timestamp.toLocaleDateString();
    }

    setupVisibilityHandling() {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                console.log('Page hidden - pausing auto-refresh');
            } else {
                console.log('Page visible - resuming auto-refresh');
                // Immediately check for updates when page becomes visible
                this.checkForNewTransactions();
            }
        });
    }

    setupNotificationSystem() {
        // Request notification permission
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }

    // Public methods for manual control
    setRefreshInterval(interval) {
        this.refreshInterval = interval;
        if (this.isActive) {
            this.startAutoRefresh();
        }
    }

    toggleAutoRefresh() {
        this.isActive = !this.isActive;
        if (this.isActive) {
            this.startAutoRefresh();
        } else {
            this.stopAutoRefresh();
        }
        this.updateSidebarStatus();
        return this.isActive;
    }

    getStatus() {
        return {
            isActive: this.isActive,
            refreshInterval: this.refreshInterval,
            lastTransactionCount: this.lastTransactionCount,
            lastTransactionAmount: this.lastTransactionAmount,
            notificationCount: this.notificationQueue.length
        };
    }

    updateSidebarStatus() {
        const indicator = document.getElementById('auto-refresh-indicator');
        const interval = document.getElementById('auto-refresh-interval');
        
        if (indicator) {
            indicator.className = this.isActive 
                ? 'w-2 h-2 rounded-full bg-green-500 mr-2 animate-pulse' 
                : 'w-2 h-2 rounded-full bg-gray-500 mr-2';
        }
        
        if (interval) {
            interval.textContent = this.isActive ? `${this.refreshInterval/1000}s` : 'Paused';
        }
    }

    // Generate a hash of the dashboard data to detect changes
    generateDataHash(data) {
        const relevantData = {
            funding_sources: data.funding_sources?.map(fs => ({
                id: fs.id,
                budget: fs.budget,
                used: fs.used,
                remaining: fs.remaining
            })) || [],
            assistance_categories: data.assistance_categories || {},
            daily_summary: data.daily_summary || {}
        };
        
        return JSON.stringify(relevantData);
    }

    // Update all dashboard elements with new data
    updateAllDashboardElements(data) {
        // Update Available Funds
        this.updateAvailableFundsFromData(data);
        
        // Update Total Budget
        this.updateTotalBudgetFromData(data);
        
        // Update Grand Total
        this.updateGrandTotalFromData(data);
        
        // Update category totals
        this.updateCategoryTotalsFromData(data);
        
        // Update daily summary
        this.updateDailySummaryFromData(data);
    }

    // Update Available Funds from data
    updateAvailableFundsFromData(data) {
        try {
            // Ensure we have valid data structure
            const fundingSources = data.funding_sources || [];
            const assistanceCategories = data.assistance_categories || {};
            
            const totalBudget = fundingSources.reduce((sum, source) => {
                const budget = parseFloat(source.budget) || 0;
                return sum + budget;
            }, 0);
            
            const grandTotal = Object.values(assistanceCategories).reduce((sum, category) => {
                const amount = parseFloat(category.amount) || 0;
                return sum + amount;
            }, 0);
            
            const availableFunds = totalBudget - grandTotal;
            
            // Ensure we have valid numbers
            const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
            const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
            const validAvailableFunds = isNaN(availableFunds) ? 0 : availableFunds;
            
            const availableFundsElement = document.getElementById('available-funds-value');
            if (availableFundsElement) {
                availableFundsElement.textContent = `₱${validAvailableFunds.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
            }
        } catch (error) {
            console.error('Error updating Available Funds:', error);
            const availableFundsElement = document.getElementById('available-funds-value');
            if (availableFundsElement) {
                availableFundsElement.textContent = '₱0';
            }
        }
    }

    // Update Total Budget from data
    updateTotalBudgetFromData(data) {
        try {
            // Ensure we have valid data structure
            const fundingSources = data.funding_sources || [];
            
            const totalBudget = fundingSources.reduce((sum, source) => {
                const budget = parseFloat(source.budget) || 0;
                return sum + budget;
            }, 0);
            
            // Ensure we have a valid number
            const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
            
            const totalBudgetElement = document.getElementById('total-budget-value');
            if (totalBudgetElement) {
                totalBudgetElement.textContent = `₱${validTotalBudget.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
            }
        } catch (error) {
            console.error('Error updating Total Budget:', error);
            const totalBudgetElement = document.getElementById('total-budget-value');
            if (totalBudgetElement) {
                totalBudgetElement.textContent = '₱0';
            }
        }
    }

    // Update Grand Total from data
    updateGrandTotalFromData(data) {
        try {
            // Ensure we have valid data structure
            const assistanceCategories = data.assistance_categories || {};
            
            const grandTotal = Object.values(assistanceCategories).reduce((sum, category) => {
                const amount = parseFloat(category.amount) || 0;
                return sum + amount;
            }, 0);
            
            // Ensure we have a valid number
            const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
            
            const grandTotalElement = document.getElementById('grand-total');
            if (grandTotalElement) {
                grandTotalElement.textContent = `₱${validGrandTotal.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
            }
        } catch (error) {
            console.error('Error updating Grand Total:', error);
            const grandTotalElement = document.getElementById('grand-total');
            if (grandTotalElement) {
                grandTotalElement.textContent = '₱0';
            }
        }
    }

    // Update category totals from data
    updateCategoryTotalsFromData(data) {
        if (data.assistance_categories) {
            Object.keys(data.assistance_categories).forEach(category => {
                const categoryData = data.assistance_categories[category];
                const element = document.getElementById(`category-amount-${category}`);
                if (element) {
                    element.textContent = `₱${(categoryData.amount || 0).toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
                }
            });
        }
    }

    // Update daily summary from data
    updateDailySummaryFromData(data) {
        const summary = data.daily_summary;
        if (summary) {
            // Update processed count
            const processedElement = document.querySelector('.text-2xl.font-bold.text-gray-900.mt-1');
            if (processedElement && summary.approved_requests !== undefined) {
                processedElement.textContent = summary.approved_requests;
            }
        }
    }

    // Show transaction notification
    showTransactionNotification() {
        showToast('info', 'Data Updated', 'Dashboard refreshed with latest transaction data');
    }
}

// Initialize auto-refresh system
let autoRefreshSystem;

// Update daily ceiling from API data
function updateDailyCeilingFromAPI(data) {
    // Update ceiling and recommended values from API
    const elements = {
        'current-ceiling': data.current_ceiling,
        'recommended-ceiling': data.recommended_ceiling
    };
    
    Object.entries(elements).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = `₱${parseFloat(value).toLocaleString('en-PH', {minimumFractionDigits: 2})}`;
        }
    });
    
    // Sync with Grand Total instead of using API data for today's spending
    syncDailyCeilingWithGrandTotal();
}



// Toast notification function
function showToast(type, title, message) {
    const toast = document.createElement('div');
    toast.className = `fixed top-6 right-6 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-500 translate-x-full`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        warning: 'bg-yellow-500 text-white',
        info: 'bg-blue-500 text-white'
    };
    
    toast.className += ' ' + colors[type];
    
    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} text-lg"></i>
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
    setTimeout(() => toast.classList.remove('translate-x-full'), 100);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.classList.add('translate-x-full');
            setTimeout(() => toast.remove(), 500);
        }
    }, 5000);
}

// Close modal when clicking outside
document.getElementById('assistance-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAssistanceModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !document.getElementById('assistance-modal').classList.contains('hidden')) {
        closeAssistanceModal();
    }
});

// Cleanup real-time updates when page is unloaded
window.addEventListener('beforeunload', function() {
    stopRealTimeUpdates();
});

// Total Budget Functionality
document.addEventListener('DOMContentLoaded', function() {
    
    // Set Recommended Ceiling button
    const setRecommendedCeilingBtn = document.getElementById('set-recommended-ceiling');
    if (setRecommendedCeilingBtn) {
        setRecommendedCeilingBtn.addEventListener('click', async function() {
            try {
                // Add loading state
                const icon = this.querySelector('i');
                icon.classList.add('fa-spin');
                this.disabled = true;
                
                // Fetch current budget data
                const response = await fetch('api/assistance_api.php?action=dashboard_data');
                const result = await response.json();
                
                if (result.success && result.data) {
                    const totalBudget = result.data.funding_sources?.reduce((sum, source) => sum + (source.budget || 0), 0) || 0;
                    const recommendedCeiling = totalBudget * 0.02; // 2% of total budget
                    
                    // Update daily ceiling
                    const updateResponse = await fetch('api/assistance_api.php?action=update_ceiling', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            ceiling_amount: recommendedCeiling
                        })
                    });
                    
                    const updateResult = await updateResponse.json();
                    
                    if (updateResult.success) {
                        showToast('success', 'Ceiling Updated', `Daily ceiling set to ₱${recommendedCeiling.toLocaleString()} (2% of total budget)`);
                        // Refresh the page to show updated values
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        throw new Error(updateResult.message || 'Failed to update ceiling');
                    }
                } else {
                    throw new Error('Failed to fetch budget data');
                }
            } catch (error) {
                console.error('Error setting recommended ceiling:', error);
                showToast('error', 'Update Failed', 'Failed to set recommended ceiling');
            } finally {
                // Remove loading state
                const icon = this.querySelector('i');
                icon.classList.remove('fa-spin');
                this.disabled = false;
            }
        });
    }
});

// Update available budget display
function updateAvailableBudgetDisplay(data) {
    // Calculate available funds as Total Budget - Grand Total
    const totalBudget = data.funding_sources?.reduce((sum, source) => sum + (source.budget || 0), 0) || 0;
    const grandTotal = data.assistance_categories ? 
        Object.values(data.assistance_categories).reduce((sum, category) => sum + (category.amount || 0), 0) : 0;
    
    // Ensure we have valid numbers
    const validTotalBudget = isNaN(totalBudget) ? 0 : totalBudget;
    const validGrandTotal = isNaN(grandTotal) ? 0 : grandTotal;
    const availableFunds = validTotalBudget - validGrandTotal;
    
    // Update total budget value
    const budgetElement = document.getElementById('total-budget-value');
    if (budgetElement) {
        budgetElement.textContent = `₱${validTotalBudget.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
    }
    
    // Update available funds in other locations
    const availableFundsElement = document.getElementById('available-funds-value');
    if (availableFundsElement) {
        availableFundsElement.textContent = `₱${availableFunds.toLocaleString('en-PH', {minimumFractionDigits: 0})}`;
    }
}

// Show Budget Details Modal
function showBudgetDetails() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Populate modal with current data
    setTimeout(() => {
        populateBudgetModal();
    }, 100);
}

// Populate Budget Modal with data
async function populateBudgetModal() {
    try {
        const response = await fetch('api/assistance_api.php?action=dashboard_data');
        const result = await response.json();
        
        if (result.success && result.data) {
            const data = result.data;
            
            // Update total budget
            const totalBudget = data.funding_sources?.reduce((sum, source) => sum + (source.budget || 0), 0) || 0;
            document.getElementById('modal-total-budget').textContent = `₱${totalBudget.toLocaleString()}`;
            
            // Update available funds
            const availableFunds = data.daily_summary?.available_funds || 0;
            document.getElementById('modal-available-funds').textContent = `₱${availableFunds.toLocaleString()}`;
            
            // Update utilized funds
            const utilizedFunds = totalBudget - availableFunds;
            document.getElementById('modal-utilized-funds').textContent = `₱${utilizedFunds.toLocaleString()}`;
            
            // Update usage percentage
            const usagePercentage = totalBudget > 0 ? ((utilizedFunds / totalBudget) * 100).toFixed(1) : 0;
            document.getElementById('modal-usage-percentage').textContent = `${usagePercentage}%`;
            
            // Update overall utilization
            document.getElementById('overall-utilization').textContent = `${usagePercentage}%`;
            
            // Update progress bar
            const progressBar = document.getElementById('overall-progress-bar');
            const progressText = document.getElementById('overall-progress-text');
            const budgetStatusMessage = document.getElementById('budget-status-message');
            
            progressBar.style.width = `${Math.min(usagePercentage, 100)}%`;
            progressText.textContent = `${usagePercentage}%`;
            
            // Update progress bar color based on usage
            if (usagePercentage >= 80) {
                progressBar.style.background = 'linear-gradient(90deg, #ef4444, #dc2626)';
                budgetStatusMessage.innerHTML = '<span class="text-red-600 font-medium">⚠️ High budget utilization</span>';
            } else if (usagePercentage >= 60) {
                progressBar.style.background = 'linear-gradient(90deg, #f59e0b, #d97706)';
                budgetStatusMessage.innerHTML = '<span class="text-orange-600 font-medium">📊 Moderate budget usage</span>';
            } else {
                progressBar.style.background = 'linear-gradient(90deg, #3b82f6, #1d4ed8)';
                budgetStatusMessage.innerHTML = '<span class="text-green-600 font-medium">✅ Healthy budget status</span>';
            }
            
            // Update budget health status
            const budgetHealthStatus = document.getElementById('budget-health-status');
            if (usagePercentage >= 90) {
                budgetHealthStatus.textContent = 'Critical';
                budgetHealthStatus.className = 'text-lg font-bold text-red-700';
            } else if (usagePercentage >= 70) {
                budgetHealthStatus.textContent = 'Warning';
                budgetHealthStatus.className = 'text-lg font-bold text-orange-700';
            } else {
                budgetHealthStatus.textContent = 'Healthy';
                budgetHealthStatus.className = 'text-lg font-bold text-emerald-700';
            }
            
            // Update low fund alert
            const lowFundAlert = document.getElementById('low-fund-alert');
            const lowFundSources = data.funding_sources?.filter(source => {
                const remaining = source.budget - (source.allocated || 0);
                const remainingPercentage = source.budget > 0 ? (remaining / source.budget) * 100 : 0;
                return remainingPercentage <= 20;
            }) || [];
            
            if (lowFundSources.length > 0) {
                lowFundAlert.textContent = `${lowFundSources.length} source(s)`;
                lowFundAlert.className = 'text-lg font-bold text-red-700';
            } else {
                lowFundAlert.textContent = 'None';
                lowFundAlert.className = 'text-lg font-bold text-emerald-700';
            }
            
            // Update top funding source
            const topFundingSource = document.getElementById('top-funding-source');
            if (data.funding_sources && data.funding_sources.length > 0) {
                const topSource = data.funding_sources.reduce((max, source) => 
                    (source.budget || 0) > (max.budget || 0) ? source : max
                );
                topFundingSource.textContent = topSource.name;
            } else {
                topFundingSource.textContent = '-';
            }
            
            // Update daily ceiling
            const currentCeiling = data.daily_ceiling?.current_ceiling || 0;
            document.getElementById('modal-daily-ceiling').textContent = `₱${currentCeiling.toLocaleString()}`;
            
            // Update recommended ceiling (2% of total budget)
            const recommendedCeiling = totalBudget * 0.02;
            document.getElementById('modal-recommended-ceiling').textContent = `₱${recommendedCeiling.toLocaleString()}`;
            
            // Populate funding sources with enhanced visuals
            const fundingSourcesList = document.getElementById('funding-sources-list');
            if (data.funding_sources && fundingSourcesList) {
                fundingSourcesList.innerHTML = data.funding_sources.map(source => {
                    const budget = source.budget || 0;
                    const allocated = source.allocated || 0;
                    const remaining = budget - allocated;
                    const utilization = budget > 0 ? (allocated / budget) * 100 : 0;
                    
                    // Determine color based on utilization
                    let progressColor = '#3b82f6'; // blue
                    let statusColor = 'text-green-600';
                    let statusText = 'Healthy';
                    
                    if (utilization >= 90) {
                        progressColor = '#ef4444'; // red
                        statusColor = 'text-red-600';
                        statusText = 'Critical';
                    } else if (utilization >= 70) {
                        progressColor = '#f59e0b'; // orange
                        statusColor = 'text-orange-600';
                        statusText = 'Warning';
                    } else if (utilization >= 50) {
                        progressColor = '#eab308'; // yellow
                        statusColor = 'text-yellow-600';
                        statusText = 'Moderate';
                    }
                    
                    return `
                        <div class="bg-gradient-to-r from-white to-gray-50 p-4 rounded-xl border border-gray-200 hover:shadow-md transition-all duration-200">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-wallet text-blue-600"></i>
                                    </div>
                                    <div>
                                        <h5 class="font-semibold text-gray-800">${source.name}</h5>
                                        <p class="text-sm text-gray-500">Total Budget: ₱${budget.toLocaleString()}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-bold ${statusColor}">₱${remaining.toLocaleString()}</div>
                                    <div class="text-sm text-gray-500">Available</div>
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Utilization</span>
                                    <span class="font-medium ${statusColor}">${utilization.toFixed(1)}%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 relative overflow-hidden">
                                    <div class="h-2 rounded-full transition-all duration-1000 ease-out" 
                                         style="width: ${Math.min(utilization, 100)}%; background: linear-gradient(90deg, ${progressColor}, ${progressColor}dd)"></div>
                                </div>
                                <div class="flex justify-between text-xs text-gray-500">
                                    <span>₱${allocated.toLocaleString()} used</span>
                                    <span class="${statusColor}">${statusText}</span>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }
    } catch (error) {
        console.error('Error populating budget modal:', error);
        showToast('error', 'Error', 'Failed to load budget details');
    }
}


// Funding sources refresh functionality
document.getElementById('refresh-funding-sources')?.addEventListener('click', function() {
    const icon = this.querySelector('i');
    icon.classList.add('animate-spin');
    
    // Refresh funding sources data
    fetch('api/dashboard_api.php?action=get_dashboard_data')
        .then(response => response.json())
        .then(result => {
            if (result.success && result.data) {
                // Re-populate funding sources
                populateBudgetModal(result.data);
                showToast('success', 'Data Updated', 'Funding sources refreshed successfully');
            }
        })
        .catch(error => {
            console.error('Error refreshing funding sources:', error);
            showToast('error', 'Refresh Failed', 'Failed to refresh funding sources');
        })
        .finally(() => {
            icon.classList.remove('animate-spin');
        });
});

// Enhanced Budget Overview refresh functionality
document.getElementById('refresh-budget-overview')?.addEventListener('click', function() {
    const icon = this.querySelector('i');
    const statusIndicator = document.getElementById('budget-status');
    
    icon.classList.add('fa-spin');
    statusIndicator.className = 'w-3 h-3 rounded-full bg-yellow-500';
    
    // Refresh budget data
    fetch('api/dashboard_api.php?action=get_dashboard_data')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                // Update budget summary cards
                const totalBudget = data.data.funding_sources?.reduce((sum, source) => sum + (source.budget || 0), 0) || 0;
                const availableFunds = data.data.daily_summary?.available_funds || 0;
                const utilizationRate = data.data.daily_summary?.utilization_rate || 0;
                
                document.getElementById('total-budget-value').textContent = '₱' + totalBudget.toLocaleString();
                document.getElementById('utilization-rate-value').textContent = utilizationRate + '%';
                
                // Update funding sources display
                if (data.data.funding_sources) {
                    updateFundingSourcesDisplay(data.data.funding_sources);
                }
                
                statusIndicator.className = 'w-3 h-3 rounded-full bg-green-500';
                showToast('success', 'Budget Updated', 'Budget data refreshed successfully');
            } else {
                throw new Error(data.message || 'Failed to refresh budget data');
            }
        })
        .catch(error => {
            console.error('Budget refresh error:', error);
            statusIndicator.className = 'w-3 h-3 rounded-full bg-red-500';
            showToast('error', 'Refresh Failed', 'Unable to refresh budget data');
        })
        .finally(() => {
            icon.classList.remove('fa-spin');
            setTimeout(() => {
                statusIndicator.className = 'w-3 h-3 rounded-full bg-green-500';
            }, 2000);
        });
});

// Function to update funding sources display
function updateFundingSourcesDisplay(sources) {
    const container = document.querySelector('.space-y-3');
    if (!sources || sources.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-wallet text-gray-400 text-2xl"></i>
                </div>
                <h4 class="text-lg font-medium text-gray-700 mb-2">No Funding Sources</h4>
                <p class="text-gray-500 mb-4">Add your first funding source to start tracking budget</p>
                <button onclick="window.location.href='budget.php'" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-plus mr-2"></i>Add Funding Source
                </button>
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Funding Sources</h3>
            <span class="text-sm text-gray-500">${sources.length} active sources</span>
        </div>
    `;
    
    sources.forEach(source => {
        const utilization = source.budget > 0 ? Math.round((source.used / source.budget) * 100 * 10) / 10 : 0;
        const remaining = source.budget - source.used;
        const progressColor = utilization > 80 ? 'bg-red-500' : (utilization > 60 ? 'bg-orange-500' : 'bg-green-500');
        
        let statusText = '';
        if (utilization >= 100) {
            statusText = '<span class="text-red-600 font-medium">⚠️ Fully utilized</span>';
        } else if (utilization >= 80) {
            statusText = '<span class="text-orange-600 font-medium">⚠️ High utilization</span>';
        } else if (utilization >= 60) {
            statusText = '<span class="text-yellow-600 font-medium">📊 Moderate usage</span>';
        } else {
            statusText = '<span class="text-green-600 font-medium">✅ Healthy</span>';
        }
        
        html += `
            <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-wallet text-blue-600 text-sm"></i>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-800">${source.name}</h4>
                            <p class="text-xs text-gray-500">Funding Source</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <div class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1.5"></div>
                            Active
                        </span>
                    </div>
                </div>
                
                <div class="grid grid-cols-3 gap-4 mb-4">
                    <div class="text-center">
                        <p class="text-xs text-gray-500 mb-1">Budget</p>
                        <p class="font-bold text-gray-800">₱${source.budget.toLocaleString()}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500 mb-1">Used</p>
                        <p class="font-bold text-red-600">₱${source.used.toLocaleString()}</p>
                    </div>
                    <div class="text-center">
                        <p class="text-xs text-gray-500 mb-1">Available</p>
                        <p class="font-bold text-green-600">₱${remaining.toLocaleString()}</p>
                    </div>
                </div>
                
                <div class="mb-2">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span>Utilization</span>
                        <span class="font-medium">${utilization}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="${progressColor} h-2 rounded-full transition-all duration-500" 
                             style="width: ${Math.min(utilization, 100)}%"></div>
                    </div>
                </div>
                
                <div class="flex items-center justify-between text-xs">
                    <span class="text-gray-500">${statusText}</span>
                    <span class="text-gray-400">Last updated: ${new Date().toLocaleString()}</span>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// Daily Ceiling Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    // Get elements
    const setDailyCeilingBtn = document.getElementById('set-daily-ceiling-btn');
    
    if (setDailyCeilingBtn) {
        setDailyCeilingBtn.addEventListener('click', function() {
            openDailyCeilingModal();
        });
    }
});

function openDailyCeilingModal() {
    // Create modal if it doesn't exist
    let modal = document.getElementById('daily-ceiling-modal');
    if (!modal) {
        createDailyCeilingModal();
        modal = document.getElementById('daily-ceiling-modal');
    }
    
    // Show modal
    modal.classList.remove('hidden');
    modal.classList.add('show');
    
    // Focus on input
    setTimeout(() => {
        const input = modal.querySelector('#ceiling-amount-input');
        if (input) {
            input.focus();
            input.select();
        }
    }, 100);
}

function createDailyCeilingModal() {
    // Get current budget data
    const totalBudget = <?php echo (float)($dashboardData['daily_ceiling']['total_budget'] ?? 0); ?>;
    const recommendedCeiling = <?php echo (float)($dashboardData['daily_ceiling']['recommended_ceiling'] ?? 0); ?>;
    
    const modalHTML = `
        <div id="daily-ceiling-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl flex items-center justify-center">
                                <i class="fas fa-wallet text-white text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-800">Set Daily Ceiling</h3>
                                <p class="text-sm text-gray-600">Configure your daily spending limit</p>
                            </div>
                        </div>
                        <button onclick="closeDailyCeilingModal()" class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-gray-200 flex items-center justify-center transition-colors">
                            <i class="fas fa-times text-gray-600"></i>
                        </button>
                    </div>
                    
                    <!-- Content -->
                    <div class="space-y-4">
                        <!-- Info Card -->
                        <div class="p-4 bg-blue-50 rounded-xl border border-blue-200">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                                <div class="text-sm text-blue-700">
                                    <strong>Total Budget:</strong> ₱${totalBudget.toLocaleString('en-PH')}<br>
                                    <strong>Recommended:</strong> ₱${recommendedCeiling.toLocaleString('en-PH')} (2% of budget)
                                </div>
                            </div>
                        </div>
                        
                        <!-- Input -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Daily Ceiling Amount (PHP)</label>
                            <input id="ceiling-amount-input" type="number" min="0" max="${totalBudget}" step="100" value="${recommendedCeiling}" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-4 focus:ring-orange-500/20 focus:border-orange-500 transition-all duration-300 text-lg font-medium" 
                                   placeholder="Enter ceiling amount">
                            <div class="flex items-center justify-between mt-2 text-sm text-gray-600">
                                <span>Maximum: ₱${totalBudget.toLocaleString('en-PH')}</span>
                                <span><span id="ceiling-percentage" class="font-semibold text-orange-600">${((recommendedCeiling / totalBudget) * 100).toFixed(1)}%</span> of budget</span>
                            </div>
                        </div>
                        
                        <!-- Warning -->
                        <div class="p-4 bg-amber-50 rounded-xl border border-amber-200">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-exclamation-triangle text-amber-600 mt-0.5"></i>
                                <div class="text-sm text-amber-700">
                                    <strong>Note:</strong> Daily ceiling should be 1-5% of total budget for sustainable operations.
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex gap-3 mt-6">
                        <button onclick="closeDailyCeilingModal()" class="flex-1 px-4 py-3 rounded-xl border-2 border-gray-200 hover:border-gray-300 hover:bg-gray-50 text-gray-700 hover:text-gray-800 transition-all duration-300 font-medium">
                            Cancel
                        </button>
                        <button onclick="saveDailyCeiling()" class="flex-1 px-4 py-3 rounded-xl bg-gradient-to-r from-orange-600 to-orange-700 text-white hover:from-orange-700 hover:to-orange-800 transition-all duration-300 transform hover:scale-105 shadow-lg font-medium">
                            <i class="fas fa-save mr-2"></i>Save Ceiling
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to body
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Add event listeners
    const input = document.getElementById('ceiling-amount-input');
    const percentage = document.getElementById('ceiling-percentage');
    
    if (input && percentage) {
        input.addEventListener('input', function() {
            const value = +this.value || 0;
            const percentageValue = totalBudget > 0 ? ((value / totalBudget) * 100).toFixed(1) : 0;
            percentage.textContent = percentageValue + '%';
        });
    }
    
    // Close modal when clicking backdrop
    const modal = document.getElementById('daily-ceiling-modal');
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeDailyCeilingModal();
        }
    });
}

function closeDailyCeilingModal() {
    const modal = document.getElementById('daily-ceiling-modal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('show');
    }
}

async function saveDailyCeiling() {
    const input = document.getElementById('ceiling-amount-input');
    const amount = +input.value;
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid amount greater than 0');
        input.focus();
        return;
    }
    
    const totalBudget = <?php echo (float)($dashboardData['daily_ceiling']['total_budget'] ?? 0); ?>;
    if (amount > totalBudget) {
        alert('Daily ceiling cannot exceed total budget');
        input.focus();
        return;
    }
    
    try {
        const response = await fetch('api/assistance_api.php?action=update_ceiling', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ ceiling_amount: amount })
        });
        
        const result = await response.json();
        
        if (result.status === 200) {
            // Show success message
            showNotification('Daily ceiling set successfully!', 'success');
            
            // Close modal
            closeDailyCeilingModal();
            
            // Refresh the page to update the display
            location.reload();
        } else {
            throw new Error(result.message || 'Failed to update ceiling');
        }
    } catch (error) {
        console.error('Error saving daily ceiling:', error);
        alert('Failed to set daily ceiling. Please try again.');
    }
}

function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg max-w-sm transform transition-all duration-500 translate-x-full`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        warning: 'bg-yellow-500 text-white',
        info: 'bg-blue-500 text-white'
    };
    
    notification.className += ' ' + colors[type];
    
    notification.innerHTML = `
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} text-lg"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm font-medium">${message}</p>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" class="text-white opacity-70 hover:opacity-100 transition-opacity">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => notification.classList.remove('translate-x-full'), 100);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.classList.add('translate-x-full');
            setTimeout(() => notification.remove(), 500);
        }
    }, 5000);
}

</script>
