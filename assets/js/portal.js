/**
 * ReAtrium & AIGIS Shared Portal Base UI Interactions
 * - Collapsible sidebar (WP Admin style) with localStorage persistence
 * - Dark / Light theme switching
 * - Mobile sidebar drawer & mobile secondary-nav dropdown
 * - Topbar popovers (Alerts, User menu) & card overflow menus
 * - Live whole-intranet global search (Ctrl+K / Cmd+K)
 */
(function () {
	'use strict';

	var shell = document.getElementById('raShell');
	var sidebar = document.getElementById('raSidebar');
	var backdrop = document.getElementById('raBackdrop');

	function closeAllPopovers() {
		document.querySelectorAll('.ra-popover.is-open').forEach(function (el) {
			el.classList.remove('is-open');
		});
		document.querySelectorAll('[aria-expanded="true"][data-ra-popover-btn], #raAlertsBtn, #raUserBtn, #raThemePickerBtn').forEach(function (btn) {
			btn.setAttribute('aria-expanded', 'false');
		});
	}

	function closeMobileFilters() {
		document.querySelectorAll('[data-ra-mobile-filter]').forEach(function (wrap) {
			var menu = wrap.querySelector('.ra-mobile-filter-menu');
			var trigger = wrap.querySelector('.ra-mobile-filter-trigger');
			if (menu) menu.classList.remove('is-open');
			if (trigger) trigger.setAttribute('aria-expanded', 'false');
		});
	}

	// 1. Collapsible Sidebar (Desktop)
	var collapseBtn = document.getElementById('raCollapseSidebar');
	if (collapseBtn && shell) {
		collapseBtn.setAttribute('aria-expanded', String(!shell.classList.contains('is-sidebar-collapsed')));
		collapseBtn.addEventListener('click', function () {
			var collapsed = shell.classList.toggle('is-sidebar-collapsed');
			collapseBtn.setAttribute('aria-expanded', String(!collapsed));
			try {
				localStorage.setItem('ra_sidebar_collapsed', collapsed ? '1' : '0');
			} catch (e) {}
		});
	}

	// 2. Mobile Sidebar Drawer
	var menuToggle = document.getElementById('raMenuToggle');
	function toggleDrawer(open) {
		if (!sidebar || !backdrop) return;
		sidebar.classList.toggle('is-open', open);
		backdrop.classList.toggle('is-open', open);
	}
	if (menuToggle) {
		menuToggle.addEventListener('click', function () {
			toggleDrawer(!sidebar.classList.contains('is-open'));
		});
	}
	if (backdrop) {
		backdrop.addEventListener('click', function () {
			toggleDrawer(false);
		});
	}

	// 3. Dark / Light Theme Toggle (fallback) & Built-in Theme Preset Picker
	function toggleTheme() {
		var current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
		var next = current === 'dark' ? 'light' : 'dark';
		document.documentElement.setAttribute('data-theme', next);
		try {
			localStorage.setItem('ra_portal_theme', next);
		} catch (e) {}
	}
	var themeBtn = document.getElementById('raThemeToggle');
	var themeMenuAction = document.getElementById('raThemeMenuAction');
	if (themeBtn) themeBtn.addEventListener('click', toggleTheme);
	if (themeMenuAction) {
		themeMenuAction.addEventListener('click', function () {
			toggleTheme();
			closeAllPopovers();
		});
	}

	var themeMenu = document.getElementById('raThemeMenu');
	if (themeMenu) {
		themeMenu.querySelectorAll('[data-ra-set-preset]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var slug = btn.getAttribute('data-ra-set-preset');
				var mode = btn.getAttribute('data-ra-set-mode') || 'dark';
				document.documentElement.setAttribute('data-ra-preset', slug);
				document.documentElement.setAttribute('data-theme', mode);

				themeMenu.querySelectorAll('[data-ra-set-preset]').forEach(function (opt) {
					var active = opt === btn;
					opt.classList.toggle('is-active', active);
					opt.setAttribute('aria-checked', String(active));
					var chk = opt.querySelector('.ra-theme-check');
					if (chk) chk.textContent = active ? '✓' : '';
				});

				closeAllPopovers();

				var ajaxUrl = themeMenu.getAttribute('data-ajax-url');
				var nonce = themeMenu.getAttribute('data-nonce');
				if (ajaxUrl && nonce) {
					var body = new URLSearchParams();
					body.set('action', 'reatrium_save_user_theme');
					body.set('nonce', nonce);
					body.set('preset', slug);
					fetch(ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString()
					}).catch(function () {});
				}
			});
		});
	}

	// 4. Topbar & Card Popovers
	function wirePopover(btn, menu) {
		if (!btn || !menu) return;
		btn.addEventListener('click', function (e) {
			e.stopPropagation();
			var willOpen = !menu.classList.contains('is-open');
			closeAllPopovers();
			closeMobileFilters();
			if (willOpen) {
				menu.classList.add('is-open');
				btn.setAttribute('aria-expanded', 'true');
			}
		});
	}
	wirePopover(document.getElementById('raAlertsBtn'), document.getElementById('raAlertsMenu'));
	wirePopover(document.getElementById('raUserBtn'), document.getElementById('raUserMenu'));
	wirePopover(document.getElementById('raThemePickerBtn'), document.getElementById('raThemeMenu'));

	document.querySelectorAll('[data-ra-popover-target]').forEach(function (btn) {
		var target = document.getElementById(btn.getAttribute('data-ra-popover-target'));
		btn.setAttribute('data-ra-popover-btn', '1');
		wirePopover(btn, target);
	});

	// 5. Mobile Secondary Navigation Dropdown
	document.querySelectorAll('[data-ra-mobile-filter]').forEach(function (wrap) {
		var trigger = wrap.querySelector('.ra-mobile-filter-trigger');
		var menu = wrap.querySelector('.ra-mobile-filter-menu');
		if (!trigger || !menu) return;
		trigger.addEventListener('click', function (e) {
			e.stopPropagation();
			var willOpen = !menu.classList.contains('is-open');
			closeAllPopovers();
			closeMobileFilters();
			if (willOpen) {
				menu.classList.add('is-open');
				trigger.setAttribute('aria-expanded', 'true');
			}
		});
	});

	// 6. Native <dialog> Modals (shared across ReAtrium & AIGIS)
	document.querySelectorAll('[data-ra-modal-open]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var target = document.getElementById(btn.getAttribute('data-ra-modal-open'));
			if (target && typeof target.showModal === 'function') {
				closeAllPopovers();
				target.showModal();
			}
		});
	});

	document.querySelectorAll('dialog.ra-modal').forEach(function (dialog) {
		dialog.querySelectorAll('[data-ra-modal-close]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				dialog.close();
			});
		});
		dialog.addEventListener('click', function (e) {
			if (e.target === dialog) dialog.close();
		});
		if (dialog.hasAttribute('data-ra-modal-auto-open') && typeof dialog.showModal === 'function') {
			dialog.showModal();
		}
	});

	// 7. Whole-Intranet Live Global Search
	var searchWrap = document.getElementById('raGlobalSearch');
	var searchInput = document.getElementById('raSearchInput');
	var searchDropdown = document.getElementById('raSearchDropdown');
	var searchClear = document.getElementById('raSearchClear');
	var searchKbd = document.getElementById('raSearchKbd');
	var searchTimer = null;

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function safeUrl(url) {
		var u = String(url || '').trim();
		if (/^(https?:\/\/|\/|#)/i.test(u)) return u;
		return '#';
	}

	function runSearch() {
		if (!searchWrap || !searchInput || !searchDropdown) return;
		var q = searchInput.value.trim();
		if (searchClear) searchClear.classList.toggle('is-visible', q.length > 0);
		if (searchKbd) searchKbd.style.display = q.length > 0 ? 'none' : '';

		if (q.length < 2) {
			searchDropdown.classList.remove('is-open');
			return;
		}

		var ajaxUrl = searchWrap.getAttribute('data-ajax-url');
		var nonce = searchWrap.getAttribute('data-nonce');
		var url = ajaxUrl + '?action=reatrium_portal_search&nonce=' + encodeURIComponent(nonce) + '&q=' + encodeURIComponent(q);

		fetch(url, { credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success || !res.data || !Array.isArray(res.data.groups)) {
					searchDropdown.classList.remove('is-open');
					return;
				}
				var groups = res.data.groups;
				if (!groups.length) {
					searchDropdown.innerHTML = '<div style="padding:12px;font-size:12.5px;color:var(--ra-muted);">No results for &ldquo;' + escapeHtml(q) + '&rdquo;</div>';
				} else {
					var html = '';
					groups.forEach(function (g) {
						html += '<div class="ra-search-group">' + escapeHtml(g.label) + ' (' + g.items.length + ')</div>';
						g.items.forEach(function (item) {
							html += '<a class="ra-search-item" href="' + escapeHtml(safeUrl(item.url)) + '"><span>' + escapeHtml(item.title) + '</span><span class="ra-search-meta">' + escapeHtml(item.meta || '') + '</span></a>';
						});
					});
					searchDropdown.innerHTML = html;
				}
				searchDropdown.classList.add('is-open');
			})
			.catch(function () {
				searchDropdown.classList.remove('is-open');
			});
	}

	if (searchInput) {
		searchInput.addEventListener('input', function () {
			clearTimeout(searchTimer);
			searchTimer = setTimeout(runSearch, 180);
		});
		searchInput.addEventListener('focus', function () {
			if (searchInput.value.trim().length >= 2) runSearch();
		});
	}
	if (searchClear && searchInput) {
		searchClear.addEventListener('click', function () {
			searchInput.value = '';
			searchClear.classList.remove('is-visible');
			if (searchKbd) searchKbd.style.display = '';
			if (searchDropdown) searchDropdown.classList.remove('is-open');
			searchInput.focus();
		});
	}

	// Global click & keyboard handlers
	document.addEventListener('click', function (e) {
		if (!e.target.closest('.ra-popover-anchor')) closeAllPopovers();
		if (!e.target.closest('[data-ra-mobile-filter]')) closeMobileFilters();
		if (searchWrap && !searchWrap.contains(e.target) && searchDropdown) {
			searchDropdown.classList.remove('is-open');
		}
	});

	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && searchInput) {
			e.preventDefault();
			searchInput.focus();
		} else if (e.key === 'Escape') {
			closeAllPopovers();
			closeMobileFilters();
			if (searchDropdown) searchDropdown.classList.remove('is-open');
		}
	});
})();
