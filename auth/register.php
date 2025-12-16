<?php
session_start();

// Get errors and form data from session
$errors = $_SESSION['errors'] ?? [];
$form_data = $_SESSION['form_data'] ?? [];

// Clear session messages
unset($_SESSION['errors']);
unset($_SESSION['form_data']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STD - Register</title>
    <link rel="stylesheet" href="auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</head>
<body>
    <div class="container">
        <div class="wrapper">
            <!-- Progress Bar -->
            <div class="progress-container">
                <div class="progress-steps">
                    <div class="progress-line">
                        <div class="progress-line-fill" id="progressFill"></div>
                    </div>
                    <div class="step active" id="step1Indicator">
                        <div class="step-circle">1</div>
                        <span class="step-label">Personal Info</span>
                    </div>
                    <div class="step" id="step2Indicator">
                        <div class="step-circle">2</div>
                        <span class="step-label">Academic Info</span>
                    </div>
                </div>
            </div>

            <div class="form-header">
                <h1 id="formTitle">Create Your Account</h1>
                <p id="formSubtitle">Let's start with your basic information.</p>
            </div>
            
            <form action="register_handler.php" method="post" id="registrationForm">
                <!-- Step 1: Personal Information -->
                <div class="form-step active" id="step1">
                    <div class="form-gp">
                        <label for="flname">Full Name</label><br>
                        <input type="text" id="flname" name="flname" placeholder="John Doe" value="<?php echo htmlspecialchars($form_data['flname'] ?? ''); ?>" required><br>
                    </div>
                    
                    <div class="form-gp">
                        <label for="email">Email Address</label><br>
                        <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required><br>
                    </div>
                    
                    <div class="form-gp">
                        <label for="password">Password</label><br>
                        <input type="password" id="password" name="password" placeholder="********" required><br>
                    </div>
                    
                    <div class="form-gp">
                        <label for="confirm-password">Confirm Password</label><br>
                        <input type="password" id="confirm-password" name="confirm-password" placeholder="........" required><br>
                    </div>
                    
                    <button type="button" class="btn-next" id="nextBtn">Next Step →</button>
                </div>

                <!-- Step 2: Academic Information -->
                <div class="form-step" id="step2">
                    <div class="form-gp">
                        <label for="institution">Institution / School Name</label><br>
                        <input type="text" id="institution" name="institution" placeholder="University of Example" value="<?php echo htmlspecialchars($form_data['institution'] ?? ''); ?>" required><br>
                    </div>
                    
                    <div class="form-gp">
                        <label for="course">Course / Department</label><br>
                        <input type="text" id="course" name="course" placeholder="Computer Science" value="<?php echo htmlspecialchars($form_data['course'] ?? ''); ?>" required><br>
                    </div>
                    
                    <div class="form-gp">
                        <label for="level">Year / Level</label><br>
                        <input type="text" id="level" name="level" placeholder="300 Level" value="<?php echo htmlspecialchars($form_data['level'] ?? ''); ?>" required><br>
                    </div>
                    
                    <div class="btn-container has-back">
                        <button type="button" class="btn-back visible" id="backBtn">← Back</button>
                        <input type="submit" id="submit-btn" value="Create Account">
                    </div>
                </div>
                
                <div class="form-cta">
                    <span>Already have an account?</span>
                    <a href="login.php">Log In</a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const step1 = document.getElementById('step1');
            const step2 = document.getElementById('step2');
            const nextBtn = document.getElementById('nextBtn');
            const backBtn = document.getElementById('backBtn');
            const progressFill = document.getElementById('progressFill');
            const formTitle = document.getElementById('formTitle');
            const formSubtitle = document.getElementById('formSubtitle');
            const step1Indicator = document.getElementById('step1Indicator');
            const step2Indicator = document.getElementById('step2Indicator');
            
            // Next button - validate step 1 fields
            nextBtn.addEventListener('click', function() {
                const flname = document.getElementById('flname').value.trim();
                const email = document.getElementById('email').value.trim();
                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm-password').value;
                
                // Basic validation
                if (!flname) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Please enter your full name',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                    return;
                }
                
                if (!email || !validateEmail(email)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Please enter a valid email address',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                    return;
                }
                
                if (!password) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Please enter a password',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                    return;
                }
                
                if (password.length < 8) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Password must be at least 8 characters',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                    return;
                }
                
                if (password !== confirmPassword) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Error',
                        text: 'Passwords do not match',
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8',
                        confirmButtonText: 'Okay'
                    });
                    return;
                }
                
                // Move to step 2
                step1.classList.remove('active');
                step2.classList.add('active');
                
                // Update progress
                progressFill.style.width = '50%';
                step1Indicator.classList.remove('active');
                step1Indicator.classList.add('completed');
                step2Indicator.classList.add('active');
                
                // Update header
                formTitle.textContent = 'Academic Information';
                formSubtitle.textContent = 'Help us connect you with the right communities.';
                
                // Scroll to top
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
            
            // Back button
            backBtn.addEventListener('click', function() {
                step2.classList.remove('active');
                step1.classList.add('active');
                
                // Update progress
                progressFill.style.width = '0%';
                step1Indicator.classList.add('active');
                step1Indicator.classList.remove('completed');
                step2Indicator.classList.remove('active');
                
                // Update header
                formTitle.textContent = 'Create Your Account';
                formSubtitle.textContent = "Let's start with your basic information.";
                
                // Scroll to top
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
            
            // Email validation helper
            function validateEmail(email) {
                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            }
            
            // Show errors if any
            <?php if (!empty($errors)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Failed',
                    html: '<?php echo implode("<br>", array_map('htmlspecialchars', $errors)); ?>',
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