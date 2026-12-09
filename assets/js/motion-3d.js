/**
 * Underdawg Kaos Studio - scroll & button-driven UI effects.
 * No pointer/cursor-driven animation: nothing here reacts to mouse movement.
 */
document.addEventListener('DOMContentLoaded', () => {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Header shadow, scroll progress bar, registration crosshair rotation
  const siteHeader = document.querySelector('.site-header');
  const crosshairs = document.querySelectorAll('.reg-crosshair');
  const scrollTailEl = document.getElementById('headerScrollTail');

  let scrollTicking = false;
  const onScroll = () => {
    if (scrollTicking) return;
    scrollTicking = true;
    window.requestAnimationFrame(() => {
      const y = window.scrollY || 0;
      const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      if (siteHeader) siteHeader.classList.toggle('is-scrolled', y > 12);
      if (scrollTailEl) scrollTailEl.style.transform = `scaleX(${Math.min(1, y / maxScroll).toFixed(4)})`;
      if (!prefersReduced) {
        crosshairs.forEach((el) => {
          el.style.transform = `rotate(${((y * 0.25) % 360).toFixed(1)}deg)`;
        });
      }
      scrollTicking = false;
    });
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll();

  // 2. Platen demo on index.php (buttons only: squeegee pull, layer explode, shirt color)
  const workbench = document.getElementById('platenWorkbench');
  const assembly = document.getElementById('platenAssembly');
  const telemetry = document.getElementById('platenTelemetry');
  const inkBadge = document.getElementById('platenInkBadge');
  const btnSqueegee = document.getElementById('btnPlatenSqueegee');
  const btnExplode = document.getElementById('btnPlatenExplode');
  const platenSwatches = document.querySelectorAll('[data-platen-color]');

  document.querySelectorAll('[data-shirt-color]').forEach((swatch) => {
    swatch.style.backgroundColor = swatch.dataset.shirtColor || '';
  });
  document.querySelectorAll('.swatch-dot[data-swatch-hex]').forEach((swatch) => {
    swatch.style.backgroundColor = swatch.dataset.swatchHex || '';
  });

  if (workbench && assembly) {
    const applyPose = () => {
      const exploded = workbench.classList.contains('is-exploded');
      const rx = exploded ? 22 : 16;
      const ry = exploded ? -24 : -14;
      assembly.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
      if (telemetry) {
        telemetry.textContent = `SUDUT: +${rx}° / ${ry}° • ${exploded ? 'BEDAH Z-AXIS' : 'RAKET SIAP'}`;
      }
    };
    applyPose();

    // Gentle self-playing sway so the 3D stack feels alive (no pointer input)
    if (!prefersReduced) {
      let phase = 0;
      const sway = () => {
        phase += 0.015;
        const exploded = workbench.classList.contains('is-exploded');
        const rx = (exploded ? 22 : 16) + Math.cos(phase * 0.8) * 2.5;
        const ry = (exploded ? -24 : -14) + Math.sin(phase) * 7;
        assembly.style.transform = `rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg)`;
        window.requestAnimationFrame(sway);
      };
      window.requestAnimationFrame(sway);
    }

    platenSwatches.forEach((btn) => {
      btn.addEventListener('click', () => {
        workbench.style.setProperty('--platen-shirt-color', btn.dataset.platenColor || '#181715');
        platenSwatches.forEach((b) => b.classList.toggle('is-active', b === btn));
      });
    });

    if (btnSqueegee) {
      let busy = false;
      btnSqueegee.addEventListener('click', () => {
        if (busy) return;
        busy = true;
        btnSqueegee.disabled = true;
        btnSqueegee.textContent = 'Menarik Rakel...';
        if (inkBadge && !prefersReduced) {
          inkBadge.style.transition = 'none';
          inkBadge.style.clipPath = 'inset(0 0 100% 0)';
          void inkBadge.offsetWidth;
          inkBadge.style.transition = 'clip-path 0.62s cubic-bezier(0.22, 1, 0.36, 1)';
          inkBadge.style.clipPath = 'inset(0 0 0% 0)';
        }
        workbench.classList.add('is-squeegee-pulling');
        window.setTimeout(() => {
          workbench.classList.remove('is-squeegee-pulling');
          btnSqueegee.disabled = false;
          btnSqueegee.textContent = 'Tarik Rakel 3D';
          busy = false;
        }, 850);
      });
    }

    if (btnExplode) {
      btnExplode.addEventListener('click', () => {
        const active = workbench.classList.toggle('is-exploded');
        btnExplode.textContent = active ? 'Satukan Layer' : 'Bedah Layer 3D';
        btnExplode.classList.toggle('is-active', active);
        applyPose();
      });
    }
  }

  // 3. Product card swatch dots: sync dropdown + badge color
  document.querySelectorAll('.product-card').forEach((card) => {
    const gsmBadge = card.querySelector('.gsm-pill-3d');
    const colorSelect = card.querySelector('select[name="shirt_color"]');

    card.querySelectorAll('.swatch-dot[data-swatch-hex]').forEach((dot) => {
      dot.addEventListener('click', () => {
        const hex = dot.dataset.swatchHex;
        if (!hex) return;
        if (colorSelect) colorSelect.value = hex;
        if (gsmBadge) {
          gsmBadge.style.backgroundColor = hex;
          const isLight = ['#FAF8F4', '#E5DCCB', '#FFFFFF', '#F6F3EC'].includes(hex.toUpperCase());
          gsmBadge.style.color = isLight ? '#181715' : '#FFFFFF';
          if (dot.dataset.swatchName) gsmBadge.title = `Warna terpilih: ${dot.dataset.swatchName}`;
        }
      });
    });
  });

  // 4. Scroll reveal (fade + slight rise). Falls back to fully visible content.
  const revealTargets = document.querySelectorAll('[data-scroll-popup], .section-header, .hero-copy, .platen-workbench, .spec-plate, .product-card, .studio-panel, .studio-stage, .timeline-list li, details.faq-item, .footer-brand');

  if (!prefersReduced && 'IntersectionObserver' in window && revealTargets.length > 0) {
    const reveal = (el, order) => {
      el.style.setProperty('--scroll-delay', `${Math.min(order * 60, 300)}ms`);
      window.requestAnimationFrame(() => el.classList.add('is-visible'));
    };
    const observer = new IntersectionObserver((entries, obs) => {
      let order = 0;
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        reveal(entry.target, order++);
        obs.unobserve(entry.target);
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -28px 0px' });

    document.documentElement.classList.add('js-motion-enabled');
    let order = 0;
    revealTargets.forEach((el) => {
      el.classList.add('reveal-3d');
      const rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight && rect.bottom > 0) reveal(el, order++);
      else observer.observe(el);
    });
  }
});
