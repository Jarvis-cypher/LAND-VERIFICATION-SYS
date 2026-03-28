<?php
require_once __DIR__ . '/../includes/auth_check.php';
requireBuyerAccess();

$baseUrl = '/land-verification-system';
$buyerName = $_SESSION['full_name'] ?? 'Buyer';
$errorMessage = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
$successMessage = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';

$pageTitle = 'New Verification Request - Land Verification System';
$bodyClass = 'buyer-v2-page buyer-new-request-page';

include __DIR__ . '/../includes/header.php';
?>

<header class="buyer-v2-topbar">
    <div class="container buyer-v2-topbar-inner">
        <div class="buyer-v2-brand">
            <span class="brand-icon"><i class="fa-solid fa-shield-halved"></i></span>
            <span>LandVerify</span>
        </div>

        <nav class="buyer-v2-topnav" aria-label="Top Navigation">
            <a href="<?php echo $baseUrl; ?>/buyer/dashboard.php">Dashboard</a>
            <a href="<?php echo $baseUrl; ?>/buyer/my_requests.php">Requests</a>
            <a href="<?php echo $baseUrl; ?>/buyer/reports.php">Reports</a>
        </nav>

        <div class="buyer-v2-user">
            <span class="initials"><?php echo htmlspecialchars(strtoupper(substr($buyerName, 0, 1))); ?></span>
            <span class="name"><?php echo htmlspecialchars($buyerName); ?></span>
        </div>
    </div>
</header>

<main class="buyer-v2-main">
    <div class="container buyer-v2-layout">
        <aside class="buyer-v2-sidebar">
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a class="item active" href="<?php echo $baseUrl; ?>/buyer/new_request.php"><i class="fa-regular fa-square-plus"></i><span>New Request</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/my_requests.php"><i class="fa-regular fa-folder-open"></i><span>My Requests</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/buyer/reports.php"><i class="fa-regular fa-chart-bar"></i><span>Reports</span></a>
            <a class="item" href="<?php echo $baseUrl; ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </aside>

        <section class="buyer-v2-content">
            <div class="new-request-head">
                <h1>New Verification Request</h1>
            </div>

            <?php if ($errorMessage !== ''): ?>
                <p class="buyer-v2-alert"><?php echo $errorMessage; ?></p>
            <?php endif; ?>

            <?php if ($successMessage !== ''): ?>
                <p class="buyer-v2-alert success"><?php echo $successMessage; ?></p>
            <?php endif; ?>

            <div class="request-steps" aria-label="Request Progress Steps">
                <div class="step-item active"><span>1</span><p>Property Info</p></div>
                <div class="step-item"><span>2</span><p>Seller Info</p></div>
                <div class="step-item"><span>3</span><p>Documentation</p></div>
                <div class="step-item"><span>4</span><p>Review</p></div>
            </div>

            <form class="new-request-form" action="../actions/create_request_action.php" method="POST">
                <article class="form-card-v2">
                    <h2>Property Details</h2>

                    <div class="form-grid single">
                        <div class="field-group">
                            <label for="property_location">Property Location</label>
                            <input type="text" id="property_location" name="property_location" placeholder="Enter property location" required>
                        </div>
                    </div>

                    <div class="form-grid two-col">
                        <div class="field-group">
                            <label for="property_type">Property Type</label>
                            <select id="property_type" name="property_type" required>
                                <option value="">Select property type</option>
                                <option value="Residential Land">Residential Land</option>
                                <option value="Commercial Land">Commercial Land</option>
                                <option value="Agricultural Land">Agricultural Land</option>
                                <option value="Mixed Use Land">Mixed Use Land</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label for="plot_reference">Plot Reference</label>
                            <input type="text" id="plot_reference" name="plot_reference" placeholder="Enter plot reference" required>
                        </div>
                    </div>

                    <div class="form-grid two-col">
                        <div class="field-group">
                            <label for="land_certificate_number">Land Certificate Number</label>
                            <input type="text" id="land_certificate_number" name="land_certificate_number" placeholder="Enter certificate number">
                        </div>

                        <div class="field-group">
                            <label for="land_size">Land Size</label>
                            <input type="text" id="land_size" name="land_size" placeholder="Example: 500 sqm" required>
                        </div>
                    </div>

                    <div class="form-grid single">
                        <div class="field-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4" placeholder="Add brief land/property details"></textarea>
                        </div>
                    </div>
                </article>

                <article class="form-card-v2">
                    <h2>Seller Information</h2>

                    <div class="form-grid single">
                        <div class="field-group">
                            <label for="seller_full_name">Seller Full Name</label>
                            <input type="text" id="seller_full_name" name="seller_full_name" placeholder="Enter seller full name" required>
                        </div>
                    </div>

                    <div class="form-grid two-col">
                        <div class="field-group">
                            <label for="seller_phone">Seller Phone Number</label>
                            <input type="tel" id="seller_phone" name="seller_phone" placeholder="Enter seller phone number" required>
                        </div>

                        <div class="field-group">
                            <label for="seller_id_number">Seller ID Number</label>
                            <input type="text" id="seller_id_number" name="seller_id_number" placeholder="Enter seller ID number" required>
                        </div>
                    </div>

                    <div class="form-grid single">
                        <div class="field-group">
                            <label for="seller_address">Seller Address</label>
                            <input type="text" id="seller_address" name="seller_address" placeholder="Enter seller address">
                        </div>
                    </div>

                    <div class="form-grid single">
                        <div class="field-group">
                            <label for="relationship_to_property">Relationship to Property</label>
                            <select id="relationship_to_property" name="relationship_to_property">
                                <option value="">Select relationship</option>
                                <option value="Owner">Owner</option>
                                <option value="Family Representative">Family Representative</option>
                                <option value="Agent">Agent</option>
                                <option value="Legal Representative">Legal Representative</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                </article>

                <article class="form-card-v2">
                    <h2>Declaration</h2>
                    <label class="declaration-check">
                        <input type="checkbox" name="declaration" value="1" required>
                        <span>I hereby declare that the information provided is accurate and complete to the best of my knowledge.</span>
                    </label>
                </article>

                <div class="form-actions-v2">
                    <button type="submit" name="action_type" value="draft" class="btn action-draft">Save as Draft</button>
                    <button type="submit" name="action_type" value="continue" class="btn btn-primary">Continue</button>
                </div>
            </form>
        </section>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>

