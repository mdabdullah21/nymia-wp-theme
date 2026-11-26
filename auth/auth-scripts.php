<?php
/**
 * ========================================
 * NYMIA THEME - AUTHENTICATION SCRIPTS
 * ========================================
 * JavaScript for authentication pages
 * Handles: Tab switching, form validation
 * 
 * @package Nymia
 * @version 1.0
 */

// SECURITY: Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}
?>

<script>
/**
 * SWITCH TAB FUNCTION
 * -------------------
 * Switches between login and signup tabs
 * Handles tab content visibility and active states
 */
function switchTab(tab) {
    // Hide all tab contents
    document.querySelectorAll('.nymia-tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Remove active class from all tabs
    document.querySelectorAll('.nymia-tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Show selected tab content
    const targetContent = document.getElementById(tab + '-form');
    if (targetContent) {
        targetContent.classList.add('active');
    }
    
    // Add active class to clicked tab
    if (event && event.target) {
        event.target.classList.add('active');
    }
} // END: switchTab()

// ========================================
// FORM VALIDATION
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.getElementById('registerform');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const password = document.getElementById('reg_password').value;
            const confirmPassword = document.getElementById('reg_confirm_password').value;
            
            // Check if password exists
            if (!password || password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
        });
    }

    // Password strength meter
    const passwordInput = document.getElementById('reg_password');
    const strengthBar = document.getElementById('passwordStrengthFill');
    if (passwordInput && strengthBar) {
        passwordInput.addEventListener('input', function() {
            const val = passwordInput.value;
            let score = 0;
            if (val.length >= 6) score += 25;
            if (/[A-Z]/.test(val)) score += 25;
            if (/[0-9]/.test(val)) score += 25;
            if (/[^A-Za-z0-9]/.test(val)) score += 25;
            strengthBar.style.width = score + '%';
            if (score < 50) {
                strengthBar.style.background = '#dc3545';
            } else if (score < 75) {
                strengthBar.style.background = '#fd7e14';
            } else {
                strengthBar.style.background = '#28a745';
            }
        });
    }

    // Show/hide password toggles helper function
    function setupPasswordToggle(buttonId, inputId) {
        const button = document.getElementById(buttonId);
        const input = document.getElementById(inputId);
        if (!button || !input) return;
        
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');
            const showSvg = button.querySelector('.eye-show');
            const hideSvg = button.querySelector('.eye-hide');
            if (showSvg && hideSvg) {
                showSvg.style.display = isPassword ? 'none' : 'block';
                hideSvg.style.display = isPassword ? 'block' : 'none';
            }
            button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    }

    setupPasswordToggle('toggleLoginPassword', 'user_pass');
    setupPasswordToggle('togglePassword', 'reg_password');
    setupPasswordToggle('toggleConfirmPassword', 'reg_confirm_password');
});
</script>

