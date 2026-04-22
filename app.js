/**
 * app.js - Shared JavaScript utilities
 * Smart Attendance System
 */

// Escape HTML to prevent XSS attacks when rendering user data
function escHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// Show a styled error state inside a given container element
function showError(containerId, message) {
  const el = document.getElementById(containerId);
  if (el) {
    el.innerHTML = '<div class="error-state">&#9888; ' + escHtml(message) + '</div>';
  }
}

// Toggle hamburger mobile navigation menu
function toggleMenu() {
  const links     = document.getElementById('navLinks');
  const hamburger = document.getElementById('hamburger');
  if (links)     links.classList.toggle('open');
  if (hamburger) hamburger.classList.toggle('active');
}

// On page load: close nav on link click, add scroll shadow to navbar
document.addEventListener('DOMContentLoaded', function () {
  // Close mobile menu when any nav link is clicked
  document.querySelectorAll('.nav-link').forEach(function (link) {
    link.addEventListener('click', function () {
      var nl = document.getElementById('navLinks');
      var hb = document.getElementById('hamburger');
      if (nl) nl.classList.remove('open');
      if (hb) hb.classList.remove('active');
    });
  });

  // Add 'scrolled' class to navbar on scroll (gives drop-shadow)
  window.addEventListener('scroll', function () {
    var nav = document.getElementById('navbar');
    if (nav) nav.classList.toggle('scrolled', window.scrollY > 10);
  });
});

// Format a YYYY-MM-DD date string into a readable local date
function formatDate(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr + 'T00:00:00').toLocaleDateString('en-IN', {
    weekday: 'short', year: 'numeric', month: 'short', day: 'numeric'
  });
}

// Return a colour hex code based on attendance percentage value
function getPctColor(pct) {
  if (pct >= 85) return '#10B981'; // Green  - Excellent
  if (pct >= 75) return '#F59E0B'; // Yellow - Good
  if (pct >= 60) return '#F97316'; // Orange - Warning
  return '#EF4444';                 // Red    - Shortage
}
