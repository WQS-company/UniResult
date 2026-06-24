<?php
// /includes/footer.php
// Reusable Layout Footer for Administrators and Result Officers
$current_page = basename($_SERVER['PHP_SELF']);
?>

    </main>
</div>

<!-- Mobile Bottom Tabs Navigation for Admin -->
<nav class="bottom-tabs d-lg-none">
    <a href="<?php echo PORTAL_URL; ?>admin/dashboard.php" class="bottom-tab-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <a href="<?php echo PORTAL_URL; ?>admin/students.php" class="bottom-tab-item <?php echo ($current_page == 'students.php') ? 'active' : ''; ?>">
        <i class="bi bi-people"></i>
        <span>Students</span>
    </a>
    <a href="<?php echo PORTAL_URL; ?>admin/manage_results.php" class="bottom-tab-item <?php echo ($current_page == 'manage_results.php' || $current_page == 'upload_results.php' || $current_page == 'publish_results.php') ? 'active' : ''; ?>">
        <i class="bi bi-list-check"></i>
        <span>Results</span>
    </a>
    <a href="<?php echo PORTAL_URL; ?>admin/sms_logs.php" class="bottom-tab-item <?php echo ($current_page == 'sms_logs.php' || $current_page == 'send_sms.php') ? 'active' : ''; ?>">
        <i class="bi bi-chat-left-dots"></i>
        <span>SMS Logs</span>
    </a>
</nav>

<!-- JS Libraries -->
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Global App Javascript -->
<script src="<?php echo PORTAL_URL; ?>assets/js/main.js"></script>

<!-- Custom/Page-Specific Scripts Hook -->
<?php if (isset($page_scripts)): ?>
    <?php echo $page_scripts; ?>
<?php endif; ?>

<footer class="text-center py-4 mt-auto border-top text-muted" style="font-size: 0.8rem; background-color: var(--bg-card);">
    &copy; <?php echo date('Y'); ?> Federal University Dutse (FUD) - Academic Result SMS Platform. All Rights Reserved.
</footer>
</body>
</html>
