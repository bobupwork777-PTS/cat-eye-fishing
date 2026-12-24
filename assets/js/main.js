(() => {
  'use strict';
  document.documentElement.classList.add('js');
  const q = (selector, root = document) => root.querySelector(selector);
  const qa = (selector, root = document) => [...root.querySelectorAll(selector)];

  // Accessible responsive navigation. The inner pages still live on the existing website.
  const menu = q('.menu-toggle');
  const nav = q('#primary-navigation');
  const closeMenu = () => {
    document.body.classList.remove('nav-open');
    menu?.setAttribute('aria-expanded', 'false');
  };
  menu?.addEventListener('click', () => {
    const isOpen = document.body.classList.toggle('nav-open');
    menu.setAttribute('aria-expanded', String(isOpen));
  });
  qa('a', nav).forEach(link => link.addEventListener('click', closeMenu));
  window.addEventListener('resize', () => { if (innerWidth > 1160) closeMenu(); });
  const dropdownBtn = q('.nav-toggle-sub');
  const dropdownItem = dropdownBtn?.closest('.nav-item');
  const closeDropdown = () => {
    dropdownItem?.classList.remove('open');
    dropdownBtn?.setAttribute('aria-expanded', 'false');
  };
  dropdownBtn?.addEventListener('click', event => {
    event.stopPropagation();
    const isOpen = dropdownItem.classList.toggle('open');
    dropdownBtn.setAttribute('aria-expanded', String(isOpen));
  });
  document.addEventListener('click', event => {
    if (dropdownItem && !dropdownItem.contains(event.target)) closeDropdown();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      closeDropdown(); closeMenu();
    }
  });

  // Existing four homepage banners, with a single keyboard-friendly carousel.
  const hero = q('.hero');
  const slides = qa('.hero-slide');
  const dots = qa('.hero-dot');
  const title = q('#hero-heading');
  const eyebrow = q('#hero-eyebrow');
  const desc = q('#hero-description');
  const explore = q('#hero-explore');
  const copy = q('.hero-copy');
  const pause = q('#carousel-pause');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let index = 0;
  let timer = null;
  let userPaused = motion.matches;
  let pointerIn = false;
  let focused = false;
  let pageHidden = document.hidden;

  const go = n => {
    if (!slides.length) return;
    index = (n + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      slide.classList.toggle('active', i === index);
      slide.setAttribute('aria-hidden', String(i !== index));
    });
    dots.forEach((dot, i) => {
      dot.classList.toggle('active', i === index);
      dot.setAttribute('aria-current', i === index ? 'true' : 'false');
    });
    const data = slides[index].dataset;
    title.textContent = data.title;
    eyebrow.textContent = data.eyebrow;
    desc.textContent = data.description;
    explore.href = data.link;
    if (!motion.matches) {
      copy.style.animation = 'none';
      copy.getBoundingClientRect();
      copy.style.animation = '';
    }
  };
  const updateTimer = () => {
    clearInterval(timer);
    timer = null;
    if (!userPaused && !pointerIn && !focused && !pageHidden && slides.length > 1) {
      timer = setInterval(() => go(index + 1), 6500);
    }
    if (pause) {
      pause.textContent = userPaused ? '▶' : 'Ⅱ';
      pause.setAttribute('aria-label', userPaused ? 'Play slideshow' : 'Pause slideshow');
      pause.setAttribute('aria-pressed', String(userPaused));
    }
  };
  q('#carousel-prev')?.addEventListener('click', () => { go(index - 1); updateTimer(); });
  q('#carousel-next')?.addEventListener('click', () => { go(index + 1); updateTimer(); });
  dots.forEach((dot, i) => dot.addEventListener('click', () => { go(i); updateTimer(); }));
  pause?.addEventListener('click', () => { userPaused = !userPaused; updateTimer(); });
  hero?.addEventListener('mouseenter', () => { pointerIn = true; updateTimer(); });
  hero?.addEventListener('mouseleave', () => { pointerIn = false; updateTimer(); });
  hero?.addEventListener('focusin', () => { focused = true; updateTimer(); });
  hero?.addEventListener('focusout', event => {
    if (!hero.contains(event.relatedTarget)) { focused = false; updateTimer(); }
  });
  hero?.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') { event.preventDefault(); go(index - 1); updateTimer(); }
    if (event.key === 'ArrowRight') { event.preventDefault(); go(index + 1); updateTimer(); }
  });
  document.addEventListener('visibilitychange', () => { pageHidden = document.hidden; updateTimer(); });
  motion.addEventListener?.('change', () => { userPaused = motion.matches; updateTimer(); });
  go(0); updateTimer();

  // Progressive scroll reveals. With JS disabled, or reduced motion, all content remains visible.
  const revealNodes = qa('.reveal');
  if ('IntersectionObserver' in window && !motion.matches) {
    const observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('entered');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });
    revealNodes.forEach(el => observer.observe(el));
  } else revealNodes.forEach(el => el.classList.add('entered'));

  // Gallery opens the existing local photos, and keeps keyboard focus.
  const lightbox = q('#lightbox');
  const lightboxImg = q('#lightbox-image');
  const lightboxCaption = q('#lightbox-caption');
  let previousFocus = null;
  qa('[data-lightbox]').forEach(btn => {
    btn.addEventListener('click', () => {
      previousFocus = btn;
      const src = btn.dataset.lightbox;
      const alt = q('img', btn)?.alt || 'Fishing photo';
      if (!lightbox?.showModal) { window.open(src, '_blank', 'noopener'); return; }
      lightboxImg.src = src;
      lightboxImg.alt = alt;
      lightboxCaption.textContent = alt;
      lightbox.showModal();
      q('.lightbox-close', lightbox)?.focus();
    });
  });
  q('.lightbox-close')?.addEventListener('click', () => lightbox.close());
  lightbox?.addEventListener('click', event => { if (event.target === lightbox) lightbox.close(); });
  lightbox?.addEventListener('close', () => { previousFocus?.focus(); });

  // Scroll-to-top, and a current year without storing personal data.
  const top = q('.to-top');
  const syncTop = () => top?.classList.toggle('visible', window.scrollY > 700);
  window.addEventListener('scroll', syncTop, { passive: true }); syncTop();
  top?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: motion.matches ? 'auto' : 'smooth' }));
  const year = q('#current-year');
  if (year) year.textContent = new Date().getFullYear();
})();
