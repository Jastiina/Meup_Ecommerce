// =============================================
// MEup Admin - Simple JavaScript for Beginners
// =============================================

// ===== 1. TOGGLE FORM VISIBILITY =====
function toggleForm(formId) {
    const form = document.getElementById(formId);
    
    if (form) {
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
}

// ===== 2. SHOW/HIDE MODAL =====
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// ===== 3. CONFIRM ACTION =====
function confirmAction(message) {
    return confirm(message);
}

// =============================================
// DOCUMENT READY
// =============================================
document.addEventListener('DOMContentLoaded', function() {
    
    // ===== 1. SELECT ALL CHECKBOXES =====
    const selectAll = document.getElementById('selectAll');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.bulk-checkbox');
            
            for (let i = 0; i < checkboxes.length; i++) {
                checkboxes[i].checked = this.checked;
            }
        });
    }
    
    // ===== 2. BULK ACTION =====
    const bulkAction = document.getElementById('bulkAction');
    
    if (bulkAction) {
        bulkAction.addEventListener('change', function() {
            const action = this.value;
            
            if (action) {
                const selected = document.querySelectorAll('.bulk-checkbox:checked');
                
                if (selected.length === 0) {
                    showToast('Please select at least one item', 'warning');
                    this.value = '';
                    return;
                }
                
                if (confirm('Are you sure you want to ' + action + ' ' + selected.length + ' item(s)?')) {
                    const form = document.getElementById('bulkActionForm');
                    if (form) {
                        form.submit();
                    }
                }
                
                this.value = '';
            }
        });
    }
    
    // ===== 3. SEARCH FILTER =====
    const searchInput = document.getElementById('adminSearch');
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('.searchable-row');
            let visibleCount = 0;
            
            for (let i = 0; i < rows.length; i++) {
                const text = rows[i].textContent.toLowerCase();
                
                if (text.includes(filter)) {
                    rows[i].style.display = '';
                    visibleCount++;
                } else {
                    rows[i].style.display = 'none';
                }
            }
            
            // Show/hide no results message
            const noResults = document.getElementById('noResults');
            if (noResults) {
                if (visibleCount === 0) {
                    noResults.style.display = 'block';
                } else {
                    noResults.style.display = 'none';
                }
            }
        });
    }
    
    // ===== 4. IMAGE PREVIEW =====
    const fileInputs = document.querySelectorAll('.image-upload');
    
    for (let i = 0; i < fileInputs.length; i++) {
        fileInputs[i].addEventListener('change', function() {
            const previewId = this.getAttribute('data-preview');
            const preview = document.getElementById(previewId);
            
            if (preview && this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
    
    // ===== 5. AUTO-HIDE ALERTS =====
    const alerts = document.querySelectorAll('.alert');
    
    for (let i = 0; i < alerts.length; i++) {
        setTimeout(function() {
            alerts[i].style.display = 'none';
        }, 4000);
    }
    
    // ===== 6. CONFIRM DELETE =====
    const deleteButtons = document.querySelectorAll('.btn-danger, .delete-btn, .delete-link');
    
    for (let i = 0; i < deleteButtons.length; i++) {
        deleteButtons[i].addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        });
    }
    
    // ===== 7. FORM VALIDATION =====
    const adminForms = document.querySelectorAll('.admin-form');
    
    for (let i = 0; i < adminForms.length; i++) {
        adminForms[i].addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            for (let j = 0; j < requiredFields.length; j++) {
                const field = requiredFields[j];
                
                if (field.value.trim() === '') {
                    isValid = false;
                    field.style.borderColor = '#e74c3c';
                    field.style.backgroundColor = '#fde8e8';
                } else {
                    field.style.borderColor = '';
                    field.style.backgroundColor = '';
                }
            }
            
            if (!isValid) {
                e.preventDefault();
                showToast('Please fill in all required fields', 'error');
            }
        });
    }
    
    // ===== 8. CLOSE MODAL ON OVERLAY CLICK =====
    const modals = document.querySelectorAll('.admin-modal');
    
    for (let i = 0; i < modals.length; i++) {
        modals[i].addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    }
    
    // ===== 9. KEYBOARD SHORTCUTS =====
    document.addEventListener('keydown', function(e) {
        // Escape key closes modals
        if (e.key === 'Escape') {
            const activeModals = document.querySelectorAll('.admin-modal[style*="display: flex"]');
            
            for (let i = 0; i < activeModals.length; i++) {
                activeModals[i].style.display = 'none';
                document.body.style.overflow = '';
            }
        }
    });
    
    // ===== 10. TOGGLE SWITCH =====
    const toggleSwitches = document.querySelectorAll('.toggle-switch input');
    
    for (let i = 0; i < toggleSwitches.length; i++) {
        toggleSwitches[i].addEventListener('change', function() {
            const target = this.getAttribute('data-target');
            const id = this.getAttribute('data-id');
            const checked = this.checked;
            
            // If there's a target function, call it
            if (target && id && typeof window[target] === 'function') {
                window[target](id, checked);
            }
        });
    }
});

