<?php
// index.php - Login page
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        try {
            $conn = getConnection();
$stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Invalid email or password';
            }
        } catch (PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Entry Test System Login">
    <title>Login - Entry Test System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header class="header">
            <h1>Entry Test System</h1>
        </header>
        
        <main>
            <div class="card" style="max-width: 400px; margin: 3rem auto;">
                <h2>Login</h2>
                
                <?php if ($error): ?>
                    <div class="alert alert-error" role="alert" aria-live="polite">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="loginForm" novalidate>
                    <div class="form-group">
                        <label for="email">Email Address:</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control" 
                            required 
                            aria-describedby="emailHelp"
                            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        >
                        <small id="emailHelp" class="form-text">Use your @nu.edu.pk email address</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            required
                            aria-describedby="passwordHelp"
                        >
                        <small id="passwordHelp" class="form-text">Enter your password</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        Login
                    </button>
                </form>
                
                <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                    <h3 style="margin-bottom: 0.5rem; font-size: 1rem;">Demo Accounts:</h3>
                    <p style="margin: 0.25rem 0; font-size: 0.9rem;"><strong>Instructor:</strong> instructor@nu.edu.pk</p>
                    <p style="margin: 0.25rem 0; font-size: 0.9rem;"><strong>Student:</strong> student@nu.edu.pk</p>
                    <p style="margin: 0.25rem 0; font-size: 0.9rem;"><strong>Password for both:</strong> password123</p>
                </div>
            </div>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Store login attempt in localStorage
            const loginForm = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            
            // Load saved email from localStorage
            const savedEmail = localStorage.getItem('lastLoginEmail');
            if (savedEmail && !emailInput.value) {
                emailInput.value = savedEmail;
            }
            
            // Form validation and localStorage handling
            loginForm.addEventListener('submit', function(e) {
                const email = emailInput.value.trim();
                const password = passwordInput.value.trim();
                
                // Basic client-side validation
                if (!email || !password) {
                    e.preventDefault();
                    showAlert('Please fill in all fields', 'error');
                    return;
                }
                
                // Validate email format
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    e.preventDefault();
                    showAlert('Please enter a valid email address', 'error');
                    return;
                }
                
                // Check if it's a nu.edu.pk email
                if (!email.endsWith('@nu.edu.pk')) {
                    e.preventDefault();
                    showAlert('Please use your @nu.edu.pk email address', 'error');
                    return;
                }
                
                // Save email to localStorage
                localStorage.setItem('lastLoginEmail', email);
                
                // Store login attempt timestamp
                localStorage.setItem('loginAttempt', Date.now().toString());
            });
            
            // Function to show alerts
            function showAlert(message, type) {
                const existingAlert = document.querySelector('.alert');
                if (existingAlert) {
                    existingAlert.remove();
                }
                
                const alert = document.createElement('div');
                alert.className = `alert alert-${type}`;
                alert.setAttribute('role', 'alert');
                alert.setAttribute('aria-live', 'polite');
                alert.textContent = message;
                
                const form = document.getElementById('loginForm');
                form.parentNode.insertBefore(alert, form);
                
                // Auto-remove alert after 5 seconds
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 5000);
            }
            
            // Add ARIA labels and enhanced accessibility
            emailInput.setAttribute('aria-label', 'Enter your email address');
            passwordInput.setAttribute('aria-label', 'Enter your password');
            
            // Real-time email validation
            emailInput.addEventListener('blur', function() {
                const email = this.value.trim();
                if (email && !email.endsWith('@nu.edu.pk')) {
                    this.setCustomValidity('Please use your @nu.edu.pk email address');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Password strength indicator (basic)
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                if (password.length > 0 && password.length < 6) {
                    this.setCustomValidity('Password should be at least 6 characters long');
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Save form data to localStorage on input (for form recovery)
            const inputs = [emailInput, passwordInput];
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    if (this.type !== 'password') { // Don't save passwords
                        localStorage.setItem(`form_${this.name}`, this.value);
                    }
                });
            });
            
            // Load form data from localStorage (except password)
            emailInput.value = localStorage.getItem('form_email') || emailInput.value;
        });
    </script>
</body>
</html>