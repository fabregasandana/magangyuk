import '@fontsource-variable/plus-jakarta-sans';
import { renderIcons } from './icons';
import { initAnimeText, initAnimeMotion } from './animations/anime';

const root = document.documentElement;
const desktop = window.matchMedia('(min-width: 1024px)');
const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
const focusableSelector = 'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]), select:not(:disabled), textarea:not(:disabled), [tabindex="0"]';

function persist(key, value) {
    try { localStorage.setItem(key, value); } catch { /* Preferences remain usable without storage. */ }
}

function syncThemeButtons() {
    const dark = root.dataset.theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const label = dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', String(dark));
    });
}

function applyTheme(theme) {
    if (!['light', 'dark'].includes(theme)) return;
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    syncThemeButtons();
    document.dispatchEvent(new CustomEvent('theme:change', { detail: { theme } }));
}

function trapFocus(event, container) {
    if (event.key !== 'Tab') return;
    const items = [...container.querySelectorAll(focusableSelector)].filter((item) => item.getClientRects().length && !item.closest('[inert]'));
    if (!items.length) { event.preventDefault(); container.focus(); return; }
    const first = items[0];
    const last = items.at(-1);
    if (event.shiftKey && (document.activeElement === first || !items.includes(document.activeElement))) {
        event.preventDefault(); last.focus();
    } else if (!event.shiftKey && (document.activeElement === last || !items.includes(document.activeElement))) {
        event.preventDefault(); first.focus();
    }
}

function initNavigation() {
    const sidebar = document.getElementById('app-sidebar');
    if (!sidebar) return;
    let trigger;
    let hovered = false;
    root.dataset.sidebarCollapsed ??= 'true';
    const pinButton = sidebar.querySelector('[data-sidebar-pin]');
    const background = [...document.querySelectorAll('.app-header, .dashboard-main, .bottom-nav')];
    const sync = () => {
        const open = root.dataset.navigationOpen === 'true';
        const pinned = root.dataset.sidebarCollapsed === 'false';
        const expanded = desktop.matches ? pinned || hovered || sidebar.contains(document.activeElement) : open;
        sidebar.dataset.expanded = String(expanded);
        // Konten ikut bergeser bila sidebar melebar, jadi tidak ada area tertimpa.
        root.dataset.sidebarExpanded = String(expanded && desktop.matches);
        document.querySelectorAll('[data-navigation-toggle]').forEach((button) => {
            button.setAttribute('aria-expanded', String(expanded));
            button.setAttribute('aria-label', desktop.matches ? (expanded ? 'Ringkas navigasi' : 'Perluas navigasi') : 'Buka semua menu');
        });
        if (pinButton) {
            const label = pinned ? 'Lepas sematan menu' : 'Sematkan menu';
            pinButton.setAttribute('aria-pressed', String(pinned));
            pinButton.setAttribute('aria-expanded', String(expanded));
            pinButton.setAttribute('aria-label', label);
            pinButton.setAttribute('title', label);
            pinButton.querySelector('span').textContent = label;
        }
    };
    sidebar.addEventListener('pointerenter', (event) => {
        hovered = event.pointerType !== 'touch' && desktop.matches;
        sync();
    });
    sidebar.addEventListener('pointerleave', () => { hovered = false; sync(); });
    sidebar.addEventListener('focusin', sync);
    sidebar.addEventListener('focusout', () => queueMicrotask(sync));
    pinButton?.addEventListener('click', (event) => {
        root.dataset.sidebarCollapsed = String(root.dataset.sidebarCollapsed === 'false');
        persist('komdigi-sidebar-pinned', String(root.dataset.sidebarCollapsed === 'false'));
        if (event.detail > 0) pinButton.blur();
        sync();
    });
    const close = () => {
        root.dataset.navigationOpen = 'false';
        sidebar.removeAttribute('role');
        sidebar.removeAttribute('aria-modal');
        background.forEach((el) => { el.inert = false; });
        document.body.style.overflow = '';
        sync();
        trigger?.focus();
    };
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-navigation-toggle]');
        if (toggle) {
            if (desktop.matches) {
                root.dataset.sidebarCollapsed = String(root.dataset.sidebarCollapsed === 'false');
                persist('komdigi-sidebar-pinned', String(root.dataset.sidebarCollapsed === 'false'));
            } else {
                trigger = toggle;
                root.dataset.navigationOpen = 'true';
                sidebar.setAttribute('role', 'dialog');
                sidebar.setAttribute('aria-modal', 'true');
                background.forEach((el) => { el.inert = true; });
                document.body.style.overflow = 'hidden';
                sidebar.querySelector('[data-navigation-close]')?.focus();
            }
            sync();
        }
        if (event.target.closest('[data-navigation-close]')) close();
    });
    document.addEventListener('keydown', (event) => {
        if (root.dataset.navigationOpen !== 'true') return;
        if (event.key === 'Escape') close();
        trapFocus(event, sidebar);
    });
    desktop.addEventListener('change', () => { hovered = false; close(); sync(); });
    sync();
}

