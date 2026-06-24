<?php
// /includes/student_footer.php
// Reusable Layout Footer for Students
$current_page = basename($_SERVER['PHP_SELF']);
?>

    </main>
</div>

<!-- Mobile Bottom Tabs Navigation -->
<nav class="bottom-tabs d-lg-none">
    <a href="<?php echo PORTAL_URL; ?>student/dashboard.php" class="bottom-tab-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
    <a href="<?php echo PORTAL_URL; ?>student/history.php" class="bottom-tab-item <?php echo ($current_page == 'history.php') ? 'active' : ''; ?>">
        <i class="bi bi-journal-text"></i>
        <span>Academics</span>
    </a>
    <a href="<?php echo PORTAL_URL; ?>student/profile.php" class="bottom-tab-item <?php echo ($current_page == 'profile.php') ? 'active' : ''; ?>">
        <i class="bi bi-person"></i>
        <span>Profile</span>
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
    &copy; <?php echo date('Y'); ?> Federal University Dutse (FUD) - Student Result Portal.
</footer>
</body>
</html>
