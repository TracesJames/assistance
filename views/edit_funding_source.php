<?php
// Display success/error messages
if (isset($_SESSION['success_message'])) {
    echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}
?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center mb-6">
            <div class="bg-blue-100 p-3 rounded-lg mr-4">
                <i class="fas fa-edit text-blue-600 text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Edit Funding Source</h1>
                <p class="text-gray-600">Update funding source details</p>
            </div>
        </div>

                 <form action="index.php?page=edit-funding-source&id=<?php echo $fundingSource['id']; ?>" method="POST">
            <div class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($fundingSource['name']); ?>" required 
                               class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    

                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Budget Amount</label>
                    <input type="number" name="budget" value="<?php echo $fundingSource['budget']; ?>" step="0.01" min="0" required 
                           class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" 
                              class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500"><?php echo htmlspecialchars($fundingSource['description']); ?></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <select name="status" 
                            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <option value="Active" <?php echo $fundingSource['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo $fundingSource['status'] === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="Suspended" <?php echo $fundingSource['status'] === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                
                <!-- Current Statistics (Read-only) -->
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="text-sm font-medium text-gray-700 mb-3">Current Statistics</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs text-gray-500">Allocated</label>
                            <div class="text-lg font-semibold text-blue-600">₱<?php echo number_format($fundingSource['allocated'], 2); ?></div>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Remaining</label>
                            <div class="text-lg font-semibold text-green-600">₱<?php echo number_format($fundingSource['remaining'], 2); ?></div>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Utilization</label>
                            <div class="text-lg font-semibold text-purple-600"><?php echo number_format($fundingSource['utilization'], 1); ?>%</div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 pt-6 border-t">
                                         <a href="index.php?page=funding-sources" 
                        class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-700">
                         Cancel
                     </a>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-medium hover:bg-blue-700">
                        Update Funding Source
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