function initDialogAccessibility() {
    if (!document.body.classList.contains('dashboard-body')) return;
    const dialogs = new Set([...document.querySelectorAll('.modal-overlay')].map((overlay) => overlay.closest('.fixed')).filter(Boolean));
    const attendance = document.getElementById('modal-absen');
    if (attendance) dialogs.add(attendance);
    let active = null;
    let returnFocus = null;
    const savedInert = new Map();

    const restoreBackground = () => {
        savedInert.forEach((value, el) => { el.inert = value; });
        savedInert.clear();
        document.body.style.overflow = '';
    };
    const sync = () => {
        const open = [...dialogs].find((dialog) => !dialog.classList.contains('hidden')) ?? null;
        dialogs.forEach((dialog) => dialog.setAttribute('aria-hidden', String(dialog !== open)));
        if (open === active) return;
        restoreBackground();
        if (open) {
            if (!active) returnFocus = document.activeElement;
            [...document.body.children].filter((el) => el !== open && !['SCRIPT', 'STYLE'].includes(el.tagName)).forEach((el) => {
                savedInert.set(el, el.inert);
                el.inert = true;
            });
            document.body.style.overflow = 'hidden';
            const target = [...open.querySelectorAll(focusableSelector)].find((el) => el.getClientRects().length);
            (target ?? open).focus();
        } else {
            returnFocus?.focus();
        }
        active = open;
    };
    dialogs.forEach((dialog, index) => {
        // Fixed dialogs must not inherit a blurred or transformed containing block.
        document.body.append(dialog);
        dialog.dataset.uiDialog = '';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('tabindex', '-1');
        const title = dialog.querySelector('h2, h3, [data-modal-title-slot]');
        if (title) {
            title.id ||= `dialog-heading-${index}`;
            dialog.setAttribute('aria-labelledby', title.id);
        }
        new MutationObserver(sync).observe(dialog, { attributes: true, attributeFilter: ['class'] });
    });
    document.addEventListener('keydown', (event) => { if (active) trapFocus(event, active); });
    sync();
}

/**
 * Tombol simpan pada semua form ter-disable sampai isian wajibnya lengkap.
 * Form GET (filter) dan form aksi sekali-klik (hanya hidden input) dikecualikan.
 * Field di dalam modal tetap dihitung walau belum tampil, karena tiap modal
 * memiliki form sendiri dan baru dikirim saat modal dibuka.
 */
