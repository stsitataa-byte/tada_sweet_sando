/* =========================================================
   TADA SWEETSANDO - app.js
   Header, keranjang (cart drawer), FAQ, tab cerita, showcase.
   Semua perhitungan harga dilakukan di server (Laravel).
   ========================================================= */
(function () {
    'use strict';

    var T = window.TADA || {};
    var body = document.body;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function api(url, method, payload) {
        return fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': T.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: payload ? JSON.stringify(payload) : undefined
        }).then(function (res) {
<<<<<<< HEAD
            return res.json().then(function (data) {
=======
            return res.text().then(function (body) {
                var data;
                try {
                    data = JSON.parse(body);
                } catch (err) {
                    throw new Error(res.ok
                        ? 'Respons server tidak valid. Muat ulang halaman dan coba lagi.'
                        : 'Permintaan gagal (HTTP ' + res.status + ').');
                }

                if (!data || typeof data !== 'object') {
                    throw new Error('Respons server tidak valid. Muat ulang halaman dan coba lagi.');
                }
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
                if (!res.ok) {
                    var msg = data.message;
                    if (data.errors) {
                        var first = Object.keys(data.errors)[0];
                        msg = data.errors[first][0];
                    }
                    throw new Error(msg || 'Terjadi kesalahan. Coba lagi.');
                }
                if (!data || !Array.isArray(data.items)) {
                    throw new Error('Respons keranjang tidak valid. Muat ulang halaman dan coba lagi.');
                }
                return data;
            });
        });
    }

    var drawer = document.getElementById('cartDrawer');
    var cartBody = document.querySelector('[data-cart-body]');
    var cartFoot = document.querySelector('[data-cart-foot]');
    var cartSub = document.querySelector('[data-cart-sub]');
    var state = T.cart || { items: [], count: 0, total: 0, total_text: 'Rp0' };

    function itemHtml(it) {
        var thumb = it.image_url
            ? '<img src="' + esc(it.image_url) + '" alt="' + esc(it.name) + '">'
            : '<small>foto belum ada</small>';
        return '' +
            '<div class="cart-item" data-key="' + esc(it.key) + '">' +
                '<div class="cart-item__thumb" style="background:' + esc(it.color) + '">' + thumb + '</div>' +
                '<div class="cart-item__info">' +
                    '<b>' + esc(it.name) + '</b>' +
                    '<span>Ukuran: ' + esc(it.size_label) + '</span>' +
                    '<span>' + esc(it.unit_text) + '</span>' +
                    '<div class="qty">' +
                        '<button type="button" data-act="dec" aria-label="Kurangi"><svg width="12" height="12"><use href="#i-minus"/></svg></button>' +
                        '<span>' + it.qty + '</span>' +
                        '<button type="button" data-act="inc" aria-label="Tambah"><svg width="12" height="12"><use href="#i-plus"/></svg></button>' +
                    '</div>' +
                '</div>' +
                '<div class="cart-item__side">' +
                    '<button type="button" class="cart-item__remove" data-act="remove" aria-label="Hapus"><svg width="18" height="18"><use href="#i-trash"/></svg></button>' +
                    '<span class="cart-item__sub">' + esc(it.subtotal_text) + '</span>' +
                '</div>' +
            '</div>';
    }

    function renderCart(previousCount) {
        if (!cartBody) return;

        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = state.count;
            if (typeof previousCount === 'number' && previousCount !== state.count) {
                el.classList.remove('bump');
                void el.offsetWidth;
                el.classList.add('bump');
            }
        });

        if (cartSub) cartSub.textContent = state.count + (state.count === 1 ? ' item' : ' items');

        if (!state.items.length) {
            cartBody.innerHTML =
                '<div class="cart-empty">' +
                    '<svg width="72" height="72"><use href="#i-strawberry"/></svg>' +
                    '<h3>Cart kosong</h3>' +
                    '<p>Belum ada fruit sando di keranjangmu.</p>' +
                    '<a class="btn btn--pink" href="' + esc(T.routes.shop) + '">Mulai belanja</a>' +
                '</div>';
            if (cartFoot) cartFoot.hidden = true;
            return;
        }

        cartBody.innerHTML = state.items.map(itemHtml).join('');
        if (cartFoot) cartFoot.hidden = false;

        var subtotal = document.querySelector('[data-cart-subtotal]');
        var total = document.querySelector('[data-cart-total]');
        if (subtotal) subtotal.textContent = state.total_text;
        if (total) total.textContent = state.total_text;
    }

    function setState(data) {
<<<<<<< HEAD
        var previousCount = state.count;
=======
        if (!data || !Array.isArray(data.items)) {
            throw new Error('Respons keranjang tidak valid. Muat ulang halaman dan coba lagi.');
        }
        var prev = state.count;
>>>>>>> 0219a9322ea00d126af0e5dddf7d887b3c4cf0db
        state = data;
        renderCart(previousCount);
    }

    function openCart() {
        if (!drawer) return;
        body.classList.add('cart-open');
        drawer.setAttribute('aria-hidden', 'false');
    }

    function closeCart() {
        if (!drawer) return;
        body.classList.remove('cart-open');
        drawer.setAttribute('aria-hidden', 'true');
    }

    var shopBtn = document.querySelector('[data-shop-btn]');
    var shopMenu = document.getElementById('shopPanel');
    function closeShop() {
        if (!shopBtn || !shopMenu) return;
        shopMenu.classList.remove('is-open');
        shopBtn.setAttribute('aria-expanded', 'false');
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-cart-open]')) {
            openCart();
            return;
        }
        if (e.target.closest('[data-cart-close]')) {
            closeCart();
            return;
        }

        var button = e.target.closest('[data-act]');
        if (!button || !button.closest('.cart-item')) return;

        var row = button.closest('.cart-item');
        var key = row.getAttribute('data-key');
        var item = state.items.filter(function (entry) { return entry.key === key; })[0];
        if (!item) return;

        var request = button.getAttribute('data-act') === 'remove'
            ? api(T.routes.remove, 'DELETE', { key: key })
            : api(T.routes.update, 'PATCH', {
                key: key,
                qty: item.qty + (button.getAttribute('data-act') === 'inc' ? 1 : -1)
            });

        request.then(setState).catch(function (error) { alert(error.message); });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeCart();
            closeShop();
        }
    });

    window.TadaCart = {
        add: function (slug, size, qty) {
            return api(T.routes.add, 'POST', { slug: slug, size: size, qty: qty }).then(function (data) {
                setState(data);
                openCart();
                return data;
            });
        },
        open: openCart,
        close: closeCart
    };

    renderCart();

    document.querySelectorAll('.faq__q').forEach(function (question) {
        question.addEventListener('click', function () {
            var open = question.getAttribute('aria-expanded') === 'true';
            question.setAttribute('aria-expanded', open ? 'false' : 'true');
        });
    });

    document.querySelectorAll('.tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var id = tab.getAttribute('data-tab');
            document.querySelectorAll('.tab').forEach(function (item) {
                item.classList.toggle('is-active', item === tab);
            });
            document.querySelectorAll('.story__panel').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-panel') === id);
            });
        });
    });

    var showcase = document.getElementById('showcase');
    if (showcase && T.catalog) {
        var photo = showcase.querySelector('[data-show-photo]');
        var name = showcase.querySelector('[data-show-name]');
        var price = showcase.querySelector('[data-show-price]');
        var link = showcase.querySelector('[data-show-link]');
        var base = link ? link.getAttribute('href') : '';

        showcase.querySelectorAll('[data-show-slug]').forEach(function (button) {
            button.addEventListener('click', function () {
                var product = T.catalog[button.getAttribute('data-show-slug')];
                if (!product) return;

                showcase.querySelectorAll('[data-show-slug]').forEach(function (item) {
                    item.classList.toggle('is-active', item === button);
                });
                showcase.style.background = product.color;
                name.textContent = product.name;
                price.textContent = product.price_from ? 'Mulai ' + product.price_from : 'Harga belum diisi';
                link.setAttribute('href', base.replace(/[^/]+$/, '') + product.slug);
                photo.innerHTML = product.image_url
                    ? '<img class="showcase__img" src="' + esc(product.image_url) + '" alt="' + esc(product.name) + '">'
                    : '<div class="img-placeholder"><span>Taruh gambar di<br><code>public/' + esc(product.image) + '</code></span></div>';
            });
        });
    }
})();

