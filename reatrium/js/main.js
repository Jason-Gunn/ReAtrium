(() => {
  'use strict';

  const STORAGE_KEY = 'reatrium-site-theme';
  const root = document.documentElement;

  // Theme toggle (Light default / Dark mode with header logo switching)
  const themeBtn = document.querySelector('[data-theme-toggle]');
  const themeLabel = themeBtn ? themeBtn.querySelector('[data-theme-label]') : null;

  const syncThemeUI = (theme) => {
    const isDark = theme === 'dark';
    root.setAttribute('data-theme', theme);
    if (themeBtn) {
      themeBtn.setAttribute('aria-pressed', String(isDark));
      themeBtn.setAttribute(
        'aria-label',
        isDark ? 'Switch to light mode' : 'Switch to dark mode'
      );
    }
    if (themeLabel) {
      themeLabel.textContent = isDark ? 'Light' : 'Dark';
    }
  };

  syncThemeUI(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      syncThemeUI(next);
      try {
        window.localStorage.setItem(STORAGE_KEY, next);
      } catch {
        // Ignore storage errors in restricted contexts
      }
    });
  }

  // Mobile navigation toggle
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-site-nav]');

  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  // Copy-to-clipboard for developer code blocks
  document.querySelectorAll('[data-copy-code]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const figure = btn.closest('.code-figure');
      const code = figure ? figure.querySelector('pre code') : null;
      if (!code) return;

      const original = btn.textContent;
      try {
        await navigator.clipboard.writeText(code.innerText);
        btn.textContent = 'Copied';
      } catch {
        btn.textContent = 'Select to copy';
      }
      window.setTimeout(() => {
        btn.textContent = original;
      }, 1800);
    });
  });
})();
