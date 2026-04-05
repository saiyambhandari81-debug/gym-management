document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-nav-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var nav = document.querySelector('[data-nav]');
      if (nav) nav.classList.toggle('is-open');
    });
  });
});
