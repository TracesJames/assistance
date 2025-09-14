<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column - Total Approved Today -->
    <div class="lg:col-span-2">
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
                <?php foreach ($dashboardData['assistance_categories'] as $key => $category): ?>
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                    <div class="flex items-center">
                        <div class="bg-white p-2 rounded-lg mr-3">
                            <i class="<?php echo $category['icon']; ?> <?php echo $category['color']; ?> text-lg"></i>
                        </div>
                        <span class="font-medium text-gray-700"><?php echo $category['name']; ?></span>
                    </div>
                    <span class="text-lg font-semibold text-gray-800">₱<?php echo number_format($category['amount'], 2); ?></span>
                </div>
                <?php endforeach; ?>
                
                <div class="border-t pt-4 mt-6">
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-semibold text-gray-800">Grand Total</span>
                        <span class="text-2xl font-bold text-purple-600">₱<?php echo number_format(array_sum(array_column($dashboardData['assistance_categories'], 'amount')), 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Assistance Selection -->
        <div class="bg-white rounded-lg shadow-md p-6 mt-6">
            <div class="flex items-center mb-6">
                <div class="bg-purple-100 p-3 rounded-lg mr-4">
                    <i class="fas fa-bolt text-purple-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">Select Assistance Type</h2>
                    <p class="text-gray-600">Choose category for new request</p>
                </div>
            </div>
            
            <div class="grid grid-cols-1 gap-3">
                <!-- Medicine -->
                <button class="w-full p-4 rounded-lg bg-blue-600 text-white hover:bg-blue-700 shadow flex items-center gap-3" 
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
                <button class="w-full p-4 rounded-lg bg-green-600 text-white hover:bg-green-700 shadow flex items-center gap-3" 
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
                <button class="w-full p-4 rounded-lg bg-yellow-500 text-gray-900 hover:bg-yellow-600 shadow flex items-center gap-3" 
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
                <button class="w-full p-4 rounded-lg bg-gray-700 text-white hover:bg-gray-800 shadow flex items-center gap-3" 
                        data-category="Burial" 
                        data-category-id="4"
                        onclick="selectCategory('Burial', 4)">
                  <div class="w-10 h-10 rounded-lg bg-gray-600 flex items-center justify-center">
                    <i class="fas fa-cross text-white"></i>
                  </div>
                  <div class="text-left">
                    <div class="font-semibold">Burial</div>
                    <div class="text-xs text-gray-300">Funeral expenses</div>
                  </div>
                </button>

                <!-- Subsistence -->
                <button class="w-full p-4 rounded-lg bg-orange-600 text-white hover:bg-orange-700 shadow flex items-center gap-3" 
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
    </div>
    
    <!-- Right Column - Funding Sources and Daily Summary -->
    <div class="space-y-6">
        <!-- Funding Sources -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center mb-6">
                <div class="bg-purple-100 p-3 rounded-lg mr-4">
                    <i class="fas fa-bolt text-purple-600 text-xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-800">Funding Sources</h2>
            </div>
            
            <div class="space-y-6">
                <?php foreach ($dashboardData['funding_sources'] as $key => $source): ?>
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-gray-800"><?php echo $source['name']; ?> Fund</h3>
                        <span class="flex items-center text-green-600 text-sm">
                            <i class="fas fa-wave-square mr-1"></i>
                            <?php echo $source['status']; ?>
                        </span>
                    </div>
                    
                    <div class="space-y-2 mb-4">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Total Budget:</span>
                            <span class="font-medium">₱<?php echo number_format($source['budget'], 2); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Used:</span>
                            <span class="font-medium text-red-600">₱<?php echo number_format($source['used'], 2); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Remaining:</span>
                            <span class="font-medium text-green-600">₱<?php echo number_format($source['remaining'], 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="mb-2">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Utilization:</span>
                            <span class="font-medium"><?php echo number_format($source['utilization'], 1); ?>%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-purple-600 h-2 rounded-full" style="width: <?php echo min($source['utilization'], 100); ?>%"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Daily Ceiling -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center mb-6">
                <div class="bg-blue-100 p-3 rounded-lg mr-4">
                    <i class="fas fa-chart-pie text-blue-600 text-xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-800">Daily Ceiling</h2>
            </div>
            
            <div class="space-y-4">
                <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-chart-pie text-blue-500 mr-3"></i>
                        <span class="text-gray-700">Current Ceiling:</span>
                    </div>
                    <span class="font-semibold text-blue-600">₱<?php echo number_format($dashboardData['daily_ceiling']['current_ceiling'] ?? 0, 2); ?></span>
                </div>
                
                <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-calculator text-green-500 mr-3"></i>
                        <span class="text-gray-700">Recommended (2%):</span>
                    </div>
                    <span class="font-semibold text-green-600">₱<?php echo number_format($dashboardData['daily_ceiling']['recommended_ceiling'] ?? 0, 2); ?></span>
                </div>
                
                <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-percentage text-orange-500 mr-3"></i>
                        <span class="text-gray-700">Today\'s Usage:</span>
                    </div>
                    <span class="font-semibold text-orange-600"><?php echo number_format($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 1); ?>%</span>
                </div>
                
                <div class="mt-4">
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Daily Progress</span>
                        <span class="font-medium"><?php echo number_format($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 1); ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full" style="width: <?php echo min($dashboardData['daily_ceiling']['utilization_percentage'] ?? 0, 100); ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Daily Summary -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center mb-6">
                <div class="bg-purple-100 p-3 rounded-lg mr-4">
                    <i class="fas fa-clock text-purple-600 text-xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-800">Daily Summary</h2>
            </div>
            
            <div class="space-y-4">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-wave-square text-purple-500 mr-3"></i>
                        <span class="text-gray-700">Total Approved:</span>
                    </div>
                    <span class="font-semibold text-gray-800">₱<?php echo number_format($dashboardData['daily_summary']['total_approved'], 2); ?></span>
                </div>
                
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-dollar-sign text-green-500 mr-3"></i>
                        <span class="text-gray-700">Available Funds:</span>
                    </div>
                    <span class="font-semibold text-green-600">₱<?php echo number_format($dashboardData['daily_summary']['available_funds'], 2); ?></span>
                </div>
                
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-bolt text-purple-500 mr-3"></i>
                        <span class="text-gray-700">Utilization Rate:</span>
                    </div>
                    <span class="font-semibold text-purple-600"><?php echo number_format($dashboardData['daily_summary']['utilization_rate'], 1); ?>%</span>
                </div>
                
                <div class="mt-4">
                    <div class="flex justify-between text-sm mb-1">
                        <span class="text-gray-600">Overall Progress</span>
                        <span class="font-medium"><?php echo number_format($dashboardData['daily_summary']['utilization_rate'], 1); ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div class="bg-gradient-to-r from-purple-500 to-purple-600 h-3 rounded-full" style="width: <?php echo min($dashboardData['daily_summary']['utilization_rate'], 100); ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
