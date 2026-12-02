/* Shared responsive navigation for all RoKo Foodies pages. */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('header').forEach(function (header, index) {
    const nav = header.querySelector('nav');
    const toggle = header.querySelector('.mobile-menu-toggle');
    if (!nav || !toggle) return;

    if (!nav.id) nav.id = 'site-navigation-' + index;
    toggle.setAttribute('aria-controls', nav.id);

    function setOpen(open) {
      nav.classList.toggle('mobile-nav-open', open);
      nav.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
      const icon = toggle.querySelector('i');
      if (icon) icon.className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
    }

    toggle.addEventListener('click', function () {
      setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    nav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 768px)').matches) setOpen(false);
      });
    });

    document.addEventListener('click', function (event) {
      if (window.matchMedia('(max-width: 768px)').matches &&
          !header.contains(event.target) && toggle.getAttribute('aria-expanded') === 'true') {
        setOpen(false);
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') setOpen(false);
    });

    window.addEventListener('resize', function () {
      if (!window.matchMedia('(max-width: 768px)').matches) setOpen(false);
    });
  });
});
