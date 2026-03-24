// script.js
document.addEventListener('DOMContentLoaded', function() {
    const toggle = document.getElementById('navToggle');
    const menu   = document.getElementById('navMenu');
    toggle.addEventListener('click', function() {
      // Alternar la clase 'active' en el menú para mostrar/ocultar
      menu.classList.toggle('active');
    });
  });
  