// /assets/js/darkmode.js
// Dynamic theme toggler with local storage persistence

(function() {
    // Check local storage or system preference
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.removeAttribute('data-theme');
    }
})();

document.addEventListener('DOMContentLoaded', () => {
    const themeToggleBtns = document.querySelectorAll('.theme-toggle-btn');
    
    // Apply icon states on load
    const currentTheme = localStorage.getItem('theme') || 'light';
    updateThemeIcons(currentTheme);

    themeToggleBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                updateThemeIcons('light');
                showNotification('Theme switched to Light Mode', 'info');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                updateThemeIcons('dark');
                showNotification('Theme switched to Dark Mode', 'info');
            }
        });
    });

    function updateThemeIcons(theme) {
        themeToggleBtns.forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) {
                if (theme === 'dark') {
                    icon.className = 'bi bi-sun-fill text-warning';
                } else {
                    icon.className = 'bi bi-moon-fill text-secondary';
                }
            }
        });
    }
});

/**
 * Toast Notification system. Helper since it's referenced in theme switching
 */
function showNotification(message, type = 'success') {
    let container = document.querySelector('.toast-container-custom');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container-custom';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `custom-toast`;
    
    // Adjust colors dynamically
    if (type === 'success') {
        toast.style.borderLeftColor = 'var(--fud-green)';
    } else if (type === 'error') {
        toast.style.borderLeftColor = '#dc2626';
    } else if (type === 'warning') {
        toast.style.borderLeftColor = 'var(--fud-gold)';
    } else {
        toast.style.borderLeftColor = '#3b82f6';
    }

    let iconClass = 'bi-check-circle-fill text-success';
    if (type === 'error') iconClass = 'bi-exclamation-triangle-fill text-danger';
    if (type === 'warning') iconClass = 'bi-exclamation-circle-fill text-warning';
    if (type === 'info') iconClass = 'bi-info-circle-fill text-primary';

    toast.innerHTML = `
        <i class="bi ${iconClass}" style="font-size: 1.25rem;"></i>
        <div style="font-size: 0.9rem; font-weight: 500;">${message}</div>
    `;

    container.appendChild(toast);

    // Remove toast after 3.5s
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s forwards';
        toast.addEventListener('animationend', () => {
            toast.remove();
        });
    }, 3500);
}
