<?php
require_once 'config/database.php';

class BudgetController {
    public function index() {
        $page = 'budget';
        $pageTitle = 'Budget';
        $pageSubtitle = 'Manage budget allocation and tracking';
        
        // Get budget data
        $budgetData = $this->getBudgetData();
        
        // Start output buffering
        ob_start();
        include '../views/budget.php';
        $content = ob_get_clean();
        
        // Include the layout
        include 'views/layout.php';
    }
    
    // Funding Sources CRUD Operations
    public function fundingSources() {
        $page = 'budget';
        $pageTitle = 'Funding Sources';
        $pageSubtitle = 'Manage funding sources and allocations';
        
        $fundingSources = $this->getAllFundingSources();
        
        ob_start();
        include 'views/funding_sources.php';
        $content = ob_get_clean();
        
        include 'views/layout.php';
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
            
            ob_start();
            include 'views/edit_funding_source.php';
            $content = ob_get_clean();
            
            include 'views/layout.php';
        }
    }
    
    public function deleteFundingSource() {
        $id = intval($_GET['id'] ?? 0);
        
        if ($id > 0) {
            // Check if funding source has allocations
            $allocations = fetchOne("SELECT COUNT(*) as count FROM budget_allocations WHERE funding_source_id = ?", [$id]);
            
            if ($allocations && $allocations['count'] > 0) {
                $this->redirectWithError('funding-sources', 'Cannot delete funding source with existing allocations');
                return;
            }
            
            $result = executeQuery("DELETE FROM funding_sources WHERE id = ?", [$id]);
            
            if ($result) {
                $this->redirectWithSuccess('funding-sources', 'Funding source deleted successfully');
            } else {
                $this->redirectWithError('funding-sources', 'Failed to delete funding source');
            }
        } else {
            $this->redirectWithError('funding-sources', 'Invalid funding source ID');
        }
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
        header("Location: ../views/budget.php?page=$page");
        exit;
    }
    
    private function redirectWithError($page, $message) {
        $_SESSION['error_message'] = $message;
        header("Location: ../views/budget.php?page=$page");
        exit;
    }
}
?>