(function () {
    'use strict'; 

    var root = document.querySelector('[data-fx-mission]');
    if (!root) return;

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var points = root.querySelectorAll('.mission__point');

    if (!reduce && 'IntersectionObserver' in window) {
        root.classList.add('fx-ready');
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });
        points.forEach(function (point) { observer.observe(point); });
    }

    if (reduce || !fine) return;

    points.forEach(function (point) {
        point.addEventListener('pointermove', function (event) {
            var rect = point.getBoundingClientRect();
            point.style.setProperty('--mx', (event.clientX - rect.left) + 'px');
            point.style.setProperty('--my', (event.clientY - rect.top) + 'px');
        });
    });

    var zone = root.querySelector('.mission__art');
    var frame = root.querySelector('.mission__frame');
    var canvas = root.querySelector('.mission__dots');
    if (!zone || !frame || !canvas) return;

    var event = null;
    var tiltFrame = 0;
    var context = canvas.getContext('2d');
    var ratio = Math.min(window.devicePixelRatio || 1, 2);
    var width = 0, height = 0, x = -999, y = -999, targetX = -999, targetY = -999;
    var strength = 0, active = false, drawFrame = 0;
    var gap = 26, radius = 170;

    function tilt() {
        tiltFrame = 0;
        if (!event) return;
        var rect = zone.getBoundingClientRect();
        var px = (event.clientX - rect.left) / rect.width;
        var py = (event.clientY - rect.top) / rect.height;
        frame.style.setProperty('--ry', (Math.max(-1, Math.min(1, (px - 0.5) * 2)) * 12).toFixed(2) + 'deg');
        frame.style.setProperty('--rx', (-Math.max(-1, Math.min(1, (py - 0.5) * 2)) * 10).toFixed(2) + 'deg');
        frame.style.setProperty('--gx', (px * 100).toFixed(1) + '%');
        frame.style.setProperty('--gy', (py * 100).toFixed(1) + '%');
    }

    function draw() {
        context.clearRect(0, 0, width, height);
        for (var py = gap / 2; py < height; py += gap) {
            for (var px = gap / 2; px < width; px += gap) {
                var dx = px - x, dy = py - y;
                var distance = Math.sqrt(dx * dx + dy * dy) || 1;
                var intensity = Math.max(0, 1 - distance / radius);
                intensity = intensity * intensity * (3 - 2 * intensity) * strength;
                context.fillStyle = intensity > 0.02
                    ? 'rgba(238,95,147,' + (0.3 + intensity * 0.6).toFixed(2) + ')'
                    : 'rgba(43,26,20,0.2)';
                context.beginPath();
                context.arc(px + dx / distance * intensity * 7, py + dy / distance * intensity * 7, 1.4 + intensity * 8, 0, 6.2832);
                context.fill();
            }
        }
    }

    function animateDots() {
        x += (targetX - x) * 0.2;
        y += (targetY - y) * 0.2;
        strength += ((active ? 1 : 0) - strength) * 0.12;
        draw();
        if (active || strength > 0.01) {
            drawFrame = requestAnimationFrame(animateDots);
        } else {
            drawFrame = 0;
            strength = 0;
            draw();
        }
    }

    function resize() {
        var rect = zone.getBoundingClientRect();
        width = rect.width;
        height = rect.height;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw();
    }

    zone.addEventListener('pointerenter', function (e) {
        if (e.pointerType === 'touch') return;
        var rect = zone.getBoundingClientRect();
        x = targetX = e.clientX - rect.left;
        y = targetY = e.clientY - rect.top;
        active = true;
        frame.classList.add('is-active');
        if (!drawFrame) drawFrame = requestAnimationFrame(animateDots);
    });

    zone.addEventListener('pointermove', function (e) {
        if (e.pointerType === 'touch') return;
        var rect = zone.getBoundingClientRect();
        targetX = e.clientX - rect.left;
        targetY = e.clientY - rect.top;
        event = e;
        if (!tiltFrame) tiltFrame = requestAnimationFrame(tilt);
    });

    zone.addEventListener('pointerleave', function () {
        active = false;
        event = null;
        frame.classList.remove('is-active');
        frame.style.setProperty('--rx', '0deg');
        frame.style.setProperty('--ry', '0deg');
        if (!drawFrame) drawFrame = requestAnimationFrame(animateDots);
    });

    window.addEventListener('resize', resize);
    resize();
})();
