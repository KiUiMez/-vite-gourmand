// ============================================================
// VITE & GOURMAND — main.js
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

  // --- Menu burger (mobile) ---
  const toggler = document.getElementById('navToggler');
  const navMenu = document.getElementById('navMenu');

  if (toggler && navMenu) {
    toggler.addEventListener('click', () => {
      const isOpen = navMenu.classList.toggle('open');
      toggler.setAttribute('aria-expanded', isOpen);
    });

    // Fermer le menu au clic sur un lien
    navMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navMenu.classList.remove('open');
        toggler.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // --- Navbar scroll : ombre renforcée ---
  const navbar = document.querySelector('.navbar');
  if (navbar) {
    window.addEventListener('scroll', () => {
      navbar.style.boxShadow = window.scrollY > 40
        ? '0 4px 20px rgba(0,0,0,0.15)'
        : '0 2px 12px rgba(0,0,0,0.06)';
    });
  }

  // --- Animation d'apparition au scroll ---
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });

  document.querySelectorAll('.carte-membre, .carte-avis, .stat-item').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(24px)';
    el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(el);
  });

});
