// Script JS for interactivity
document.addEventListener('DOMContentLoaded', function() {
    console.log("Dian's Fruits loaded");

    // Profile Dropdown Logic
    const profileToggle = document.getElementById('profileToggle');
    const profileDropdown = document.getElementById('profileDropdown');
    const logoutBtn = document.getElementById('logoutBtn');

    if (profileToggle && profileDropdown) {
        // Toggle dropdown on click
        profileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleDropdown();
        });

        // Toggle on keyboard (Enter or Space)
        profileToggle.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleDropdown();
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!profileToggle.contains(e.target) && !profileDropdown.contains(e.target)) {
                closeDropdown();
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDropdown();
            }
        });
    }

    function toggleDropdown() {
        const isExpanded = profileToggle.getAttribute('aria-expanded') === 'true';
        if (isExpanded) {
            closeDropdown();
        } else {
            openDropdown();
        }
    }

    function openDropdown() {
        profileDropdown.classList.add('show');
        profileToggle.setAttribute('aria-expanded', 'true');
        profileToggle.classList.add('active');
    }

    function closeDropdown() {
        profileDropdown.classList.remove('show');
        profileToggle.setAttribute('aria-expanded', 'false');
        profileToggle.classList.remove('active');
    }

    // Logout Confirmation
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin keluar dari aplikasi?')) {
                e.preventDefault();
            } else {
                // Clear client-side storage just in case
                sessionStorage.clear();
            }
        });
    }
});
