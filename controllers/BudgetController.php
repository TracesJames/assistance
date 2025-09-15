<?php
require_once 'config/database.php';

class BudgetController {
    public function index() {
        $page = 'budget';
        $pageTitle = 'Budget';
        $pageSubtitle = 'Manage budget allocation and tracking';
        $currentPage = 'budget'; // Add this variable for layout.php
        
        // Get budget data
        $budgetData = $this->getBudgetData();
        
        // Start output buffering
        ob_start();
        include __DIR__ . '/../views/budget.php';
        $pageContent = ob_get_clean();
        
        // Include the layout
        include __DIR__ . '/../views/layout.php';
    }
    
    // Funding Sources CRUD Operations
    public function fundingSources() {
        $page = 'budget';
        $pageTitle = 'Funding Sources';
        $pageSubtitle = 'Manage funding sources and allocations';
        $currentPage = 'budget';
        
        $fundingSources = $this->getAllFundingSources();
        
        ob_start();
        include __DIR__ . '/../views/funding_sources.php';
        $pageContent = ob_get_clean();
        
        include __DIR__ . '/../views/layout.php';
    }
    
    public function addFundingSource() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $budget = floatval($_POST['budget'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'Active';
            
            // Validation
            if (empty($name)) {
                $this->redirectWithError('funding-sources', 'Name is required');
                return;
            }
            
            // Insert new funding source
            $sql = "INSERT INTO funding_sources (name, budget, description, status) VALUES (?, ?, ?, ?)";
            $result = executeQuery($sql, [$name, $budget, $description, $status]);
            
            if ($result) {
                $this->redirectWithSuccess('funding-sources', 'Funding source added successfully');
            } else {
                $this->redirectWithError('funding-sources', 'Failed to add funding source');
            }
        } else {
            $this->fundingSources();
        }
    }
    
