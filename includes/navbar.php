<?php
$baseUrl = '/land-verification-system';
?>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?php echo $baseUrl; ?>/index.php">
            <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
            <span class="brand-text">LandVerify</span>
        </a>

        <nav class="main-nav" aria-label="Primary Navigation">
            <a href="<?php echo $baseUrl; ?>/index.php">Home</a>
            <a href="<?php echo $baseUrl; ?>/index.php#about">About</a>
            <a href="<?php echo $baseUrl; ?>/index.php#how-it-works">How It Works</a>
        </nav>

        <div class="nav-actions">
            <a class="btn btn-outline" href="<?php echo $baseUrl; ?>/login.php">Login</a>
            <a class="btn btn-primary" href="<?php echo $baseUrl; ?>/register.php">Register</a>
        </div>
    </div>
</header>