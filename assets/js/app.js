/**
 * Underdawg Kaos Studio - Global UI Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
  // Mobile Navigation Drawer
  const navToggle = document.getElementById('navToggle');
  const primaryNav = document.getElementById('primaryNav');

  if (navToggle && primaryNav) {
    const closeDrawer = (restoreFocus = false) => {
      navToggle.setAttribute('aria-expanded', 'false');
      primaryNav.classList.remove('is-open');
      if (restoreFocus) navToggle.focus();
    };

    navToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const expanded = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!expanded));
      primaryNav.classList.toggle('is-open', !expanded);
    });

    primaryNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => closeDrawer(false));
    });

    document.addEventListener('click', (e) => {
      if (
        primaryNav.classList.contains('is-open') &&
        !primaryNav.contains(e.target) &&
        !navToggle.contains(e.target)
      ) {
        closeDrawer(false);
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && primaryNav.classList.contains('is-open')) {
        closeDrawer(true);
      }
    });
  }

  // Dismiss Flash Alert Banner
  document.querySelectorAll('[data-dismiss-flash]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const banner = btn.closest('.alert');
      if (banner) {
        banner.remove();
      }
    });
  });

  // Dropzone File Preview & Client Feedback on kirim-gambar.php
  const dropzone = document.getElementById('artworkDropzone');
  const fileInput = document.getElementById('artworkFile');
  const fileStatus = document.getElementById('fileSelectionInfo');

  if (dropzone && fileInput) {
    const updateFileInfo = (file) => {
      if (!file || !fileStatus) return;
      const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
      fileStatus.textContent = `Berkas terpilih: ${file.name} (${sizeMb} MB)`;
    };

    dropzone.addEventListener('dragover', (e) => {
      e.preventDefault();
      dropzone.classList.add('is-dragover');
    });

    dropzone.addEventListener('dragleave', () => {
      dropzone.classList.remove('is-dragover');
    });

    dropzone.addEventListener('drop', (e) => {
      e.preventDefault();
      dropzone.classList.remove('is-dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        fileInput.files = e.dataTransfer.files;
        updateFileInfo(e.dataTransfer.files[0]);
      }
    });

    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files[0]) {
        updateFileInfo(fileInput.files[0]);
      }
    });
  }

  // FAQ Live Filter on bantuan.php
  const faqSearch = document.getElementById('faqSearchInput');
  if (faqSearch) {
    const items = Array.from(document.querySelectorAll('details.faq-item'));
    const emptyNotice = document.getElementById('faqEmptyNotice');

    faqSearch.addEventListener('input', () => {
      const q = faqSearch.value.trim().toLowerCase();
      let visibleCount = 0;

      items.forEach((item) => {
        const match = q === '' || item.textContent.toLowerCase().includes(q);
        item.style.display = match ? '' : 'none';
        if (match) visibleCount++;
      });

      if (emptyNotice) {
        emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
      }
    });
  }
});
