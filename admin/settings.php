<?php
// /admin/settings.php
// System settings configuration panel for Super Admin

require_once '../includes/config.php';
require_once '../includes/auth.php';

// Secure access - Super Admin only
requireAdmin();

$page_title = "SMS Gateway Configuration";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-gears me-2"></i>System Settings</h3>
            <p class="text-muted mb-0">Manage Termii SMS API credentials, portal domains, and dispatch channels.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- SMS Credentials Form Card -->
        <div class="col-lg-7">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm">
                <h5 class="fw-bold mb-4" style="color: var(--fud-green);"><i class="fa-solid fa-envelope-open-text me-2"></i>Termii API Credentials</h5>
                
                <form id="settingsForm" action="../ajax/settings_handler.php" method="POST">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="mb-3">
                        <label for="termii_api_key" class="form-label fw-semibold">Termii API Key <span class="text-danger">*</span></label>
                        <input type="password" class="form-control form-control-fud" id="termii_api_key" name="termii_api_key" value="<?php echo htmlspecialchars(TERMII_API_KEY); ?>" placeholder="Enter Termii API Key" required>
                        <div class="form-text">Obtained from your Termii accounts dashboard. Leave empty to enable SMS Simulation Mode.</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="termii_sender_id" class="form-label fw-semibold">Sender ID <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-fud" id="termii_sender_id" name="termii_sender_id" value="<?php echo htmlspecialchars(TERMII_SENDER_ID); ?>" placeholder="e.g. FUD-Alert" required>
                            <div class="form-text">Your approved alphanumeric sender signature.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="termii_channel" class="form-label fw-semibold">SMS Channel <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="termii_channel" name="termii_channel" required>
                                <option value="generic" <?php echo (TERMII_CHANNEL === 'generic') ? 'selected' : ''; ?>>Generic (High Delivery Rate)</option>
                                <option value="dnd" <?php echo (TERMII_CHANNEL === 'dnd') ? 'selected' : ''; ?>>DND (Bypasses DND restrictions)</option>
                                <option value="whatsapp" <?php echo (TERMII_CHANNEL === 'whatsapp') ? 'selected' : ''; ?>>WhatsApp</option>
                            </select>
                            <div class="form-text">The transmission route for SMS packets.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="fud_portal_url" class="form-label fw-semibold">Portal Domain URL <span class="text-danger">*</span></label>
                        <input type="url" class="form-control form-control-fud" id="fud_portal_url" name="fud_portal_url" value="<?php echo htmlspecialchars(PORTAL_URL); ?>" placeholder="http://localhost/UniResult/" required>
                        <div class="form-text">Root directory path of this portal, used to assemble hyperlinks in SMS alerts.</div>
                    </div>

                    <button type="submit" class="btn btn-fud-primary py-2.5 px-4"><i class="fa-solid fa-save me-2"></i>Save Configurations</button>
                </form>
            </div>
        </div>

        <!-- Testing Panel Card -->
        <div class="col-lg-5">
            <div class="card fud-card fud-card-header-gold border-0 shadow-sm h-100">
                <h5 class="fw-bold mb-4" style="color: var(--fud-gold);"><i class="fa-solid fa-vial me-2"></i>Connection Test Utility</h5>
                <p class="text-muted small">Verify SMS gateway handshake by triggering an instant sample transmission. Set your credentials first before sending a test.</p>
                
                <hr>

                <form id="testSMSForm" action="../ajax/settings_handler.php" method="POST">
                    <input type="hidden" name="action" value="test_sms">
                    
                    <div class="mb-3">
                        <label for="test_phone" class="form-label fw-semibold">Recipient Mobile Number</label>
                        <input type="text" class="form-control form-control-fud" id="test_phone" name="test_phone" placeholder="e.g. 08031234567" required>
                        <div class="form-text">Supports local format or international (234...)</div>
                    </div>

                    <div class="mb-4">
                        <label for="test_message" class="form-label fw-semibold">Test Message Body</label>
                        <textarea class="form-control form-control-fud" id="test_message" name="test_message" rows="3" placeholder="FUD Results SMS test notification. Connection OK." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-fud-secondary py-2.5 px-4 w-100"><i class="fa-solid fa-paper-plane me-2"></i>Send Test SMS Packet</button>
                </form>

                <div id="testResultBox" class="mt-4 d-none">
                    <label class="fw-semibold small">API Endpoint Server Response:</label>
                    <pre id="testResultPayload" class="border p-3 bg-light rounded-3 text-dark font-monospace small" style="white-space: pre-wrap; word-break: break-all;"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Dynamic JAVASCRIPT Hook
$page_scripts = "
<script>
$(document).ready(function() {
    // Intercept Settings Form
    setupAjaxForm('#settingsForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
        } else {
            showNotification(res.message, 'error');
        }
    });

    // Intercept Testing Form
    setupAjaxForm('#testSMSForm', function(res) {
        $('#testResultBox').removeClass('d-none');
        $('#testResultPayload').text(JSON.stringify(res, null, 4));
        
        if (res.success) {
            showNotification('Test SMS dispatched successfully.', 'success');
        } else {
            showNotification('Test SMS transmission failed. Check API responses.', 'error');
        }
    });
});
</script>
";

require_once '../includes/footer.php';
?>
