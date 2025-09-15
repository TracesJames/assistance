<?php
// Funding Sources Management View
$pageTitle = 'Funding Sources';
$currentPage = 'budget';
?>

<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Funding Sources</h1>
        <p class="text-slate-600">Manage funding sources and their allocations</p>
    </div>

    <!-- Add New Funding Source Button -->
    <div class="mb-6">
        <button id="add-funding-source" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>Add New Funding Source
        </button>
    </div>

    <!-- Funding Sources Table -->
    <div class="card">
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Name</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Budget</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Allocated</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Remaining</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Utilization</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Status</th>
                            <th class="text-left py-3 px-4 font-semibold text-slate-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="funding-sources-table">
                        <!-- Data will be loaded via JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Funding Source Modal -->
<div id="funding-source-modal" class="modal">
    <div class="modal-content max-w-md">
        <div class="modal-header">
            <h3 id="modal-title" class="text-lg font-semibold text-slate-800">Add Funding Source</h3>
            <button id="close-modal" class="text-slate-400 hover:text-slate-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <form id="funding-source-form">
                <input type="hidden" id="funding-source-id" name="id">
                
                <div class="mb-4">
                    <label for="funding-source-name" class="block text-sm font-medium text-slate-700 mb-2">Name</label>
                    <input type="text" id="funding-source-name" name="name" required
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label for="funding-source-budget" class="block text-sm font-medium text-slate-700 mb-2">Budget</label>
                    <input type="number" id="funding-source-budget" name="budget" step="0.01" required
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div class="mb-4">
                    <label for="funding-source-description" class="block text-sm font-medium text-slate-700 mb-2">Description</label>
                    <textarea id="funding-source-description" name="description" rows="3"
                              class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                
                <div class="mb-4">
                    <label for="funding-source-status" class="block text-sm font-medium text-slate-700 mb-2">Status</label>
                    <select id="funding-source-status" name="status"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                        <option value="Suspended">Suspended</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" id="cancel-modal" class="px-4 py-2 text-slate-600 hover:text-slate-800">Cancel</button>
            <button type="submit" form="funding-source-form" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Save</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    loadFundingSources();
    
    // Modal controls
    const modal = document.getElementById('funding-source-modal');
    const addBtn = document.getElementById('add-funding-source');
    const closeBtn = document.getElementById('close-modal');
    const cancelBtn = document.getElementById('cancel-modal');
    const form = document.getElementById('funding-source-form');
    
    addBtn.addEventListener('click', () => openModal());
    closeBtn.addEventListener('click', () => closeModal());
    cancelBtn.addEventListener('click', () => closeModal());
    
    form.addEventListener('submit', handleFormSubmit);
    
    function openModal(id = null) {
        if (id) {
            // Edit mode
            document.getElementById('modal-title').textContent = 'Edit Funding Source';
            // Load existing data
        } else {
            // Add mode
            document.getElementById('modal-title').textContent = 'Add Funding Source';
            form.reset();
            document.getElementById('funding-source-id').value = '';
        }
        modal.classList.add('show');
    }
    
    function closeModal() {
        modal.classList.remove('show');
    }
    
    function handleFormSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        const data = Object.fromEntries(formData);
        
        if (data.id) {
            updateFundingSource(data);
        } else {
            createFundingSource(data);
        }
    }
    
    function loadFundingSources() {
        fetch('api/assistance_api.php?action=funding_sources')
            .then(response => response.json())
            .then(result => {
                if (result.status === 200) {
                    displayFundingSources(result.data);
                } else {
                    console.error('Error loading funding sources:', result.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
    }
    
    function displayFundingSources(sources) {
        const tbody = document.getElementById('funding-sources-table');
        tbody.innerHTML = '';
        
        sources.forEach(source => {
            const row = document.createElement('tr');
            row.className = 'border-b border-slate-100 hover:bg-slate-50';
            
            const utilization = source.budget > 0 ? ((source.allocated / source.budget) * 100).toFixed(1) : 0;
            const remaining = source.budget - source.allocated;
            
            row.innerHTML = `
                <td class="py-3 px-4">${source.name}</td>
                <td class="py-3 px-4">₱${parseFloat(source.budget).toLocaleString()}</td>
                <td class="py-3 px-4">₱${parseFloat(source.allocated).toLocaleString()}</td>
                <td class="py-3 px-4">₱${parseFloat(remaining).toLocaleString()}</td>
                <td class="py-3 px-4">${utilization}%</td>
                <td class="py-3 px-4">
                    <span class="px-2 py-1 rounded-full text-xs font-medium ${source.status === 'Active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}">
                        ${source.status}
                    </span>
                </td>
                <td class="py-3 px-4">
                    <button onclick="editFundingSource(${source.id})" class="text-blue-600 hover:text-blue-800 mr-2">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button onclick="deleteFundingSource(${source.id})" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            
            tbody.appendChild(row);
        });
    }
    
    function createFundingSource(data) {
        fetch('api/assistance_api.php?action=create_funding_source', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.status === 201) {
                closeModal();
                loadFundingSources();
                showNotification('Funding source created successfully', 'success');
            } else {
                showNotification(result.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error creating funding source', 'error');
        });
    }
    
    function updateFundingSource(data) {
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
                closeModal();
                loadFundingSources();
                showNotification('Funding source updated successfully', 'success');
            } else {
                showNotification(result.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error updating funding source', 'error');
        });
    }
    
    function editFundingSource(id) {
        // Load funding source data and open modal
        fetch(`api/assistance_api.php?action=funding_sources`)
            .then(response => response.json())
            .then(result => {
                if (result.status === 200) {
                    const source = result.data.find(s => s.id == id);
                    if (source) {
                        document.getElementById('funding-source-id').value = source.id;
                        document.getElementById('funding-source-name').value = source.name;
                        document.getElementById('funding-source-budget').value = source.budget;
                        document.getElementById('funding-source-description').value = source.description || '';
                        document.getElementById('funding-source-status').value = source.status;
                        openModal(id);
                    }
                }
            });
    }
    
    function deleteFundingSource(id) {
        if (confirm('Are you sure you want to delete this funding source?')) {
            fetch(`api/budget_api.php?action=delete_funding_source`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({id: id})
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    loadFundingSources();
                    showNotification(result.message, 'success');
                } else {
                    // Check if it's a dependency error
                    if (result.has_dependencies) {
                        showDependencyError(result, id);
                    } else {
                        showNotification(result.message, 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error deleting funding source', 'error');
            });
        }
    }
    
    function showDependencyError(result, id) {
        // Create a more detailed error dialog
        const message = result.message + '\n\nWould you like to:\n1. Reassign the related requests to another funding source?\n2. Cancel the deletion?';
        
        if (confirm(message)) {
            showReassignmentDialog(id, result.dependency_count);
        }
    }
    
    function showReassignmentDialog(id, dependencyCount) {
        // Get available funding sources for reassignment
        fetch('api/budget_api.php?action=funding_sources')
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const availableSources = result.data.filter(source => source.id != id);
                    
                    if (availableSources.length === 0) {
                        showNotification('No other funding sources available for reassignment', 'error');
                        return;
                    }
                    
                    // Create reassignment options
                    let options = 'Select a funding source to reassign the ' + dependencyCount + ' request(s) to:\n\n';
                    availableSources.forEach((source, index) => {
                        options += `${index + 1}. ${source.name}\n`;
                    });
                    
                    const choice = prompt(options + '\nEnter the number of your choice:');
                    const choiceIndex = parseInt(choice) - 1;
                    
                    if (choiceIndex >= 0 && choiceIndex < availableSources.length) {
                        const targetSource = availableSources[choiceIndex];
                        deleteWithReassignment(id, targetSource.id);
                    }
                } else {
                    showNotification('Error loading funding sources for reassignment', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading funding sources', 'error');
            });
    }
    
    function deleteWithReassignment(id, reassignToId) {
        fetch('api/budget_api.php?action=delete_funding_source_with_cascade', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                reassign_to: reassignToId
            })
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                loadFundingSources();
                showNotification(result.message, 'success');
            } else {
                showNotification(result.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error deleting funding source with reassignment', 'error');
        });
    }
    
    function showNotification(message, type) {
        // Simple notification - you can enhance this
        alert(message);
    }
});
</script>
