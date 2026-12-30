console.log("IT Help Desk Loaded Successfully");

/**
 * Mobile Sidebar Toggle
 */
function initMobileSidebar() {
    const sidebarToggleBtns = document.querySelectorAll('[data-sidebar-toggle]');
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');

    console.log('Initializing Mobile Sidebar', { btns: sidebarToggleBtns.length, sidebar: !!sidebar });

    if (!sidebar || sidebar.dataset.sidebarInitialized === 'true') return;
    sidebar.dataset.sidebarInitialized = 'true';

    const handleToggle = (event) => {
        event.preventDefault();
        event.stopPropagation();

        const isDesktop = window.innerWidth >= 992;
        const isOpen = sidebar.classList.contains('show');
        const nextState = !isOpen;

        sidebar.classList.toggle('show', nextState);

        if (isDesktop && mainContent) {
            mainContent.classList.toggle('sidebar-hidden', !nextState);
        }

        const toggleBtn = event.currentTarget;
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', String(nextState));
        }
    };

    // Toggle button click handler
    sidebarToggleBtns.forEach(btn => {
        if (btn.dataset.sidebarBound === 'true') return;
        btn.dataset.sidebarBound = 'true';
        btn.addEventListener('click', handleToggle);
    });

    // Close sidebar when clicking on a link
    const sidebarLinks = sidebar.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                sidebar.classList.remove('show');
            }
        });
    });

    // Close sidebar when clicking outside (only on mobile/tablet)
    document.addEventListener('click', (e) => {
        if (window.innerWidth < 992 && 
            sidebar.classList.contains('show') &&
            !sidebar.contains(e.target) && 
            !e.target.closest('[data-sidebar-toggle]')) {
            sidebar.classList.remove('show');
        }
    });

    // Close sidebar on ESC key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            if (window.innerWidth >= 992 && mainContent) {
                mainContent.classList.remove('sidebar-hidden');
            }
        }
    });
}

/**
 * Mobile Responsive Handler
 */
function handleResponsive() {
    const sidebar = document.querySelector('.sidebar');
    const mainContent = document.querySelector('.main-content');
    
    if (!sidebar) return;

    if (window.innerWidth >= 992) {
        // Desktop - sidebar shown by default
        sidebar.classList.add('show');
        if (mainContent) {
            mainContent.classList.remove('sidebar-hidden');
        }
    } else {
        // Mobile view - hide sidebar by default
        sidebar.classList.remove('show');
        if (mainContent) {
            mainContent.classList.remove('sidebar-hidden');
        }
    }
}

/**
 * Initialize event listeners
 */
function initializeEventListeners() {
    // Form submission handling
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', handleFormSubmit);
    });

    // Mobile sidebar
    initMobileSidebar();

    // Responsive handler
    handleResponsive();
    window.addEventListener('resize', handleResponsive);

}

/**
 * Handle form submission
 */
function handleFormSubmit(e) {
    // Validate form before submission if needed
    console.log('Form submitted:', e.target);
}

/**
 * Show alert message
 */
function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-remove alert after 5 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

/**
 * Make AJAX request
 */
function makeRequest(url, method = 'GET', data = null) {
    return fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        },
        body: data ? JSON.stringify(data) : null
    })
    .then(response => response.json())
    .catch(error => console.error('Request error:', error));
}

/**
 * Format date string
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('en-US', options);
}

/**
 * Confirm action dialog
 */
function confirmAction(message) {
    return confirm(message);
}

/**
 * Initialize on DOM ready
 */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        initializeEventListeners();
    });
} else {
    // DOM is already loaded
    initializeEventListeners();
}



