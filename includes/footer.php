        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // ===== CSRF Token Helper =====
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // Override fetch to auto-include CSRF token on POST/PUT/DELETE
        const _originalFetch = window.fetch;
        window.fetch = function(url, options = {}) {
            const method = (options.method || 'GET').toUpperCase();
            if (['POST', 'PUT', 'DELETE', 'PATCH'].includes(method)) {
                // Add CSRF header
                options.headers = options.headers || {};
                if (options.headers instanceof Headers) {
                    if (!options.headers.has('X-CSRF-TOKEN')) options.headers.set('X-CSRF-TOKEN', CSRF_TOKEN);
                } else {
                    if (!options.headers['X-CSRF-TOKEN']) options.headers['X-CSRF-TOKEN'] = CSRF_TOKEN;
                }
                // If body is FormData, also append csrf_token field
                if (options.body instanceof FormData && !options.body.has('csrf_token')) {
                    options.body.append('csrf_token', CSRF_TOKEN);
                }
            }
            return _originalFetch(url, options);
        };

        // ===== Mobile Sidebar Toggle =====
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('active');
        }
    </script>
    <script>
        // ===== Theme Toggle =====
        const toggle = document.getElementById('themeToggle');
        if (toggle) {
            toggle.addEventListener('click', () => {
                // Activer la transition globale
                document.documentElement.classList.add('theme-transition');

                // Toggle dark class
                document.documentElement.classList.toggle('dark');

                // Sauvegarder la préférence
                const isDark = document.documentElement.classList.contains('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');

                // Retirer la classe de transition après l'animation
                setTimeout(() => {
                    document.documentElement.classList.remove('theme-transition');
                }, 550);
            });
        }

        // ===== Language Toggle =====
        const langToggle = document.getElementById('langToggle');
        if (langToggle) {
            langToggle.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(langToggle.href, window.location.origin);
                const newLang = url.searchParams.get('lang');
                localStorage.setItem('lang', newLang);
                // Rebuild current URL with ?lang= param
                const current = new URL(window.location.href);
                current.searchParams.set('lang', newLang);
                window.location.href = current.toString();
            });
        }

        // ===== Animations d'entrée pour les cartes =====
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('[data-animate]');
            cards.forEach((card, i) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(12px)';
                setTimeout(() => {
                    card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, i * 80);
            });
        });

        // ===== Browser Push Notifications =====
        const FloatNotif = {
            supported: 'Notification' in window,
            get enabled() { return this.supported && Notification.permission === 'granted'; },
            get canAsk() { return this.supported && Notification.permission === 'default'; },

            async requestPermission() {
                if (!this.supported) return false;
                const result = await Notification.requestPermission();
                return result === 'granted';
            },

            send(title, body, icon, url) {
                if (!this.enabled) return;
                const notif = new Notification(title, {
                    body: body,
                    icon: icon || '/public/favicon.png',
                    badge: '/public/favicon.png',
                    tag: 'floatsniper-' + Date.now(),
                    requireInteraction: true,
                });
                if (url) {
                    notif.onclick = () => { window.focus(); window.location.href = url; notif.close(); };
                }
                return notif;
            },

            sendDeal(skinName, price, discount, level) {
                const levelEmoji = level === 'insane' ? '🔥' : (level === 'great' ? '⭐' : '✅');
                this.send(
                    levelEmoji + ' ' + level.charAt(0).toUpperCase() + level.slice(1) + ' Deal!',
                    skinName + ' — $' + price + ' (-' + discount + '%)',
                    null,
                    '/views/deals.php'
                );
            },

            sendPriceTarget(skinName, price, target) {
                this.send(
                    '🎯 Price Target Reached!',
                    skinName + ' dropped to $' + price + ' (target: $' + target + ')',
                    null,
                    '/views/watchlist.php'
                );
            }
        };

        // ===== Keyboard Shortcuts =====
        (function() {
            let pendingKey = null;
            let pendingTimer = null;

            const shortcuts = {
                'd': '/',
                't': '/views/tracker.php',
                's': '/views/deals.php',
                'a': '/views/alerts.php',
                'w': '/views/watchlist.php',
                'c': '/views/compare.php',
                'r': '/views/trending.php',
                'e': '/views/settings.php',
            };

            document.addEventListener('keydown', function(e) {
                // Skip if user is typing in an input
                const tag = document.activeElement?.tagName;
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable) {
                    if (e.key === 'Escape') { document.activeElement.blur(); }
                    return;
                }

                // "/" to focus search
                if (e.key === '/' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    const searchInput = document.getElementById('global-search-input');
                    if (searchInput) searchInput.focus();
                    return;
                }

                // "?" to show shortcuts help
                if (e.key === '?' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    toggleShortcutsModal();
                    return;
                }

                // Escape to close modals
                if (e.key === 'Escape') {
                    const modal = document.getElementById('shortcuts-modal');
                    if (modal && !modal.classList.contains('hidden')) {
                        modal.classList.add('hidden');
                    }
                    return;
                }

                // Two-key combos: g + [key]
                if (pendingKey === 'g' && shortcuts[e.key]) {
                    e.preventDefault();
                    clearTimeout(pendingTimer);
                    pendingKey = null;
                    window.location.href = shortcuts[e.key];
                    return;
                }

                if (e.key === 'g' && !e.ctrlKey && !e.metaKey) {
                    pendingKey = 'g';
                    clearTimeout(pendingTimer);
                    pendingTimer = setTimeout(() => { pendingKey = null; }, 800);
                    return;
                }

                pendingKey = null;
            });

            // Shortcuts help modal
            window.toggleShortcutsModal = function() {
                let modal = document.getElementById('shortcuts-modal');
                if (!modal) {
                    modal = document.createElement('div');
                    modal.id = 'shortcuts-modal';
                    modal.className = 'fixed inset-0 z-[999] flex items-center justify-center bg-black/50 backdrop-blur-sm';
                    modal.onclick = (e) => { if (e.target === modal) modal.classList.add('hidden'); };
                    modal.innerHTML = `
                        <div class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-2xl p-6 w-96 max-w-[90vw] shadow-2xl">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Keyboard Shortcuts</h3>
                                <button onclick="document.getElementById('shortcuts-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Navigation</span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Dashboard</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">d</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Tracker</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">t</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Deal Sniper</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">s</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Alerts</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">a</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Watchlist</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">w</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Comparator</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">c</kbd></span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Settings</span><span class="flex gap-1"><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">g</kbd><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">e</kbd></span></div>
                                <div class="border-t border-light-500/20 dark:border-dark-500/20 mt-2 pt-2"></div>
                                <div class="flex justify-between"><span class="text-gray-500 dark:text-gray-400">Actions</span></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Search</span><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">/</kbd></div>
                                <div class="flex justify-between items-center"><span class="text-gray-600 dark:text-gray-300">Show shortcuts</span><kbd class="px-1.5 py-0.5 bg-light-600 dark:bg-dark-500 rounded text-[10px] font-mono">?</kbd></div>
                            </div>
                        </div>`;
                    document.body.appendChild(modal);
                } else {
                    modal.classList.toggle('hidden');
                }
            };
        })();

        // ===== Skin Autocomplete Engine (shared) =====
        window.SkinAutocomplete = function(config) {
            const input = document.getElementById(config.inputId);
            const dropdown = document.getElementById(config.dropdownId);
            if (!input || !dropdown) return;

            let debounceTimer = null;
            let currentIndex = -1;
            let activeCategory = '';
            const categories = [
                { key: '', label: 'All' },
                { key: 'weapons', label: 'Weapons' },
                { key: 'knives', label: 'Knives' },
                { key: 'gloves', label: 'Gloves' },
                { key: 'agents', label: 'Agents' },
                { key: 'stickers', label: 'Stickers' },
                { key: 'graffiti', label: 'Graffiti' },
                { key: 'containers', label: 'Containers' },
                { key: 'keychains', label: 'Keychains' },
                { key: 'patches', label: 'Patches' },
                { key: 'collectibles', label: 'Collectibles' },
                { key: 'music', label: 'Music Kits' },
            ];

            function highlight(text, query) {
                const words = query.toLowerCase().split(/\s+/);
                let result = text;
                words.forEach(w => {
                    if (!w) return;
                    const re = new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
                    result = result.replace(re, '<mark class="bg-accent/30 text-inherit rounded px-0.5">$1</mark>');
                });
                return result;
            }

            function buildCategoryBar() {
                return '<div class="flex gap-1 px-3 py-2 border-b border-light-500/20 dark:border-dark-500/20 overflow-x-auto scrollbar-none flex-nowrap">' +
                    categories.map(c =>
                        `<button type="button" data-cat="${c.key}" class="cat-btn shrink-0 px-2.5 py-1 text-[11px] font-medium rounded-md transition-colors ${c.key === activeCategory ? 'bg-accent text-white' : 'bg-light-600 dark:bg-dark-500 text-gray-500 dark:text-gray-400 hover:bg-accent/20 hover:text-accent'}">${c.label}</button>`
                    ).join('') + '</div>';
            }

            function showResults(results, query) {
                currentIndex = -1;
                const catBar = buildCategoryBar();
                const items = results.length
                    ? results.map((name, i) =>
                        `<div class="ac-item flex items-center gap-2.5 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-accent/10 cursor-pointer transition-colors" data-index="${i}" data-value="${name.replace(/"/g, '&quot;')}">` +
                        `<img data-skin="${name.replace(/"/g, '&quot;')}" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" class="ac-skin-img w-8 h-8 rounded object-contain bg-light-600 dark:bg-dark-600 flex-shrink-0" loading="lazy" onerror="this.style.display='none'">` +
                        `<span class="truncate">${highlight(name, query)}</span></div>`
                    ).join('')
                    : '<div class="px-4 py-3 text-xs text-gray-400 dark:text-gray-500 text-center">No results</div>';
                dropdown.innerHTML = catBar + '<div class="ac-results max-h-56 overflow-y-auto">' + items + '</div>';
                dropdown.classList.remove('hidden');
                // Lazy-load images
                dropdown.querySelectorAll('.ac-skin-img[data-skin]').forEach(img => {
                    fetch('/api/skin_image.php?name=' + encodeURIComponent(img.dataset.skin))
                        .then(r => r.json())
                        .then(d => { if (d.url) img.src = d.url; else img.style.display = 'none'; })
                        .catch(() => img.style.display = 'none');
                });
            }

            function doSearch() {
                const q = input.value.trim();
                if (q.length < 2) { dropdown.classList.add('hidden'); return; }
                let url = '/api/search_skins.php?q=' + encodeURIComponent(q);
                if (activeCategory) url += '&cat=' + activeCategory;
                fetch(url)
                    .then(r => r.json())
                    .then(data => showResults(data, q))
                    .catch(() => dropdown.classList.add('hidden'));
            }

            input.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                if (this.value.trim().length < 2) { dropdown.classList.add('hidden'); return; }
                debounceTimer = setTimeout(doSearch, 200);
            });

            dropdown.addEventListener('click', function(e) {
                const catBtn = e.target.closest('.cat-btn');
                if (catBtn) {
                    e.preventDefault();
                    e.stopPropagation();
                    activeCategory = catBtn.dataset.cat;
                    doSearch();
                    return;
                }
                const item = e.target.closest('.ac-item');
                if (item) {
                    if (config.onSelect) {
                        config.onSelect(item.dataset.value);
                    } else {
                        input.value = item.dataset.value;
                    }
                    dropdown.classList.add('hidden');
                }
            });

            input.addEventListener('keydown', function(e) {
                const items = dropdown.querySelectorAll('.ac-item');
                if (!items.length || dropdown.classList.contains('hidden')) {
                    if (e.key === 'Enter' && this.value.trim().length >= 2 && config.onSelect) {
                        e.preventDefault();
                        config.onSelect(this.value.trim());
                    }
                    return;
                }
                if (e.key === 'ArrowDown') { e.preventDefault(); currentIndex = Math.min(currentIndex + 1, items.length - 1); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); currentIndex = Math.max(currentIndex - 1, 0); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
                else if (e.key === 'Enter') {
                    e.preventDefault();
                    const val = currentIndex >= 0 ? items[currentIndex].dataset.value : this.value.trim();
                    if (config.onSelect) config.onSelect(val);
                    else input.value = val;
                    dropdown.classList.add('hidden');
                }
                else if (e.key === 'Escape') { dropdown.classList.add('hidden'); }
            });

            const _closeId = config.containerId || config.inputId;
            if (!document._skinAcClosers) document._skinAcClosers = new Set();
            if (!document._skinAcClosers.has(_closeId)) {
                document._skinAcClosers.add(_closeId);
                document.addEventListener('click', function(e) {
                    if (!e.target.closest('#' + _closeId)) dropdown.classList.add('hidden');
                });
            }

            return { doSearch, setCategory: function(cat) { activeCategory = cat; doSearch(); } };
        };

        // ===== Toast Notification System =====
        (function() {
            const TOAST_DURATION = 6000; // ms before auto-dismiss
            const POLL_INTERVAL = 30000; // 30s polling
            let toastQueue = [];
            let toastVisible = false;
            let toastTimer = null;
            let toastEl = null;

            const typeConfig = {
                deal:    { icon: '💰', bar: '#22c55e', bg: 'rgba(34,197,94,0.12)', border: 'rgba(34,197,94,0.35)' },
                alert:   { icon: '🎯', bar: '#a78bfa', bg: 'rgba(167,139,250,0.12)', border: 'rgba(167,139,250,0.35)' },
                success: { icon: '✅', bar: '#22c55e', bg: 'rgba(34,197,94,0.10)', border: 'rgba(34,197,94,0.30)' },
                warning: { icon: '⚠️', bar: '#f59e0b', bg: 'rgba(245,158,11,0.12)', border: 'rgba(245,158,11,0.35)' },
                info:    { icon: 'ℹ️', bar: '#60a5fa', bg: 'rgba(96,165,250,0.10)', border: 'rgba(96,165,250,0.30)' },
            };

            function createContainer() {
                const c = document.createElement('div');
                c.id = 'fs-toast-container';
                c.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:99999;width:340px;max-width:calc(100vw - 32px);pointer-events:none;';
                document.body.appendChild(c);
                return c;
            }

            function showNext() {
                if (toastVisible || toastQueue.length === 0) return;
                const notif = toastQueue.shift();
                toastVisible = true;
                const cfg = typeConfig[notif.type] || typeConfig.info;
                const container = document.getElementById('fs-toast-container') || createContainer();

                const el = document.createElement('div');
                el.style.cssText = `
                    pointer-events:auto;
                    background:${cfg.bg};
                    border:1px solid ${cfg.border};
                    backdrop-filter:blur(12px);
                    -webkit-backdrop-filter:blur(12px);
                    border-radius:14px;
                    padding:14px 14px 10px;
                    box-shadow:0 8px 32px rgba(0,0,0,0.35);
                    transform:translateY(16px);
                    opacity:0;
                    transition:transform 0.3s cubic-bezier(.22,1,.36,1),opacity 0.25s ease;
                    cursor:${notif.url ? 'pointer' : 'default'};
                    position:relative;
                    overflow:hidden;
                `;

                el.innerHTML = `
                    <div style="display:flex;align-items:flex-start;gap:10px;">
                        <span style="font-size:18px;line-height:1;flex-shrink:0;margin-top:1px;">${cfg.icon}</span>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:13px;font-weight:600;color:var(--tw-prose-body,#f3f4f6);margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(notif.title)}</div>
                            <div style="font-size:12px;color:rgba(200,200,220,0.8);line-height:1.4;">${escapeHtml(notif.message)}</div>
                        </div>
                        <button id="fs-toast-close" style="flex-shrink:0;background:none;border:none;cursor:pointer;color:rgba(160,160,180,0.7);padding:0;margin-top:-2px;line-height:1;font-size:16px;" aria-label="Close">×</button>
                    </div>
                    <div id="fs-toast-bar-wrap" style="margin-top:10px;height:3px;border-radius:3px;background:rgba(255,255,255,0.1);overflow:hidden;">
                        <div id="fs-toast-bar" style="height:100%;width:100%;border-radius:3px;background:${cfg.bar};transition:width linear ${TOAST_DURATION}ms;"></div>
                    </div>
                `;

                container.appendChild(el);
                toastEl = el;

                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        el.style.transform = 'translateY(0)';
                        el.style.opacity = '1';
                        // Animate progress bar
                        const bar = el.querySelector('#fs-toast-bar');
                        if (bar) { requestAnimationFrame(() => { bar.style.width = '0%'; }); }
                    });
                });

                function dismiss(markRead = true) {
                    clearTimeout(toastTimer);
                    el.style.transform = 'translateY(8px)';
                    el.style.opacity = '0';
                    setTimeout(() => {
                        el.remove();
                        toastVisible = false;
                        toastEl = null;
                        setTimeout(showNext, 200);
                    }, 280);
                    if (markRead && notif.id) markNotifRead(notif.id);
                }

                // Click whole toast → navigate
                if (notif.url) {
                    el.addEventListener('click', (e) => {
                        if (e.target.id === 'fs-toast-close') return;
                        dismiss(true);
                        window.location.href = notif.url;
                    });
                }

                // Close button
                el.querySelector('#fs-toast-close').addEventListener('click', (e) => {
                    e.stopPropagation();
                    dismiss(true);
                });

                toastTimer = setTimeout(() => dismiss(true), TOAST_DURATION);
            }

            function escapeHtml(str) {
                const d = document.createElement('div');
                d.textContent = str;
                return d.innerHTML;
            }

            function markNotifRead(id) {
                fetch('/api/notifications.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'mark_read', id: id })
                }).catch(() => {});
            }

            function fetchNotifications() {
                fetch('/api/notifications.php')
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (!data || !Array.isArray(data.notifications)) return;
                        data.notifications.forEach(n => {
                            // Avoid duplicate queuing
                            if (!toastQueue.find(q => q.id === n.id) && (!toastEl || toastEl._notifId !== n.id)) {
                                toastQueue.push(n);
                            }
                        });
                        showNext();
                    })
                    .catch(() => {});
            }

            // Expose globally so other scripts can push local toasts without API
            window.FloatToast = {
                show: function(type, title, message, url, id) {
                    toastQueue.push({ type, title, message, url, id });
                    showNext();
                }
            };

            // Start polling (only when user is logged in — API returns 401 otherwise)
            createContainer();
            fetchNotifications();
            setInterval(fetchNotifications, POLL_INTERVAL);
        })();

        // ===== Global Search (header) =====
        SkinAutocomplete({
            inputId: 'global-search-input',
            dropdownId: 'global-search-dropdown',
            containerId: 'global-search',
            onSelect: function(name) {
                window.location.href = '/views/tracker.php?search=' + encodeURIComponent(name);
            }
        });
    </script>
</body>
</html>
