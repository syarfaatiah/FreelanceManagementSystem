// js/main.js
document.addEventListener('DOMContentLoaded', function () {
    const navbar = document.getElementById('navbar');
    window.addEventListener('scroll', () => {
        if (navbar) {
            navbar.style.boxShadow = window.scrollY > 10
                ? '0 8px 30px rgba(90, 67, 126, 0.04)'
                : 'none';
        }
    });

    const navToggle = document.getElementById('navToggle');
    if (navToggle) {
        navToggle.addEventListener('click', function() {
            const wrapper = document.querySelector('.nav-links-wrapper');
            if (wrapper) {
                wrapper.style.display = wrapper.style.display === 'flex' ? 'none' : 'flex';
            }
        });
    }
});