    public function editFundingSource() {
        $id = intval($_GET['id'] ?? 0);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $budget = floatval($_POST['budget'] ?? 0);
            $description = trim($_POST['description'] ?? '');
            $status = $_POST['status'] ?? 'Active';
            
            // Validation
            if (empty($name)) {
                $this->redirectWithError('funding-sources', 'Name is required');
                return;
            }
            
            // Update funding source
            $sql = "UPDATE funding_sources SET name = ?, budget = ?, description = ?, status = ? WHERE id = ?";
            $result = executeQuery($sql, [$name, $budget, $description, $status, $id]);
            
            if ($result) {
                $this->redirectWithSuccess('funding-sources', 'Funding source updated successfully');
            } else {
                $this->redirectWithError('funding-sources', 'Failed to update funding source');
            }
        } else {
            $fundingSource = fetchOne("SELECT * FROM funding_sources WHERE id = ?", [$id]);
            if (!$fundingSource) {
                $this->redirectWithError('funding-sources', 'Funding source not found');
                return;
            }
            
            $page = 'budget';
            $pageTitle = 'Edit Funding Source';
            $pageSubtitle = 'Update funding source details';
            $currentPage = 'budget';
            
            ob_start();
            include __DIR__ . '/../views/edit_funding_source.php';
            $pageContent = ob_get_clean();
            
            include __DIR__ . '/../views/layout.php';
        }
    }
    
    public function deleteFundingSource() {
        $id = intval($_GET['id'] ?? 0);
        
        if ($id > 0) {
            try {
                // Check if funding source exists
                $fundingSource = fetchOne("SELECT * FROM funding_sources WHERE id = ?", [$id]);
                if (!$fundingSource) {
                    $this->redirectWithError('funding-sources', 'Funding source not found');
                    return;
                }
                
                // Check for related assistance requests (through budgets table)
                $assistanceRequests = fetchOne("
                    SELECT COUNT(*) as count 
                    FROM assistance_requests ar 
                    JOIN budgets b ON ar.budget_id = b.budget_id 
                    WHERE b.funding_source_id = ?
                ", [$id]);
                
                if ($assistanceRequests && $assistanceRequests['count'] > 0) {
                    // Get the count for user-friendly message
                    $count = $assistanceRequests['count'];
                    $this->redirectWithError('funding-sources', "Cannot delete funding source. It is currently being used by {$count} assistance request(s). Please reassign or delete those requests first.");
                    return;
                }
                
                // Check if funding source has budget allocations
                $allocations = fetchOne("SELECT COUNT(*) as count FROM budgets WHERE funding_source_id = ?", [$id]);
                
                if ($allocations && $allocations['count'] > 0) {
                    $count = $allocations['count'];
                    $this->redirectWithError('funding-sources', "Cannot delete funding source. It has {$count} budget allocation(s). Please remove those allocations first.");
                    return;
                }
                
                // If we reach here, it's safe to delete
                $result = executeQuery("DELETE FROM funding_sources WHERE id = ?", [$id]);
                
                if ($result) {
                    $this->redirectWithSuccess('funding-sources', 'Funding source deleted successfully');
                } else {
                    $this->redirectWithError('funding-sources', 'Failed to delete funding source');
                }
                
            } catch (Exception $e) {
                // Log the error for debugging
                error_log("Error deleting funding source: " . $e->getMessage());
                $this->redirectWithError('funding-sources', 'An error occurred while deleting the funding source. Please try again.');
            }
        } else {
            $this->redirectWithError('funding-sources', 'Invalid funding source ID');
        }
    }
    
    /**
     * Delete funding source with cascade option
     * This method allows deleting a funding source and reassigning related requests to another funding source
     */
    public function deleteFundingSourceWithCascade() {
        $id = intval($_GET['id'] ?? 0);
        $reassignToId = intval($_POST['reassign_to'] ?? 0);
        
        if ($id > 0) {
            try {
                // Check if funding source exists
                $fundingSource = fetchOne("SELECT * FROM funding_sources WHERE id = ?", [$id]);
                if (!$fundingSource) {
                    $this->redirectWithError('funding-sources', 'Funding source not found');
                    return;
                }
                
                // If reassign_to is provided, reassign assistance requests
                if ($reassignToId > 0) {
                    // Verify the target funding source exists
                    $targetSource = fetchOne("SELECT * FROM funding_sources WHERE id = ?", [$reassignToId]);
                    if (!$targetSource) {
                        $this->redirectWithError('funding-sources', 'Target funding source for reassignment not found');
                        return;
                    }
                    
                    // Reassign assistance requests
                    $reassignResult = executeQuery(
                        "UPDATE assistance_requests SET budget_id = ? WHERE budget_id = ?", 
                        [$reassignToId, $id]
                    );
                    
                    if (!$reassignResult) {
                        $this->redirectWithError('funding-sources', 'Failed to reassign assistance requests');
                        return;
                    }
                    
                    // Get count of reassigned requests for success message
                    $reassignedCount = fetchOne(
                        "SELECT COUNT(*) as count FROM assistance_requests WHERE budget_id = ?", 
                        [$reassignToId]
                    );
                }
                
                // Delete the funding source
                $result = executeQuery("DELETE FROM funding_sources WHERE id = ?", [$id]);
                
                if ($result) {
                    $message = 'Funding source deleted successfully';
                    if ($reassignToId > 0 && isset($reassignedCount)) {
                        $message .= ". {$reassignedCount['count']} assistance request(s) reassigned to {$targetSource['name']}.";
                    }
                    $this->redirectWithSuccess('funding-sources', $message);
                } else {
                    $this->redirectWithError('funding-sources', 'Failed to delete funding source');
                }
                
            } catch (Exception $e) {
                // Log the error for debugging
                error_log("Error deleting funding source with cascade: " . $e->getMessage());
                $this->redirectWithError('funding-sources', 'An error occurred while deleting the funding source. Please try again.');
            }
        } else {
            $this->redirectWithError('funding-sources', 'Invalid funding source ID');
        }
    }
    
    /**
     * Get funding source usage statistics
     */
    public function getFundingSourceUsage($id) {
        $usage = [
            'assistance_requests' => 0,
            'budgets' => 0,
            'total_amount' => 0
        ];
        
        try {
            // Count assistance requests
            $requests = fetchOne("SELECT COUNT(*) as count, SUM(amount) as total FROM assistance_requests WHERE budget_id = ?", [$id]);
            if ($requests) {
                $usage['assistance_requests'] = $requests['count'];
                $usage['total_amount'] = $requests['total'] ?? 0;
            }
            
            // Count budget allocations
            $allocations = fetchOne("SELECT COUNT(*) as count FROM budgets WHERE funding_source_id = ?", [$id]);
            if ($allocations) {
                $usage['budgets'] = $allocations['count'];
            }
            
        } catch (Exception $e) {
            error_log("Error getting funding source usage: " . $e->getMessage());
        }
        
        return $usage;
    }
    
    private function getAllFundingSources() {
        return fetchAll("SELECT * FROM funding_sources ORDER BY name");
    }
    

    
    private function getBudgetData() {
        // Get funding sources from database
        $fundingSources = $this->getAllFundingSources();
        $fundingSourcesData = [];
        
        foreach ($fundingSources as $source) {
            $fundingSourcesData[] = [
                'name' => $source['name'],
                'budget' => $source['budget'],
                'allocated' => $source['allocated'],
                'remaining' => $source['remaining'],
                'utilization' => $source['utilization']
            ];
        }
        
        // Calculate totals
        $totalBudget = array_sum(array_column($fundingSourcesData, 'budget'));
        $totalAllocated = array_sum(array_column($fundingSourcesData, 'allocated'));
        $totalRemaining = array_sum(array_column($fundingSourcesData, 'remaining'));
        
        return [
            'total_budget' => $totalBudget,
            'allocated_budget' => $totalAllocated,
            'remaining_budget' => $totalRemaining,
            'funding_sources' => $fundingSourcesData,
            'category_allocation' => [
                'medicine' => ['name' => 'Medicine', 'allocated' => 0, 'used' => 0, 'remaining' => 0],
                'hospitalization' => ['name' => 'Hospitalization', 'allocated' => 0, 'used' => 0, 'remaining' => 0],
                'educational' => ['name' => 'Educational', 'allocated' => 0, 'used' => 0, 'remaining' => 0],
                'burial' => ['name' => 'Burial', 'allocated' => 0, 'used' => 0, 'remaining' => 0],
                'subsistence' => ['name' => 'Subsistence', 'allocated' => 0, 'used' => 0, 'remaining' => 0]
            ]
        ];
    }
    
    private function redirectWithSuccess($page, $message) {
        $_SESSION['success_message'] = $message;
        header("Location: budget.php?page=$page");
        exit;
    }
    
    private function redirectWithError($page, $message) {
        $_SESSION['error_message'] = $message;
        header("Location: budget.php?page=$page");
        exit;
    }
}
?>
