<?php
session_start();

// Get messages from session
$errors = $_SESSION['errors'] ?? [];
$success = $_SESSION['success_message'] ?? '';
$form_data = $_SESSION['form_data'] ?? [];

// Clear session messages
unset($_SESSION['errors']);
unset($_SESSION['success_message']);
unset($_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STD - Login</title>
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="container">
        <div class="wrapper">
            <div class="form-header">
                <h1>Welcome Back</h1>
                <p>Log in to continue your learning Journey.</p>
            </div>
            
            <form action="login_handler.php" method="post">
                <div class="form-gp">
                    <label for="email">Email Address</label><br>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required><br>
                </div>
                
                <div class="form-gp">
                    <div class="gp">
                        <label for="password">Password</label><br>
                        <a href="#">Forgot Password?</a>
                    </div>
                    <input type="password" id="password" name="password" placeholder="........" required><br>
                </div>
                
                <input type="submit" id="submit-btn" value="Log In">
                
                <div class="form-cta">
                    <span>Don't have an account?</span>
                    <a href="register.php">Sign Up</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($errors)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Login Failed',
                    html: '<?php echo implode("<br>", array_map('htmlspecialchars', $errors)); ?>',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8',
                    confirmButtonText: 'Okay'
                });
            <?php endif; ?>
            
            
            <?php if ($success): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Registration Successful!',
                    text: '<?php echo htmlspecialchars($success); ?>',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8',
                    confirmButtonText: 'Okay'
                });
            <?php endif; ?>
        });
    </script>
</body>
</html>