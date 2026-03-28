<?php
$pageTitle = 'Register - Land Verification System';
$bodyClass = 'auth-page register-page';

$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

include __DIR__ . '/includes/header.php';
?>

<main class="auth-wrapper">
    <section class="auth-shell" aria-label="Register Page Layout">
        <div class="auth-left register-left">
            <a class="auth-brand" href="index.php">
                <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
                <span>LandVerify</span>
            </a>

            <div class="auth-left-content">
                <h1>Create Your Account</h1>
                <p>Sign up to verify land documents with confidence and ease.</p>
            </div>

            <div class="auth-visual" aria-hidden="true">
                <span class="shape shape-one"></span>
                <span class="shape shape-two"></span>

                <div class="visual-panel">
                    <div class="visual-row">
                        <span class="visual-icon"><i class="fa-regular fa-file-lines"></i></span>
                        <div>
                            <strong>Verification Ready</strong>
                            <small>Upload and review with confidence</small>
                        </div>
                    </div>

                    <div class="visual-mini house-mini">
                        <i class="fa-solid fa-house"></i>
                        <span>Property Profile</span>
                    </div>

                    <div class="visual-mini badge-mini">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Secure Access</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <article class="register-card">
                <h2>Get Started</h2>

                <?php if ($successMessage !== ''): ?>
                    <p style="background:#dcfce7;color:#166534;border:1px solid #86efac;padding:10px;border-radius:10px;margin-bottom:12px;font-size:0.9rem;">
                        <?php echo $successMessage; ?>
                    </p>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <p style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:10px;border-radius:10px;margin-bottom:12px;font-size:0.9rem;">
                        <?php echo $errorMessage; ?>
                    </p>
                <?php endif; ?>

                <form action="actions/register_action.php" method="post">
                    <div class="input-group">
                        <label for="full_name">Full Name</label>
                        <div class="input-wrap">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrap">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="phone">Phone Number</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-phone"></i>
                            <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Create your password" required>
                            <button class="eye-btn" type="button" aria-label="Toggle password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                            <button class="eye-btn" type="button" aria-label="Toggle confirm password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <p class="agreement-text">
                        By signing up, you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
                    </p>

                    <button class="btn auth-signup-btn" type="submit">Sign Up</button>
                </form>

                <p class="signup-text">
                    Already have an account? <a href="login.php">Login</a>
                </p>
            </article>
        </div>
    </section>
</main>

</body>
</html>
