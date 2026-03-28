<?php
$pageTitle = 'Login - Land Verification System';
$bodyClass = 'auth-page';

$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';

include __DIR__ . '/includes/header.php';
?>

<main class="auth-wrapper">
    <section class="auth-shell" aria-label="Login Page Layout">
        <div class="auth-left">
            <a class="auth-brand" href="index.php">
                <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
                <span>LandVerify</span>
            </a>

            <div class="auth-left-content">
                <h1>Secure Access to<br>Land Verification</h1>
                <p>Verify land documents with confidence and ease.</p>
            </div>

            <div class="auth-visual" aria-hidden="true">
                <span class="shape shape-one"></span>
                <span class="shape shape-two"></span>

                <div class="visual-panel">
                    <div class="visual-row">
                        <span class="visual-icon"><i class="fa-regular fa-file-lines"></i></span>
                        <div>
                            <strong>Document Check</strong>
                            <small>Ownership details validated</small>
                        </div>
                    </div>

                    <div class="visual-mini house-mini">
                        <i class="fa-solid fa-house"></i>
                        <span>Property Data</span>
                    </div>

                    <div class="visual-mini badge-mini">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Verified</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <article class="login-card">
                <h2>Welcome Back</h2>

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

                <form action="actions/login_action.php" method="post">
                    <div class="input-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrap">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="Email Address" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Password" required>
                            <button class="eye-btn" type="button" aria-label="Toggle password visibility">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-meta">
                        <label class="remember">
                            <input type="checkbox" name="remember_me">
                            <span>Remember me</span>
                        </label>
                        <a href="#">Forgot Password?</a>
                    </div>

                    <button class="btn auth-login-btn" type="submit">Login</button>
                </form>

                <p class="signup-text">
                    Don&rsquo;t have an account? <a href="register.php">Sign Up</a>
                </p>
            </article>
        </div>
    </section>
</main>

</body>
</html>
