<?php
/**
 * Test script for auto-refresh functionality
 * This script simulates new transactions to test the auto-refresh system
 */

require_once 'config/database.php';

// Function to create a test transaction
function createTestTransaction($categoryId, $amount, $description = 'Test Transaction') {
    try {
        // Get first active funding source
        $fundSql = "SELECT id FROM funding_sources WHERE status = 'Active' ORDER BY id LIMIT 1";
        $fundData = fetchOne($fundSql);
        
        if (!$fundData) {
            return ['success' => false, 'message' => 'No active funding source available'];
        }
        
        // Generate request number
        $request_number = 'TEST-' . date('YmdHis') . '-' . rand(100, 999);
        
        // Insert test transaction
        $sql = "INSERT INTO assistance_requests (
                    request_number, beneficiary_name, beneficiary_contact, beneficiary_address,
                    assistance_type_id, budget_id, amount, 
                    status, date_requested, date_approved, description
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), CURDATE(), ?)";
        
        $params = [
            $request_number,
            'Test Beneficiary',
            '123-456-7890',
            'Test Address',
            $categoryId,
            $fundData['id'],
            $amount,
            'approved',
            $description
        ];
        
        if (executeQuery($sql, $params)) {
            $id = getLastInsertId();
            
            // Update funding source allocated amount
            $updateFundSql = "UPDATE funding_sources 
                             SET allocated = allocated + ? 
                             WHERE id = ?";
            executeQuery($updateFundSql, [$amount, $fundData['id']]);
            
            return [
                'success' => true, 
                'message' => 'Test transaction created successfully',
                'id' => $id,
                'request_number' => $request_number,
                'amount' => $amount
            ];
        } else {
            return ['success' => false, 'message' => 'Failed to create test transaction'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'create_test_transaction':
            $categoryId = $input['assistance_type_id'] ?? 1;
            $amount = $input['amount'] ?? 1000;
            $description = $input['description'] ?? 'Auto-refresh Test Transaction';
            
            $result = createTestTransaction($categoryId, $amount, $description);
            echo json_encode($result);
            break;
            
        case 'get_categories':
            $sql = "SELECT id, name FROM assistance_categories WHERE is_active = TRUE ORDER BY name";
            $categories = fetchAll($sql);
            echo json_encode(['success' => true, 'categories' => $categories]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto-Refresh Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-lg shadow-lg p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Auto-Refresh Test</h1>
                        <p class="text-gray-600">Test the auto-refresh functionality by creating simulated transactions</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <div id="status-indicator" class="w-3 h-3 rounded-full bg-green-500"></div>
                        <span class="text-sm text-gray-600">Auto-refresh Active</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Test Transaction Form -->
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Create Test Transaction</h3>
                        
                        <form id="test-form" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                                <select id="category-select" name="assistance_type_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Loading categories...</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Amount</label>
                                <input type="number" id="amount-input" name="amount" value="1000" min="1" step="0.01" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                <input type="text" id="description-input" name="description" value="Auto-refresh Test Transaction" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-plus mr-2"></i>Create Test Transaction
                            </button>
                        </form>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
                        
                        <div class="space-y-3">
                            <button onclick="createQuickTransaction(1, 500)" class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-pills mr-2"></i>Medicine - ₱500
                            </button>
                            
                            <button onclick="createQuickTransaction(2, 1500)" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-hospital mr-2"></i>Hospitalization - ₱1,500
                            </button>
                            
                            <button onclick="createQuickTransaction(3, 800)" class="w-full bg-yellow-600 text-white py-2 px-4 rounded-lg hover:bg-yellow-700 transition-colors">
                                <i class="fas fa-graduation-cap mr-2"></i>Educational - ₱800
                            </button>
                            
                            <button onclick="createQuickTransaction(4, 2000)" class="w-full bg-purple-600 text-white py-2 px-4 rounded-lg hover:bg-purple-700 transition-colors">
                                <i class="fas fa-cross mr-2"></i>Burial - ₱2,000
                            </button>
                            
                            <button onclick="createQuickTransaction(5, 600)" class="w-full bg-orange-600 text-white py-2 px-4 rounded-lg hover:bg-orange-700 transition-colors">
                                <i class="fas fa-home mr-2"></i>Subsistence - ₱600
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Instructions -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <h4 class="text-lg font-semibold text-blue-800 mb-2">
                        <i class="fas fa-info-circle mr-2"></i>How to Test
                    </h4>
                    <ol class="list-decimal list-inside text-blue-700 space-y-1">
                        <li>Open the main dashboard in another tab: <a href="index.php" class="underline hover:text-blue-900">Dashboard</a></li>
                        <li>Create test transactions using the form above or quick action buttons</li>
                        <li>Watch the dashboard auto-refresh and show notifications for new transactions</li>
                        <li>The auto-refresh system checks for new transactions every 10 seconds</li>
                        <li>New transactions will trigger visual animations and notifications</li>
                    </ol>
                </div>

                <!-- Recent Test Transactions -->
                <div class="mt-6">
                    <h4 class="text-lg font-semibold text-gray-800 mb-4">Recent Test Transactions</h4>
                    <div id="recent-transactions" class="space-y-2">
                        <!-- Transactions will be populated here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let recentTransactions = [];

        // Load categories on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadCategories();
        });

        async function loadCategories() {
            try {
                const response = await fetch('test_auto_refresh.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ action: 'get_categories' })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const select = document.getElementById('category-select');
                    select.innerHTML = '<option value="">Select a category...</option>';
                    
                    result.categories.forEach(category => {
                        const option = document.createElement('option');
                        option.value = category.id;
                        option.textContent = category.name;
                        select.appendChild(option);
                    });
                }
            } catch (error) {
                console.error('Error loading categories:', error);
            }
        }

        // Handle form submission
        document.getElementById('test-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {
                action: 'create_test_transaction',
                assistance_type_id: formData.get('assistance_type_id'),
                amount: parseFloat(formData.get('amount')),
                description: formData.get('description')
            };
            
            await createTestTransaction(data.assistance_type_id, data.amount, data.description);
        });

        async function createQuickTransaction(categoryId, amount) {
            await createTestTransaction(categoryId, amount, `Quick Test - ${new Date().toLocaleTimeString()}`);
        }

        async function createTestTransaction(categoryId, amount, description) {
            try {
                const response = await fetch('test_auto_refresh.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'create_test_transaction',
                        assistance_type_id: categoryId,
                        amount: amount,
                        description: description
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Add to recent transactions
                    recentTransactions.unshift({
                        id: result.id,
                        request_number: result.request_number,
                        amount: result.amount,
                        description: description,
                        timestamp: new Date()
                    });
                    
                    // Keep only last 10
                    if (recentTransactions.length > 10) {
                        recentTransactions = recentTransactions.slice(0, 10);
                    }
                    
                    updateRecentTransactionsDisplay();
                    showSuccessMessage(`Test transaction created: ${result.request_number} - ₱${result.amount.toLocaleString()}`);
                } else {
                    showErrorMessage(result.message);
                }
            } catch (error) {
                console.error('Error creating test transaction:', error);
                showErrorMessage('Failed to create test transaction');
            }
        }

        function updateRecentTransactionsDisplay() {
            const container = document.getElementById('recent-transactions');
            
            if (recentTransactions.length === 0) {
                container.innerHTML = '<p class="text-gray-500 text-center py-4">No test transactions created yet</p>';
                return;
            }
            
            container.innerHTML = recentTransactions.map(transaction => `
                <div class="bg-white border border-gray-200 rounded-lg p-3 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-gray-800">${transaction.request_number}</div>
                        <div class="text-sm text-gray-600">${transaction.description}</div>
                        <div class="text-xs text-gray-500">${transaction.timestamp.toLocaleString()}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-semibold text-green-600">₱${transaction.amount.toLocaleString()}</div>
                        <div class="text-xs text-gray-500">Approved</div>
                    </div>
                </div>
            `).join('');
        }

        function showSuccessMessage(message) {
            showToast('success', 'Success', message);
        }

        function showErrorMessage(message) {
            showToast('error', 'Error', message);
        }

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
                        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} text-lg"></i>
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
    </script>
</body>
</html>
