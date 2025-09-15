<?php
// Edit Funding Source View
$pageTitle = 'Edit Funding Source';
$currentPage = 'budget';
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Edit Funding Source</h1>
        <p class="text-slate-600">Update funding source details</p>
    </div>

    <div class="card">
        <div class="p-6">
            <form id="edit-funding-source-form">
                <input type="hidden" id="funding-source-id" name="id" value="<?= $_GET['id'] ?? '' ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="funding-source-name" class="block text-sm font-medium text-slate-700 mb-2">Name *</label>
                        <input type="text" id="funding-source-name" name="name" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label for="funding-source-budget" class="block text-sm font-medium text-slate-700 mb-2">Budget *</label>
                        <input type="number" id="funding-source-budget" name="budget" step="0.01" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                
                <div class="mt-6">
                    <label for="funding-source-description" class="block text-sm font-medium text-slate-700 mb-2">Description</label>
                    <textarea id="funding-source-description" name="description" rows="4"
                              class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                
                <div class="mt-6">
                    <label for="funding-source-status" class="block text-sm font-medium text-slate-700 mb-2">Status</label>
                    <select id="funding-source-status" name="status"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </div>
                
                <div class="mt-8 flex justify-end space-x-4">
                    <a href="budget.php?page=funding-sources" class="px-6 py-2 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        Update Funding Source
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('edit-funding-source-form');
    const id = document.getElementById('funding-source-id').value;
    
    if (id) {
        loadFundingSource(id);
    }
    
    form.addEventListener('submit', handleFormSubmit);
    
    function loadFundingSource(id) {
        fetch('api/assistance_api.php?action=funding_sources')
            .then(response => response.json())
            .then(result => {
                if (result.status === 200) {
                    const source = result.data.find(s => s.id == id);
                    if (source) {
                        document.getElementById('funding-source-name').value = source.name;
                        document.getElementById('funding-source-budget').value = source.budget;
                        document.getElementById('funding-source-description').value = source.description || '';
                        document.getElementById('funding-source-status').value = source.status;
                    }
                }
            })
            .catch(error => {
                console.error('Error loading funding source:', error);
            });
    }
    
    function handleFormSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);
        
        fetch('api/assistance_api.php?action=update_funding_source', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.status === 200) {
                showNotification('Funding source updated successfully', 'success');
                setTimeout(() => {
                    window.location.href = 'budget.php?page=funding-sources';
                }, 1500);
            } else {
                showNotification(result.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error updating funding source', 'error');
        });
    }
    
    function showNotification(message, type) {
        // Simple notification - you can enhance this
        alert(message);
    }
});
</script>