function initFormGuard() {
    const editableSelector = [
        'input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]):not([type="image"])',
        'select',
        'textarea',
    ].join(', ');
    const refreshers = [];

    const isFilled = (field) => {
        if (field.type === 'checkbox') return field.checked;
        if (field.type === 'radio') {
            return [...(field.form?.elements ?? [])].some((el) =>
                el.type === 'radio' && el.name === field.name && el.checked,
            );
        }
        if (field.type === 'file') return Boolean(field.files?.length);
        return String(field.value ?? '').trim() !== '';
    };

    const update = (form, fields, buttons) => {
        const active = fields.filter((field) => !field.disabled);
        const required = active.filter((field) => field.required);
        // Form dengan field wajib: semua wajib harus terisi. Tanpa field wajib:
        // cukup satu isian terisi supaya tombol tidak terkunci selamanya.
        const lengkap = required.length > 0
            ? required.every(isFilled)
            : active.some(isFilled);
        buttons.forEach((btn) => { btn.disabled = !lengkap; });
    };

    document.querySelectorAll('form[method="post" i], form:not([method])').forEach((form) => {
        if (form.dataset.noGuard !== undefined || form.hasAttribute('data-guarded')) return;

        const buttons = [...form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])')];
        if (buttons.length === 0) return;

        const fields = [...form.querySelectorAll(editableSelector)];
        // Form tanpa isian yang bisa diedit (aksi sekali-klik) tidak diguard.
        if (fields.length === 0) return;

        form.dataset.guarded = '';
        const refresh = () => update(form, fields, buttons);
        form.addEventListener('input', refresh);
        form.addEventListener('change', refresh);
        form.addEventListener('reset', () => window.setTimeout(refresh));
        refreshers.push(refresh);
        refresh();
    });

    const refreshAll = () => refreshers.forEach((refresh) => refresh());
    // Modal mengisi nilai lewat JavaScript (tanpa event input), dan tombol Edit
    // profil mengaktifkan field yang sebelumnya disabled. Keduanya perlu
    // memicu hitung ulang.
    document.addEventListener('form:guard-refresh', refreshAll);
    document.addEventListener('click', () => queueMicrotask(refreshAll));
}

/**
 * Dropdown kustom untuk semua <select> di area dashboard. Select asli tetap
 * terpasang di form (nilai, name, required, event change) tetapi visualnya
 * diganti tombol + panel listbox agar menu tidak memakai popup bawaan OS.
 */
