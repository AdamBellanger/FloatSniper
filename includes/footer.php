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

        // ===== Global Search (header) =====
        (function() {
            const input = document.getElementById('global-search-input');
            const dropdown = document.getElementById('global-search-dropdown');
            if (!input || !dropdown) return;
            let debounceTimer = null;
            let currentIndex = -1;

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

            function showResults(results, query) {
                if (!results.length) { dropdown.classList.add('hidden'); return; }
                currentIndex = -1;
                dropdown.innerHTML = results.map((name, i) =>
                    `<div class="gs-item px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-accent/10 cursor-pointer transition-colors" data-index="${i}" data-value="${name.replace(/"/g, '&quot;')}">${highlight(name, query)}</div>`
                ).join('');
                dropdown.classList.remove('hidden');
            }

            function goToSkin(name) {
                window.location.href = '/FloatSniper/views/tracker.php?search=' + encodeURIComponent(name);
            }

            input.addEventListener('input', function() {
                const q = this.value.trim();
                clearTimeout(debounceTimer);
                if (q.length < 2) { dropdown.classList.add('hidden'); return; }
                debounceTimer = setTimeout(() => {
                    fetch('/FloatSniper/api/search_skins.php?q=' + encodeURIComponent(q))
                        .then(r => r.json())
                        .then(data => showResults(data, q))
                        .catch(() => dropdown.classList.add('hidden'));
                }, 200);
            });

            dropdown.addEventListener('click', function(e) {
                const item = e.target.closest('.gs-item');
                if (item) goToSkin(item.dataset.value);
            });

            input.addEventListener('keydown', function(e) {
                const items = dropdown.querySelectorAll('.gs-item');
                if (!items.length || dropdown.classList.contains('hidden')) {
                    if (e.key === 'Enter' && this.value.trim().length >= 2) {
                        e.preventDefault();
                        goToSkin(this.value.trim());
                    }
                    return;
                }
                if (e.key === 'ArrowDown') { e.preventDefault(); currentIndex = Math.min(currentIndex + 1, items.length - 1); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); currentIndex = Math.max(currentIndex - 1, 0); items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex)); items[currentIndex].scrollIntoView({ block: 'nearest' }); }
                else if (e.key === 'Enter') { e.preventDefault(); goToSkin(currentIndex >= 0 ? items[currentIndex].dataset.value : this.value.trim()); }
                else if (e.key === 'Escape') { dropdown.classList.add('hidden'); }
            });

            document.addEventListener('click', function(e) {
                if (!e.target.closest('#global-search')) dropdown.classList.add('hidden');
            });
        })();
    </script>
</body>
</html>