// ===== 11. ORDER STATUS UPDATE =====
function updateOrderStatus(orderId, status) {
    if (!confirm('Change order #' + orderId + ' status to "' + status + '"?')) {
        return;
    }
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const orderInput = document.createElement('input');
    orderInput.type = 'hidden';
    orderInput.name = 'order_id';
    orderInput.value = orderId;
    form.appendChild(orderInput);
    
    const statusInput = document.createElement('input');
    statusInput.type = 'hidden';
    statusInput.name = 'status';
    statusInput.value = status;
    form.appendChild(statusInput);
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'update_status';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

// ===== 12. TOGGLE FEATURED =====
function toggleFeatured(productId, featured) {
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';
    
    const productInput = document.createElement('input');
    productInput.type = 'hidden';
    productInput.name = 'product_id';
    productInput.value = productId;
    form.appendChild(productInput);
    
    const featuredInput = document.createElement('input');
    featuredInput.type = 'hidden';
    featuredInput.name = 'featured';
    featuredInput.value = featured ? 1 : 0;
    form.appendChild(featuredInput);
    
    document.body.appendChild(form);
    form.submit();
}

// ===== 13. EXPORT DATA =====
function exportData(type) {
    const table = document.querySelector('.admin-table, table');
    
    if (!table) {
        showToast('No data to export', 'error');
        return;
    }
    
    let csv = '';
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const cols = rows[i].querySelectorAll('td, th');
        const rowData = [];
        
        for (let j = 0; j < cols.length; j++) {
            let text = cols[j].textContent.trim();
            text = text.replace(/\s+/g, ' ');
            
            if (text.includes(',')) {
                text = '"' + text + '"';
            }
            
            rowData.push(text);
        }
        
        csv += rowData.join(',') + '\n';
    }
    
    // Download CSV
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'export_' + type + '_' + new Date().toISOString().slice(0,10) + '.csv';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    
    showToast('Data exported successfully!', 'success');
}

// ===== 14. PRINT TABLE =====
function printTable() {
    const table = document.querySelector('.admin-table, table');
    
    if (!table) {
        showToast('No table to print', 'error');
        return;
    }
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<style>');
    printWindow.document.write('body { font-family: Arial; padding: 20px; }');
    printWindow.document.write('table { width: 100%; border-collapse: collapse; }');
    printWindow.document.write('th, td { padding: 8px 12px; border: 1px solid #ddd; text-align: left; }');
    printWindow.document.write('th { background: #f5ede6; }');
    printWindow.document.write('.no-print { display: none; }');
    printWindow.document.write('</style></head><body>');
    printWindow.document.write('<h2>' + document.title + '</h2>');
    printWindow.document.write(table.outerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    
    printWindow.onload = function() {
        printWindow.print();
    };
}

// ===== 15. DELETE ITEM =====
function deleteItem(url, itemId, itemName) {
    itemName = itemName || 'this item';
    
    if (!confirm('Are you sure you want to delete ' + itemName + '?')) {
        return;
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    
    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'id';
    idInput.value = itemId;
    form.appendChild(idInput);
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'delete';
    actionInput.value = '1';
    form.appendChild(actionInput);
    
    document.body.appendChild(form);
    form.submit();
}

// =============================================
// READY MESSAGE
// =============================================
console.log('✅ MEup Admin panel loaded successfully!');