function initCustomSelects() {
    if (!document.body.classList.contains('dashboard-body')) return;

    let activeInstance = null;
    let counter = 0;
    let observerQueued = false;
    const pendingNodes = new Set();

    const enhance = (select) => {
        if (!(select instanceof HTMLSelectElement)) return;
        if (select.multiple || select.size > 1) return;
        if (select.dataset.customSelectInit !== undefined) return;
        if (select.closest('.custom-select')) return;

        select.dataset.customSelectInit = 'true';

        const wrapper = document.createElement('div');
        wrapper.className = `custom-select ${select.getAttribute('class') ?? ''}`.trim();
        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.className = 'custom-select-native';
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'custom-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const label = document.createElement('span');
        label.className = 'custom-select-label';
        trigger.appendChild(label);
        wrapper.appendChild(trigger);

        const listboxId = `custom-select-menu-${counter++}`;
        let menu = null;
        let optionEls = [];
        let optionIndices = [];
        let isOpen = false;
        let activeIndex = -1;

        const syncLabel = () => {
            const selected = select.options[select.selectedIndex];
            label.textContent = selected ? selected.textContent.trim() : '';
            trigger.disabled = select.disabled;
            wrapper.classList.toggle('is-disabled', select.disabled);
        };

        const setActive = (index) => {
            if (!optionEls.length) return;
            let next = Math.max(0, Math.min(index, optionEls.length - 1));
            if (optionEls[next].disabled) {
                let found = -1;
                for (let i = next; i < optionEls.length; i += 1) {
                    if (!optionEls[i].disabled) { found = i; break; }
                }
                if (found === -1) {
                    for (let i = next; i >= 0; i -= 1) {
                        if (!optionEls[i].disabled) { found = i; break; }
                    }
                }
                if (found === -1) return;
                next = found;
            }
            activeIndex = next;
            optionEls.forEach((el, i) => el.classList.toggle('is-active', i === activeIndex));
            const activeEl = optionEls[activeIndex];
            trigger.setAttribute('aria-activedescendant', activeEl.id);
            if (isOpen && menu) {
                const top = activeEl.offsetTop;
                const bottom = top + activeEl.offsetHeight;
                if (top < menu.scrollTop) menu.scrollTop = top - 4;
                else if (bottom > menu.scrollTop + menu.clientHeight) {
                    menu.scrollTop = bottom - menu.clientHeight + 4;
                }
            }
        };

        const moveActive = (delta) => {
            if (!optionEls.length) return;
            let next = activeIndex;
            for (let step = 0; step < optionEls.length; step += 1) {
                next = (next + delta + optionEls.length) % optionEls.length;
                if (!optionEls[next].disabled) { setActive(next); break; }
            }
        };

        const positionMenu = () => {
            if (!menu) return;
            const rect = wrapper.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            const viewportHeight = window.innerHeight;
            const gap = 6;
            menu.style.width = `${Math.min(Math.max(rect.width, 180), viewportWidth - 16)}px`;
            menu.style.left = `${Math.max(8, Math.min(rect.left, viewportWidth - menu.offsetWidth - 8))}px`;
            const menuHeight = menu.offsetHeight;
            const spaceBelow = viewportHeight - rect.bottom;
            const openUp = spaceBelow < menuHeight + gap + 8 && rect.top > menuHeight + gap + 8;
            menu.style.top = openUp
                ? `${Math.max(8, rect.top - menuHeight - gap)}px`
                : `${Math.min(viewportHeight - menuHeight - 8, rect.bottom + gap)}px`;
        };

        const close = (restoreFocus = false) => {
            if (!isOpen) return;
            isOpen = false;
            menu?.remove();
            menu = null;
            optionEls = [];
            optionIndices = [];
            activeIndex = -1;
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-activedescendant');
            if (activeInstance === api) activeInstance = null;
            if (restoreFocus) trigger.focus();
        };

        const choose = (index) => {
            const option = select.options[index];
            if (!option || option.disabled) return;
            const previous = select.selectedIndex;
            select.selectedIndex = index;
            syncLabel();
            close(true);
            if (previous !== index) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        const open = () => {
            if (select.disabled || isOpen || !select.options.length) return;
            activeInstance?.close(false);
            syncLabel();

            menu = document.createElement('div');
            menu.className = 'custom-select-menu';
            menu.id = listboxId;
            menu.setAttribute('role', 'listbox');
            trigger.setAttribute('aria-controls', listboxId);

            optionEls = [];
            optionIndices = [];
            [...select.options].forEach((option, index) => {
                if (option.hidden) return;
                const itemIndex = optionEls.length;
                const item = document.createElement('button');
                item.type = 'button';
                item.tabIndex = -1;
                item.id = `${listboxId}-opt-${itemIndex}`;
                item.className = 'custom-select-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(index === select.selectedIndex));
                item.disabled = option.disabled;

                const text = document.createElement('span');
                text.textContent = option.textContent.trim();
                const check = document.createElement('span');
                check.className = 'custom-select-option-check';
                check.setAttribute('aria-hidden', 'true');
                check.textContent = '✓';
                item.append(text, check);

                item.addEventListener('click', (event) => {
                    event.stopPropagation();
                    choose(index);
                });
                item.addEventListener('pointermove', () => {
                    if (!item.disabled) setActive(itemIndex);
                });
                menu.appendChild(item);
                optionEls.push(item);
                optionIndices.push(index);
            });

            document.body.appendChild(menu);
            isOpen = true;
            trigger.setAttribute('aria-expanded', 'true');
            activeInstance = api;
            positionMenu();
            const selectedPosition = optionIndices.indexOf(select.selectedIndex);
            setActive(selectedPosition >= 0 ? selectedPosition : 0);
        };

        const api = {
            wrapper,
            get menu() { return menu; },
            close,
            position: positionMenu,
        };

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            if (isOpen) close(true);
            else open();
        });

        trigger.addEventListener('keydown', (event) => {
            if (select.disabled) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!isOpen) open();
                else moveActive(event.key === 'ArrowDown' ? 1 : -1);
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (isOpen) choose(activeIndex);
                else open();
            } else if (event.key === 'Escape' && isOpen) {
                event.preventDefault();
                close(true);
            } else if (event.key === 'Home' && isOpen) {
                event.preventDefault();
                setActive(0);
            } else if (event.key === 'End' && isOpen) {
                event.preventDefault();
                setActive(optionEls.length - 1);
            } else if (event.key === 'Tab' && isOpen) {
                close(false);
            }
        });

        select.addEventListener('change', syncLabel);
        select.form?.addEventListener('reset', () => queueMicrotask(syncLabel));
        new MutationObserver(() => {
            syncLabel();
            if (select.disabled) close(false);
        }).observe(select, { attributes: true, attributeFilter: ['disabled'] });

        // Samakan label saat nilai diubah lewat JavaScript (mis. modal edit admin
        // atau tombol periode), karena tidak selalu ada event change/input.
        const valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        if (valueDescriptor?.get && valueDescriptor?.set) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get() { return valueDescriptor.get.call(this); },
                set(next) {
                    valueDescriptor.set.call(this, next);
                    syncLabel();
                },
            });
        }

        const ariaLabel = select.getAttribute('aria-label');
        if (ariaLabel) trigger.setAttribute('aria-label', ariaLabel);
        if (select.id) {
            const labels = [...document.querySelectorAll(`label[for="${CSS.escape(select.id)}"]`)];
            labels.forEach((el) => {
                el.addEventListener('click', (event) => {
                    event.preventDefault();
                    trigger.focus();
                    open();
                });
            });
            if (!ariaLabel && labels[0]?.textContent.trim()) {
                trigger.setAttribute('aria-label', labels[0].textContent.trim());
            }
        }

        syncLabel();
    };

    const enhanceTree = (rootNode) => {
        if (!(rootNode instanceof Element)) return;
        if (rootNode.matches('select')) enhance(rootNode);
        rootNode.querySelectorAll?.('select').forEach(enhance);
    };

    enhanceTree(document.body);

    new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            for (const node of mutation.addedNodes) {
                if (node instanceof Element) pendingNodes.add(node);
            }
        }
        if (observerQueued) return;
        observerQueued = true;
        queueMicrotask(() => {
            observerQueued = false;
            const nodes = [...pendingNodes];
            pendingNodes.clear();
            nodes.forEach(enhanceTree);
        });
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('pointerdown', (event) => {
        if (!activeInstance) return;
        if (activeInstance.wrapper.contains(event.target)) return;
        if (activeInstance.menu?.contains(event.target)) return;
        activeInstance.close(false);
    });

    document.addEventListener('scroll', (event) => {
        if (!activeInstance) return;
        if (activeInstance.menu && event.target instanceof Node && activeInstance.menu.contains(event.target)) return;
        activeInstance.close(false);
    }, true);

    window.addEventListener('resize', () => activeInstance?.position());
}

