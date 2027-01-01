/**
 * E-SAR (sarsip) Global Frontend Runtime
 * - Dark mode controller (pre-paint synced via localStorage)
 * - Collapsible desktop sidebar & mobile <dialog> drawer
 * - window.apiFetch(url, options) with automatic X-CSRF-Token header
 * - window.showToast(message, type, title) via SweetAlert2 (top-end)
 * - window.confirmAction({title, text, confirmText, cancelText, isDanger}): Promise<boolean>
 *
 * Strictly zero native browser alert / confirm / prompt calls.
 */
(function (global) {
  'use strict';

  const THEME_KEY = 'esar_theme';
  const SIDEBAR_KEY = 'esar_sidebar_min';
  const SIDEBAR_SCROLL_KEY = 'esar_sidebar_scroll';
  const SIDEBAR_GROUPS_KEY = 'esar_sidebar_groups';

  function getSavedSidebarGroups() {
    try {
      const raw = sessionStorage.getItem(SIDEBAR_GROUPS_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed.map(String) : [];
    } catch (err) {
      return [];
    }
  }

  function closeOtherSidebarGroups(nav, exceptDetails) {
    if (!nav) return;
    nav.querySelectorAll('details[data-sidebar-group]').forEach(function (el) {
      if (el !== exceptDetails && el.open) {
        el.open = false;
      }
    });
  }

  function saveDesktopSidebarGroups(preferredKey) {
    const desktopNav = document.querySelector('#app-sidebar [data-sidebar-nav]');
    if (!desktopNav) return;
    let openKey = typeof preferredKey === 'string' ? preferredKey : '';
    if (!openKey) {
      const openGroups = desktopNav.querySelectorAll('details[data-sidebar-group][open]');
      if (openGroups.length > 0) {
        openKey = openGroups[0].getAttribute('data-sidebar-group') || '';
      }
    }
    try {
      sessionStorage.setItem(SIDEBAR_GROUPS_KEY, JSON.stringify(openKey ? [openKey] : []));
    } catch (err) {
      // ignore storage errors in restricted contexts
    }
  }

  function syncMobileSidebarGroups() {
    const dialog = document.getElementById('mobile-sidebar-drawer');
    if (!dialog) return;
    const mobileNav = dialog.querySelector('[data-sidebar-nav]');
    if (!mobileNav) return;
    let chosenKey = '';
    const desktopNav = document.querySelector('#app-sidebar [data-sidebar-nav]');
    if (desktopNav) {
      const desktopOpen = desktopNav.querySelector('details[data-sidebar-group][open]');
      if (desktopOpen) {
        chosenKey = desktopOpen.getAttribute('data-sidebar-group') || '';
      }
    }
    if (!chosenKey) {
      const mobileActive = mobileNav.querySelector('details[data-sidebar-group][data-has-active="1"]');
      if (mobileActive) {
        chosenKey = mobileActive.getAttribute('data-sidebar-group') || '';
      }
    }
    if (!chosenKey) {
      const saved = getSavedSidebarGroups();
      if (saved.length > 0) {
        chosenKey = saved[0];
      }
    }
    mobileNav.querySelectorAll('details[data-sidebar-group]').forEach(function (el) {
      const key = el.getAttribute('data-sidebar-group') || '';
      el.open = (chosenKey !== '' && key === chosenKey);
    });
  }

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.content) {
      return meta.content;
    }
    return typeof global.CSRF_TOKEN === 'string' ? global.CSRF_TOKEN : '';
  }

  function isDarkMode() {
    return document.documentElement.classList.contains('dark');
  }

  function syncThemeIcons() {
    const dark = isDarkMode();
    document.querySelectorAll('[data-theme-icon-sun]').forEach(function (el) {
      el.classList.toggle('hidden', !dark);
    });
    document.querySelectorAll('[data-theme-icon-moon]').forEach(function (el) {
      el.classList.toggle('hidden', dark);
    });
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      btn.setAttribute('title', dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
    });
  }

  function toggleAppTheme() {
    const nextDark = !isDarkMode();
    document.documentElement.classList.toggle('dark', nextDark);
    try {
      localStorage.setItem(THEME_KEY, nextDark ? 'dark' : 'light');
    } catch (err) {
      // ignore storage errors in restricted contexts
    }
    syncThemeIcons();
    return nextDark;
  }

  function toggleDesktopSidebar() {
    const minimized = document.documentElement.classList.toggle('sidebar-minimized');
    try {
      localStorage.setItem(SIDEBAR_KEY, minimized ? '1' : '0');
    } catch (err) {
      // ignore storage errors
    }
    document.querySelectorAll('[data-sidebar-collapse]').forEach(function (btn) {
      btn.setAttribute('aria-expanded', minimized ? 'false' : 'true');
    });
    return minimized;
  }

  function revealActiveNavLinkInstant(nav) {
    if (!nav) return;
    const active = nav.querySelector('.sidebar-link-active');
    if (!active) return;
    nav.style.scrollBehavior = 'auto';
    const navRect = nav.getBoundingClientRect();
    const linkRect = active.getBoundingClientRect();
    if (navRect.height > 0 && (linkRect.top < navRect.top + 8 || linkRect.bottom > navRect.bottom - 8)) {
      nav.scrollTop += (linkRect.top - navRect.top) - Math.max(0, (navRect.height - linkRect.height) / 2);
    }
    if (typeof global.requestAnimationFrame === 'function') {
      global.requestAnimationFrame(function () {
        nav.style.scrollBehavior = '';
      });
    } else {
      nav.style.scrollBehavior = '';
    }
  }

  function openMobileSidebar() {
    const dialog = document.getElementById('mobile-sidebar-drawer');
    if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
      syncMobileSidebarGroups();
      dialog.showModal();
      const mobileNav = dialog.querySelector('[data-sidebar-nav]');
      revealActiveNavLinkInstant(mobileNav);
    }
  }

  function closeMobileSidebar() {
    const dialog = document.getElementById('mobile-sidebar-drawer');
    if (dialog && dialog.open && typeof dialog.close === 'function') {
      dialog.close();
    }
  }

  function getToastTarget() {
    const openDialogs = document.querySelectorAll('dialog[open]');
    return openDialogs.length > 0 ? openDialogs[openDialogs.length - 1] : document.body;
  }

  function showToast(message, type, title) {
    const safeType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
    const text = String(message || '');
    const heading = String(title || '');
    const toastTarget = getToastTarget();
    const isInDialog = toastTarget && toastTarget.tagName === 'DIALOG';

    if (typeof global.Swal !== 'undefined' && typeof global.Swal.mixin === 'function') {
      const dark = isDarkMode();
      const Toast = global.Swal.mixin({
        toast: true,
        target: toastTarget,
        position: 'top-end',
        showConfirmButton: false,
        timer: safeType === 'error' ? 4800 : 3500,
        timerProgressBar: true,
        background: dark ? '#0f172a' : '#ffffff',
        color: dark ? '#f1f5f9' : '#1e293b',
        didOpen: function (toastEl) {
          toastEl.addEventListener('mouseenter', global.Swal.stopTimer);
          toastEl.addEventListener('mouseleave', global.Swal.resumeTimer);
          if (isInDialog) {
            toastTarget.addEventListener('close', function () {
              const container = toastEl.closest('.swal2-container');
              if (container && container.parentNode === toastTarget) {
                document.body.appendChild(container);
              }
            }, { once: true });
          }
        },
      });
      return Toast.fire({
        icon: safeType,
        title: heading || text,
        text: heading ? text : undefined,
      });
    }

    // Accessible DOM fallback if SweetAlert2 script failed to load
    let container = toastTarget.querySelector(':scope > #esar-toast-fallback') || document.getElementById('esar-toast-fallback');
    if (!container) {
      container = document.createElement('div');
      container.id = 'esar-toast-fallback';
      container.setAttribute('role', 'status');
      container.setAttribute('aria-live', 'polite');
      container.className = 'fixed right-4 top-4 z-50 flex flex-col gap-2 max-w-sm';
    }
    if (container.parentNode !== toastTarget) {
      toastTarget.appendChild(container);
    }
    const item = document.createElement('div');
    item.className = 'rounded-lg border px-4 py-3 text-sm shadow-lg bg-white text-slate-800 border-slate-200 dark:bg-slate-900 dark:text-slate-100 dark:border-slate-700';
    if (heading) {
      const h = document.createElement('div');
      h.className = 'font-semibold';
      h.textContent = heading;
      item.appendChild(h);
    }
    const b = document.createElement('div');
    b.textContent = text;
    item.appendChild(b);
    container.appendChild(item);
    global.setTimeout(function () {
      if (item.parentNode) {
        item.parentNode.removeChild(item);
      }
    }, 3600);
    return Promise.resolve();
  }

  function confirmAction(opts) {
    const options = opts || {};
    const title = String(options.title || 'Konfirmasi Tindakan');
    const text = String(options.text || 'Apakah Anda yakin ingin melanjutkan?');
    const confirmText = String(options.confirmText || 'Ya, Lanjutkan');
    const cancelText = String(options.cancelText || 'Batal');
    const isDanger = Boolean(options.isDanger);

    if (typeof global.Swal === 'undefined' || typeof global.Swal.fire !== 'function') {
      return Promise.resolve(false);
    }

    const dark = isDarkMode();
    return global.Swal.fire({
      title: title,
      text: text,
      icon: isDanger ? 'warning' : 'question',
      showCancelButton: true,
      confirmButtonText: confirmText,
      cancelButtonText: cancelText,
      reverseButtons: true,
      focusCancel: isDanger,
      background: dark ? '#0f172a' : '#ffffff',
      color: dark ? '#f1f5f9' : '#0f172a',
      confirmButtonColor: isDanger ? '#dc2626' : '#ea580c',
      cancelButtonColor: dark ? '#334155' : '#64748b',
    }).then(function (result) {
      return Boolean(result && result.isConfirmed);
    });
  }

  function apiFetch(url, options) {
    const opts = Object.assign({}, options || {});
    const method = String(opts.method || 'GET').toUpperCase();
    const headers = new Headers(opts.headers || {});

    if (!headers.has('X-Requested-With')) {
      headers.set('X-Requested-With', 'XMLHttpRequest');
    }
    if (!headers.has('Accept')) {
      headers.set('Accept', 'application/json');
    }

    const csrf = getCsrfToken();
    if (csrf && method !== 'GET' && method !== 'HEAD') {
      headers.set('X-CSRF-Token', csrf);
    }

    if (
      opts.body &&
      typeof opts.body === 'object' &&
      !(opts.body instanceof FormData) &&
      !(opts.body instanceof URLSearchParams) &&
      !(opts.body instanceof Blob)
    ) {
      if (!headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
      }
      opts.body = JSON.stringify(opts.body);
    }

    opts.method = method;
    opts.headers = headers;
    if (!opts.credentials) {
      opts.credentials = 'same-origin';
    }

    return fetch(url, opts);
  }

  function renderFlashMessages() {
    const el = document.getElementById('flashMessages');
    if (!el) return;
    let items = [];
    try {
      const raw = (el.textContent || '').trim();
      if (raw !== '') {
        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed)) {
          items = parsed;
        }
      }
    } catch (err) {
      return;
    }

    items.forEach(function (item, idx) {
      if (!item || !item.message) return;
      global.setTimeout(function () {
        showToast(item.message, item.type || 'info', item.title || '');
      }, idx * 250);
    });
  }

  function bindGlobalUi() {
    syncThemeIcons();

    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', toggleAppTheme);
    });

    document.querySelectorAll('[data-sidebar-collapse]').forEach(function (btn) {
      btn.addEventListener('click', toggleDesktopSidebar);
    });

    document.querySelectorAll('[data-mobile-menu-open]').forEach(function (btn) {
      btn.addEventListener('click', openMobileSidebar);
    });

    document.querySelectorAll('[data-mobile-menu-close]').forEach(function (btn) {
      btn.addEventListener('click', closeMobileSidebar);
    });

    const mobileDialog = document.getElementById('mobile-sidebar-drawer');
    if (mobileDialog) {
      mobileDialog.addEventListener('click', function (e) {
        if (e.target === mobileDialog) {
          closeMobileSidebar();
        }
      });
    }

    // Header user profile & logout dropdown
    const userMenu = document.getElementById('header-user-menu');
    const userMenuBtn = userMenu ? userMenu.querySelector('[data-user-menu-toggle]') : null;
    const userMenuPanel = document.getElementById('header-user-menu-panel');
    const userMenuChevron = userMenu ? userMenu.querySelector('[data-user-menu-chevron]') : null;

    function setUserMenuOpen(open) {
      if (!userMenuBtn || !userMenuPanel) return;
      userMenuPanel.classList.toggle('hidden', !open);
      userMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (userMenuChevron) {
        userMenuChevron.classList.toggle('rotate-180', open);
      }
    }

    if (userMenu && userMenuBtn && userMenuPanel) {
      userMenuBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = !userMenuPanel.classList.contains('hidden');
        setUserMenuOpen(!isOpen);
      });

      document.addEventListener('click', function (e) {
        if (!userMenuPanel.classList.contains('hidden') && !userMenu.contains(e.target)) {
          setUserMenuOpen(false);
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !userMenuPanel.classList.contains('hidden')) {
          setUserMenuOpen(false);
          userMenuBtn.focus();
        }
      });
    }

    // Persist desktop sidebar scroll position & enforce exclusive accordion behavior (desktop + mobile)
    function applyImmediateActiveLink(nav, link) {
      if (!nav || !link) return;
      nav.querySelectorAll('.sidebar-link-active').forEach(function (el) {
        el.classList.remove('sidebar-link-active');
        el.removeAttribute('aria-current');
      });
      link.classList.add('sidebar-link-active');
      link.setAttribute('aria-current', 'page');
      nav.querySelectorAll('details[data-sidebar-group]').forEach(function (group) {
        group.removeAttribute('data-has-active');
        const summary = group.querySelector(':scope > .sidebar-group-summary');
        if (summary) summary.classList.remove('sidebar-group-summary-active');
      });
      const parentGroup = link.closest('details[data-sidebar-group]');
      if (parentGroup) {
        parentGroup.setAttribute('data-has-active', '1');
        parentGroup.open = true;
        closeOtherSidebarGroups(nav, parentGroup);
        const summary = parentGroup.querySelector(':scope > .sidebar-group-summary');
        if (summary) summary.classList.add('sidebar-group-summary-active');
      } else {
        closeOtherSidebarGroups(nav, null);
      }
    }

    const desktopNav = document.querySelector('#app-sidebar [data-sidebar-nav]');
    if (desktopNav) {
      function saveDesktopSidebarScroll() {
        try {
          sessionStorage.setItem(
            SIDEBAR_SCROLL_KEY,
            String(Math.max(0, Math.round(desktopNav.scrollTop)))
          );
        } catch (err) {
          // ignore storage errors in restricted contexts
        }
      }
      desktopNav.addEventListener('scroll', saveDesktopSidebarScroll, { passive: true });
      desktopNav.addEventListener('toggle', function (e) {
        const target = e.target;
        if (!target || typeof target.matches !== 'function' || !target.matches('details[data-sidebar-group]')) return;
        if (target.open) {
          closeOtherSidebarGroups(desktopNav, target);
        }
        if (document.documentElement.classList.contains('sidebar-minimized')) return;
        saveDesktopSidebarGroups(target.open ? (target.getAttribute('data-sidebar-group') || '') : undefined);
      }, { capture: true });
      desktopNav.addEventListener('click', function (e) {
        const summary = e.target && typeof e.target.closest === 'function'
          ? e.target.closest('.sidebar-group-summary')
          : null;
        if (summary && document.documentElement.classList.contains('sidebar-minimized')) {
          e.preventDefault();
          const details = summary.closest('details[data-sidebar-group]');
          toggleDesktopSidebar();
          if (details) {
            closeOtherSidebarGroups(desktopNav, details);
            details.open = true;
            saveDesktopSidebarGroups(details.getAttribute('data-sidebar-group') || '');
          }
          return;
        }
        const clickedLink = e.target && typeof e.target.closest === 'function'
          ? e.target.closest('a.sidebar-link')
          : null;
        if (clickedLink) {
          applyImmediateActiveLink(desktopNav, clickedLink);
          const parentGroup = clickedLink.closest('details[data-sidebar-group]');
          saveDesktopSidebarGroups(parentGroup ? (parentGroup.getAttribute('data-sidebar-group') || '') : '');
          saveDesktopSidebarScroll();
        }
      });
      global.addEventListener('pagehide', saveDesktopSidebarScroll);
    }

    const mobileNav = document.querySelector('#mobile-sidebar-drawer [data-sidebar-nav]');
    if (mobileNav) {
      mobileNav.addEventListener('toggle', function (e) {
        const target = e.target;
        if (!target || typeof target.matches !== 'function' || !target.matches('details[data-sidebar-group]')) return;
        if (target.open) {
          closeOtherSidebarGroups(mobileNav, target);
        }
      }, { capture: true });
      mobileNav.addEventListener('click', function (e) {
        const clickedLink = e.target && typeof e.target.closest === 'function'
          ? e.target.closest('a.sidebar-link')
          : null;
        if (clickedLink) {
          applyImmediateActiveLink(mobileNav, clickedLink);
          const parentGroup = clickedLink.closest('details[data-sidebar-group]');
          saveDesktopSidebarGroups(parentGroup ? (parentGroup.getAttribute('data-sidebar-group') || '') : '');
        }
      });
    }

    // Global close delegation for <dialog> buttons flagged with [data-dialog-close]
    document.addEventListener('click', function (e) {
      const closeBtn = e.target && typeof e.target.closest === 'function'
        ? e.target.closest('[data-dialog-close]')
        : null;
      if (!closeBtn) return;
      const dlg = closeBtn.closest('dialog');
      if (dlg && dlg.open) {
        dlg.close();
      }
    });

    // Intercept forms flagged with data-confirm or data-confirm-text for SweetAlert2 confirmation
    document.addEventListener('submit', function (e) {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      if (form.dataset.confirmAccepted === '1' || form.dataset.confirmed === '1') return;

      const hasLegacyConfirm = form.hasAttribute('data-confirm');
      const hasTitleTextConfirm = form.hasAttribute('data-confirm-text');
      const confirmMsg = hasLegacyConfirm
        ? form.getAttribute('data-confirm')
        : form.getAttribute('data-confirm-text');
      if (!confirmMsg) return;

      const hasDangerAttr = form.hasAttribute('data-confirm-danger');
      const isDanger = hasDangerAttr
        ? form.getAttribute('data-confirm-danger') === '1'
        : hasTitleTextConfirm;

      e.preventDefault();
      confirmAction({
        title: form.getAttribute('data-confirm-title') || 'Konfirmasi',
        text: confirmMsg,
        confirmText: form.getAttribute('data-confirm-ok') || form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan',
        isDanger: isDanger,
      }).then(function (ok) {
        if (ok) {
          form.dataset.confirmAccepted = '1';
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    });

    renderFlashMessages();

    // UI-side read-only / no-delete enforcement (server-side Router remains authoritative)
    (function enforceUiPermissions() {
      const body = document.body;
      if (!body) return;
      const canEdit = body.getAttribute('data-perm-edit') !== '0';
      const canDelete = body.getAttribute('data-perm-delete') !== '0';
      if (canEdit && canDelete) return;

      const deleteActionRe = /[?&]action=([a-z0-9_]*(?:_delete|_purge|batal_ttd_qr|backup_restore_run|pengadaan_template_reset)[a-z0-9_]*)\b/i;
      const editActionRe = /[?&]action=([a-z0-9_]*(?:_store|_update|_import|_upload|_approve|_status|_generate|_provision|_merge|_split|_extend_retention|_tutup|_buka|_sahkan|_assign_doc|_remove_doc|_restore|_bulk_tmt|proses_ttd|sptjm_update|backup_db|backup_file|pengaturan_update|user_reset_password|ai_test_connection|canvas_save|canvas_reset)[a-z0-9_]*)\b/i;
      const editPageRe = /[?&]page=(input_arsip|tambah_user|edit_user|edit_dokumen|form_ttd|input_cuti|edit_cuti|sppd_form|pengadaan_kontrak_form|pengadaan_template_add|pengadaan_template_edit)\b/i;

      document.querySelectorAll('form[action]').forEach(function (form) {
        const act = form.getAttribute('action') || '';
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'POST') return;
        if (/[?&]action=(logout|profil_update|profil_password|set_active_year)\b/i.test(act)) return;

        if (!canDelete && deleteActionRe.test(act)) {
          form.classList.add('hidden');
          form.querySelectorAll('button, input[type="submit"]').forEach(function (el) { el.disabled = true; });
        } else if (!canEdit && editActionRe.test(act)) {
          form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (el) {
            el.disabled = true;
            el.classList.add('opacity-50', 'cursor-not-allowed');
            el.setAttribute('title', 'Akses Lihat Saja (read-only)');
          });
        }
      });

      if (!canEdit) {
        document.querySelectorAll('a[href]').forEach(function (link) {
          const href = link.getAttribute('href') || '';
          if (editPageRe.test(href)) {
            link.classList.add('hidden');
          }
        });
      }
      if (!canDelete) {
        document.querySelectorAll('[data-perm-action="delete"]').forEach(function (el) {
          el.classList.add('hidden');
        });
      }
    })();

    // Lightweight navigation progress bar
    (function initNavigationFeedback() {
      const progressBar = document.getElementById('app-nav-progress');

      function resetNavFeedback() {
        if (progressBar) {
          progressBar.classList.remove('is-loading', 'is-finishing');
        }
      }

      function isExcludedHref(urlObj) {
        const q = (urlObj.search || '').toLowerCase();
        const p = (urlObj.pathname || '').toLowerCase();
        return (
          q.indexOf('action=file_view') !== -1 ||
          q.indexOf('export') !== -1 ||
          q.indexOf('download') !== -1 ||
          q.indexOf('cetak_') !== -1 ||
          p.endsWith('.pdf') ||
          p.endsWith('.csv') ||
          p.endsWith('.xlsx') ||
          p.endsWith('.zip')
        );
      }

      function startNavFeedback() {
        if (progressBar) {
          progressBar.classList.remove('is-finishing');
          progressBar.classList.add('is-loading');
        }
      }

      global.addEventListener('pageshow', resetNavFeedback);

      document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target && typeof e.target.closest === 'function' ? e.target.closest('a[href]') : null;
        if (!link) return;
        if (link.hasAttribute('download')) return;
        const target = (link.getAttribute('target') || '').trim().toLowerCase();
        if (target && target !== '_self') return;
        const rawHref = (link.getAttribute('href') || '').trim();
        if (
          !rawHref ||
          rawHref.startsWith('#') ||
          rawHref.startsWith('mailto:') ||
          rawHref.startsWith('tel:') ||
          rawHref.startsWith('javascript:')
        ) {
          return;
        }
        let dest;
        try {
          dest = new URL(link.href, global.location.href);
        } catch (err) {
          return;
        }
        if (dest.origin !== global.location.origin) return;
        if (
          dest.pathname === global.location.pathname &&
          dest.search === global.location.search
        ) {
          return;
        }
        if (isExcludedHref(dest)) return;
        startNavFeedback();
      });

      document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.method || 'GET').toUpperCase() !== 'GET') return;
        const target = (form.getAttribute('target') || '').trim().toLowerCase();
        if (target && target !== '_self') return;
        let dest;
        try {
          dest = new URL(form.action || global.location.href, global.location.href);
        } catch (err) {
          return;
        }
        if (dest.origin !== global.location.origin || isExcludedHref(dest)) return;
        startNavFeedback();
      });
    })();

    // Copy-to-clipboard delegation for quick copy buttons (e.g. latest letter number)
    document.addEventListener('click', function (e) {
      const btn = e.target && typeof e.target.closest === 'function'
        ? e.target.closest('[data-copy-text]')
        : null;
      if (!btn) return;
      const text = btn.getAttribute('data-copy-text') || '';
      if (!text) return;
      const label = btn.getAttribute('data-copy-label') || 'Nomor surat disalin ke clipboard.';

      function notifySuccess() {
        showToast(label, 'success');
      }

      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(text).then(notifySuccess).catch(function () {
          const ta = document.createElement('textarea');
          ta.value = text;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          try {
            document.execCommand('copy');
            notifySuccess();
          } catch (err) {}
          document.body.removeChild(ta);
        });
      } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
          document.execCommand('copy');
          notifySuccess();
        } catch (err) {}
        document.body.removeChild(ta);
      }
    });
  }

  global.apiFetch = apiFetch;
  global.showToast = showToast;
  global.confirmAction = confirmAction;
  global.toggleAppTheme = toggleAppTheme;
  global.toggleDesktopSidebar = toggleDesktopSidebar;
  global.openMobileSidebar = openMobileSidebar;
  global.closeMobileSidebar = closeMobileSidebar;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindGlobalUi);
  } else {
    bindGlobalUi();
  }
})(window);
