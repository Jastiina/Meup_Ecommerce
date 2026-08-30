// =============================================
// MEup - Simple JavaScript for Beginners
// =============================================

// ===== 1. TOAST NOTIFICATIONS =====
function showToast(message, type = 'success') {
    // Find the toast container
    let container = document.getElementById('toastContainer');
    
    // If container doesn't exist, create it
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    // Create toast message
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.textContent = message;
    
    // Add to container
    container.appendChild(toast);
    
    // Remove after 3 seconds
    setTimeout(function() {
        toast.remove();
    }, 3000);
}

// ===== 2. HAMBURGER MENU TOGGLE =====
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.getElementById('hamburger');
    const nav = document.getElementById('nav');
    
    if (hamburger && nav) {
        hamburger.addEventListener('click', function() {
            // Toggle the 'open' class
            nav.classList.toggle('open');
            
            // Change hamburger icon
            if (nav.classList.contains('open')) {
                hamburger.textContent = '✕';
            } else {
                hamburger.textContent = '☰';
            }
        });
    }
});

// ===== 3. AUTO-HIDE ALERTS =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all alert messages
    const alerts = document.querySelectorAll('.alert');
    
    // Hide them after 4 seconds
    for (let i = 0; i < alerts.length; i++) {
        setTimeout(function() {
            alerts[i].style.display = 'none';
        }, 4000);
    }
});

// ===== 4. CONFIRM DELETE =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all delete buttons
    const deleteButtons = document.querySelectorAll('.btn-danger, .delete-btn, .delete-link');
    
    for (let i = 0; i < deleteButtons.length; i++) {
        deleteButtons[i].addEventListener('click', function(e) {
            // Ask for confirmation
            const confirmDelete = confirm('Are you sure you want to delete this item? This action cannot be undone.');
            
            // If user cancels, prevent the action
            if (!confirmDelete) {
                e.preventDefault();
                return false;
            }
        });
    }
});

// ===== 5. SIMPLE FORM VALIDATION =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all forms
    const forms = document.querySelectorAll('form');
    
    for (let i = 0; i < forms.length; i++) {
        forms[i].addEventListener('submit', function(e) {
            // Find all required fields
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            // Check each required field
            for (let j = 0; j < requiredFields.length; j++) {
                const field = requiredFields[j];
                
                // If field is empty
                if (field.value.trim() === '') {
                    isValid = false;
                    
                    // Highlight the empty field
                    field.style.borderColor = '#e74c3c';
                    field.style.backgroundColor = '#fde8e8';
                } else {
                    // Reset field style
                    field.style.borderColor = '';
                    field.style.backgroundColor = '';
                }
            }
            
            // If not valid, prevent form submission
            if (!isValid) {
                e.preventDefault();
                showToast('Please fill in all required fields', 'error');
            }
        });
    }
});

// ===== 6. QUANTITY BUTTONS (Plus/Minus) =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all quantity inputs
    const qtyInputs = document.querySelectorAll('.qty-input');
    
    for (let i = 0; i < qtyInputs.length; i++) {
        const input = qtyInputs[i];
        
        // Find plus and minus buttons
        const parent = input.parentElement;
        const decrementBtn = parent.querySelector('.qty-decrement');
        const incrementBtn = parent.querySelector('.qty-increment');
        
        // Decrease quantity
        if (decrementBtn) {
            decrementBtn.addEventListener('click', function() {
                let value = parseInt(input.value) || 1;
                if (value > 1) {
                    input.value = value - 1;
                }
            });
        }
        
        // Increase quantity
        if (incrementBtn) {
            incrementBtn.addEventListener('click', function() {
                let value = parseInt(input.value) || 1;
                let max = parseInt(input.getAttribute('max')) || 999;
                if (value < max) {
                    input.value = value + 1;
                }
            });
        }
    }
});