function initCounterReset() {
    // Keep number values correct when the preference changes during a tween.
    motion.addEventListener('change', () => {
        if (motion.matches) document.querySelectorAll('[data-counter]').forEach((el) => { el.textContent = el.dataset.counter; });
    });
}

/**
 * Dashboard-only visual layers. WebGL paints the hero light field and the
 * Canvas module draws the ASCII ripple inside insight cards. Both are loaded
 * after the page is interactive so first paint stays cheap.
 */
function initDashboardEffects() {
    if (!document.body.classList.contains('dashboard-body')) return;

    initAnimeText(document);

    const cleanups = [];
    const dispose = () => cleanups.forEach((cleanup) => cleanup());

    const hero = document.querySelector('[data-dashboard-webgl]');
    if (hero) {
        import('./animations/dashboard-webgl')
            .then(({ initDashboardWebgl }) => cleanups.push(initDashboardWebgl(hero)))
            .catch(() => {});
    }

    document.querySelectorAll('[data-canvas-ripple]').forEach((canvas) => {
        import('./animations/canvas')
            .then(({ initAsciiRipple }) => cleanups.push(initAsciiRipple(canvas)))
            .catch(() => {});
    });

    window.addEventListener('pagehide', (event) => {
        if (event.persisted) return;
        dispose();
    }, { once: true });
}

function init() {
    renderIcons();
    syncThemeButtons();
    initNavigation();
    initDialogAccessibility();
    initAnimeMotion();
    initDashboardEffects();
    initFormGuard();
    initCustomSelects();
    initCounterReset();
    // Alpine owns dashboard state only; landing and login skip the runtime.
    if (document.querySelector('[x-data]')) import('./alpine');
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-theme-toggle]')) return;
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        applyTheme(theme);
        persist('komdigi-theme', theme);
    });
    window.addEventListener('storage', (event) => { if (event.key === 'komdigi-theme') applyTheme(event.newValue); });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
