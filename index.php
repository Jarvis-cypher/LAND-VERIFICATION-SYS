<?php
$pageTitle = 'LandVerify - Verify Land Before You Pay';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<main>
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="hero-content">
                <p class="hero-badge">Pre-Purchase Land Verification System</p>
                <h1>Verify Land Before You Pay</h1>
                <p>
                    Reduce property fraud before payment. Submit land documents, seller details,
                    and property information for trusted review and receive verification feedback
                    before making your purchase decision.
                </p>
                <div class="hero-actions">
                    <a href="register.php" class="btn btn-primary">Start Verification</a>
                    <a href="#about" class="btn btn-soft">Learn More</a>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="visual-blob blob-one"></div>
                <div class="visual-blob blob-two"></div>

                <div class="visual-card main-card">
                    <div class="card-top">
                        <span class="card-icon"><i class="fa-regular fa-file-lines"></i></span>
                        <div>
                            <h3>Document Review</h3>
                            <p>Land title and ownership checks</p>
                        </div>
                    </div>
                    <div class="check-list">
                        <div><i class="fa-solid fa-circle-check"></i> Seller identity submitted</div>
                        <div><i class="fa-solid fa-circle-check"></i> Property details recorded</div>
                        <div><i class="fa-solid fa-circle-check"></i> Verification in progress</div>
                    </div>
                </div>

                <div class="visual-card mini-card house-card">
                    <i class="fa-solid fa-house"></i>
                    <span>Property Info</span>
                </div>

                <div class="visual-card mini-card secure-card">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Secure Checking</span>
                </div>
            </div>
        </div>

        <div class="container trust-strip">
            <div class="trust-item"><i class="fa-regular fa-folder-open"></i> Document Review</div>
            <div class="trust-item"><i class="fa-regular fa-id-card"></i> Seller Information Check</div>
            <div class="trust-item"><i class="fa-solid fa-lock"></i> Secure Decision Support</div>
        </div>
    </section>

    <section class="info-section" id="about">
        <div class="container info-grid">
            <div>
                <h2>Why Land Verification Matters</h2>
                <ul class="risk-list">
                    <li><i class="fa-solid fa-circle-exclamation"></i> Fake ownership claims</li>
                    <li><i class="fa-solid fa-circle-exclamation"></i> Missing or forged documents</li>
                    <li><i class="fa-solid fa-circle-exclamation"></i> Risky purchases due to a lack of proper checking</li>
                </ul>
            </div>

            <article class="solution-card">
                <h3>Our Solution</h3>
                <div class="solution-item"><i class="fa-regular fa-file-lines"></i> Upload Land Documents</div>
                <div class="solution-item"><i class="fa-solid fa-location-dot"></i> Submit Property Details</div>
                <div class="solution-item"><i class="fa-regular fa-folder-open"></i> Upload Documents</div>
            </article>
        </div>
    </section>

    <section class="steps-section" id="how-it-works">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <div class="steps-grid">
                <article class="step-card">
                    <div class="step-top">
                        <span class="step-number">1</span>
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <h3>Create an Account</h3>
                    <p>Register as a buyer to start your first land verification request.</p>
                </article>

                <article class="step-card">
                    <div class="step-top">
                        <span class="step-number">2</span>
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <h3>Submit Property Details</h3>
                    <p>Provide key details about the land/property and seller information.</p>
                </article>

                <article class="step-card">
                    <div class="step-top">
                        <span class="step-number">3</span>
                        <i class="fa-regular fa-file-lines"></i>
                    </div>
                    <h3>Upload Documents</h3>
                    <p>Attach land-related documents required for pre-purchase verification.</p>
                </article>

                <article class="step-card">
                    <div class="step-top">
                        <span class="step-number">4</span>
                        <i class="fa-solid fa-list-check"></i>
                    </div>
                    <h3>Receive Verification Feedback</h3>
                    <p>Track request status and get feedback before final payment decision.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container stats-grid">
            <div class="stats-intro">
                <h2>Key Features</h2>
                <p>
                    LandVerify supports safer pre-purchase decisions with document review,
                    seller checks, and clear request tracking.
                </p>
            </div>
            <div class="stats-cards">
                <div class="stat-block"><strong>10K+</strong><span>Verification Requests</span></div>
                <div class="stat-block"><strong>8K+</strong><span>Documents Reviewed</span></div>
                <div class="stat-block"><strong>9K+</strong><span>Buyer Checks</span></div>
                <div class="stat-block"><strong>98%</strong><span>Request Tracking Accuracy</span></div>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="container feature-grid">
            <article class="feature-card">
                <i class="fa-regular fa-file-lines"></i>
                <h3>Document Submission</h3>
                <p>Submit required land files in one organized verification request.</p>
            </article>
            <article class="feature-card">
                <i class="fa-regular fa-id-card"></i>
                <h3>Seller Verification</h3>
                <p>Provide seller details for identity and ownership validation support.</p>
            </article>
            <article class="feature-card">
                <i class="fa-solid fa-list-check"></i>
                <h3>Request Tracking</h3>
                <p>Monitor each verification request from submission to final feedback.</p>
            </article>
            <article class="feature-card">
                <i class="fa-solid fa-shield-halved"></i>
                <h3>Fraud Prevention</h3>
                <p>Reduce the chance of buying disputed or unverified land properties.</p>
            </article>
            <article class="feature-card">
                <i class="fa-solid fa-lock"></i>
                <h3>Confidential &amp; Secure</h3>
                <p>Keep buyer and document data protected during the verification process.</p>
            </article>
            <article class="feature-card">
                <i class="fa-solid fa-user-check"></i>
                <h3>Expert Review</h3>
                <p>Receive practical verification feedback before you commit payment.</p>
            </article>
        </div>
    </section>

    <section class="cta-section">
        <div class="container cta-grid">
            <div class="cta-brand">
                <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
                <strong>LandVerify</strong>
            </div>

            <div class="cta-main">
                <h2>Ready to Verify Your Property?</h2>
                <p>Start your pre-purchase request and make your land payment decision with confidence.</p>
                <a href="register.php" class="btn btn-primary">Get Started Now</a>
            </div>

            <div class="cta-socials" aria-label="Social links">
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                <a href="#" aria-label="Twitter"><i class="fa-brands fa-x-twitter"></i></a>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