// ===== 7. IMAGE PREVIEW ON UPLOAD =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all file inputs for images
    const fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    
    for (let i = 0; i < fileInputs.length; i++) {
        fileInputs[i].addEventListener('change', function() {
            // Find the preview element
            const previewId = this.getAttribute('data-preview');
            const preview = document.getElementById(previewId);
            
            // If preview exists and a file is selected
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
});

// ===== 8. SMOOTH SCROLL TO SECTION =====
document.addEventListener('DOMContentLoaded', function() {
    // Find all anchor links that start with #
    const links = document.querySelectorAll('a[href^="#"]');
    
    for (let i = 0; i < links.length; i++) {
        links[i].addEventListener('click', function(e) {
            // Get the target element
            const targetId = this.getAttribute('href');
            const target = document.querySelector(targetId);
            
            // If target exists, scroll to it
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }
});

// ===== 9. BACK TO TOP BUTTON =====
document.addEventListener('DOMContentLoaded', function() {
    const backToTop = document.getElementById('backToTop');
    
    if (backToTop) {
        // Show/hide button based on scroll position
        window.addEventListener('scroll', function() {
            if (window.scrollY > 300) {
                backToTop.style.display = 'block';
            } else {
                backToTop.style.display = 'none';
            }
        });
        
        // Scroll to top when clicked
        backToTop.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
});

// ===== 10. SEARCH FILTER =====
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const items = document.querySelectorAll('.searchable-item');
            
            for (let i = 0; i < items.length; i++) {
                const text = items[i].textContent.toLowerCase();
                
                if (text.includes(filter)) {
                    items[i].style.display = '';
                } else {
                    items[i].style.display = 'none';
                }
            }
        });
    }
});

// ===== 11. PASSWORD STRENGTH (Simple) =====
document.addEventListener('DOMContentLoaded', function() {
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    
    for (let i = 0; i < passwordInputs.length; i++) {
        passwordInputs[i].addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = this.parentElement.querySelector('.password-strength');
            
            if (strengthIndicator) {
                let strength = 'Weak';
                let color = '#e74c3c';
                
                if (password.length >= 8) {
                    strength = 'Good';
                    color = '#f39c12';
                }
                if (password.length >= 12 && /[A-Z]/.test(password) && /[0-9]/.test(password)) {
                    strength = 'Strong';
                    color = '#2ecc71';
                }
                if (password.length === 0) {
                    strength = '';
                    color = '';
                }
                
                strengthIndicator.textContent = strength;
                strengthIndicator.style.color = color;
            }
        });
    }
});

// ===== 12. CART COUNT UPDATE =====
function updateCartCount(count) {
    const cartBadges = document.querySelectorAll('.cart-count');
    
    for (let i = 0; i < cartBadges.length; i++) {
        cartBadges[i].textContent = count;
        
        if (count === 0) {
            cartBadges[i].style.display = 'none';
        } else {
            cartBadges[i].style.display = 'inline';
        }
    }
}

// ===== 13. SIMPLE ADD TO CART (AJAX) =====
function addToCart(productId, quantity) {
    quantity = quantity || 1;
    
    // Create form data
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    
    // Send request
    fetch('ajax/add_to_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            showToast('Product added to cart!', 'success');
            updateCartCount(data.cart_count);
        } else {
            showToast(data.message || 'Error adding to cart', 'error');
        }
    })
    .catch(function(error) {
        showToast('Error adding to cart', 'error');
    });
}

// ===== 14. LOGOUT CONFIRMATION =====
document.addEventListener('DOMContentLoaded', function() {
    const logoutLinks = document.querySelectorAll('.logout-link');
    
    for (let i = 0; i < logoutLinks.length; i++) {
        logoutLinks[i].addEventListener('click', function(e) {
            const confirmLogout = confirm('Are you sure you want to logout?');
            
            if (!confirmLogout) {
                e.preventDefault();
                return false;
            }
        });
    }
});

// ===== 15. DISABLE DOUBLE SUBMIT =====
document.addEventListener('DOMContentLoaded', function() {
    const submitButtons = document.querySelectorAll('button[type="submit"]');
    
    for (let i = 0; i < submitButtons.length; i++) {
        submitButtons[i].addEventListener('click', function() {
            // Disable button after click to prevent double submit
            this.disabled = true;
            this.textContent = 'Processing...';
            
            // Re-enable after 5 seconds if form doesn't submit
            setTimeout(function() {
                this.disabled = false;
                this.textContent = this.getAttribute('data-original-text') || 'Submit';
            }.bind(this), 5000);
        });
    }
});

// =============================================
// READY MESSAGE
// =============================================
console.log('✅ MEup website loaded successfully!');