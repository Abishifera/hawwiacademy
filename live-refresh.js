/**
 * live-refresh.js - Keeps index.html connected to the live SQL database.
 * Fetches live_data.php and refreshes stats, announcements, upcoming
 * events and testimonials in place. Fails silently when served from
 * file:// or when the backend is unreachable (static fallback stays).
 */
(function () {
    'use strict';

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function el(html) {
        var t = document.createElement('template');
        t.innerHTML = html.trim();
        return t.content.firstElementChild;
    }

    /* ---------- STATS ---------- */
    function updateStats(stats) {
        if (!stats) return;
        var map = {
            'students': stats.students,
            'teachers': stats.teachers,
            'classes': stats.classes
        };
        document.querySelectorAll('.stat-box').forEach(function (box) {
            var label = box.querySelector('.stat-label');
            var num = box.querySelector('.stat-num');
            if (!label || !num) return;
            var key = label.textContent.trim().toLowerCase();
            if (!(key in map) || map[key] === null || isNaN(map[key])) return;
            var target = parseInt(map[key], 10);
            num.setAttribute('data-target', target);
            var current = parseInt((num.textContent || '0').replace(/[^0-9]/g, ''), 10);
            if (isNaN(current)) current = 0;
            if (current === target) { num.textContent = target; return; }
            var start = null, dur = 900;
            function step(ts) {
                if (!start) start = ts;
                var p = Math.min(1, (ts - start) / dur);
                num.textContent = Math.round(current + (target - current) * (1 - Math.pow(1 - p, 3)));
                if (p < 1) requestAnimationFrame(step);
                else num.textContent = target;
            }
            requestAnimationFrame(step);
        });
    }

    /* ---------- ANNOUNCEMENTS ---------- */
    function updateNotices(notices) {
        if (!notices || !notices.length) return;
        var panel = document.querySelector('.news-panel');
        if (!panel) return;
        panel.querySelectorAll('.announcement-item').forEach(function (n) { n.remove(); });
        var emptyMsg = panel.querySelector('div[style*="text-align:center"]');
        if (emptyMsg) emptyMsg.remove();
        var footer = panel.querySelector('.panel-footer');
        notices.forEach(function (n) {
            var type = (n.type || 'general').replace(/[^a-z]/g, '') || 'general';
            var badge = '<span class="pri-badge pri-' + esc(type) + '">' + esc(type.charAt(0).toUpperCase() + type.slice(1)) + '</span>';
            var d = n.date ? new Date(String(n.date).replace(' ', 'T')) : null;
            var ds = d && !isNaN(d.getTime())
                ? d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
                : '';
            var item = el(
                '<div class="announcement-item">' +
                    '<i class="fas fa-circle" style="font-size:8px;color:var(--primary);margin-top:7px;"></i>' +
                    '<div style="flex:1;min-width:0;">' +
                        '<div class="announcement-title">' + esc(n.title) + badge + '</div>' +
                        '<div class="announcement-content">' + esc(n.content) + '</div>' +
                        '<div class="announcement-date"><i class="far fa-clock"></i>' + esc(ds) + '</div>' +
                    '</div>' +
                '</div>'
            );
            footer ? panel.insertBefore(item, footer) : panel.appendChild(item);
        });
    }

    /* ---------- UPCOMING EVENTS ---------- */
    function updateEvents(events) {
        if (!events || !events.length) return;
        var panel = document.querySelector('.events-panel');
        if (!panel) return;
        panel.querySelectorAll('.event-item').forEach(function (n) { n.remove(); });
        var footer = panel.querySelector('.panel-footer');
        events.forEach(function (e) {
            var d = e.date ? new Date(String(e.date).replace(' ', 'T')) : null;
            if (!d || isNaN(d.getTime())) return;
            var day = ('0' + d.getDate()).slice(-2);
            var mon = d.toLocaleDateString('en-US', { month: 'short' });
            var color = /^#[0-9a-fA-F]{6}$/.test(e.color || '') ? e.color : '#2563eb';
            var time = '', loc = '';
            if (e.time) {
                var t = new Date(String(e.date).replace(' ', 'T') + (String(e.time).length <= 8 ? '' : ''));
                time = '<i class="fas fa-clock"></i>' + esc(
                    new Date('2000-01-01T' + e.time).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })
                ) + ' ';
            }
            if (e.location) loc = '<i class="fas fa-map-marker-alt"></i>' + esc(e.location);
            var item = el(
                '<div class="event-item">' +
                    '<div class="event-date-chip" style="background:' + esc(color) + ';">' +
                        '<span class="ev-day">' + esc(day) + '</span>' +
                        '<span class="ev-mon">' + esc(mon) + '</span>' +
                    '</div>' +
                    '<div style="flex:1;min-width:0;">' +
                        '<div class="event-title">' + esc(e.title) + '</div>' +
                        (e.description ? '<div class="event-desc">' + esc(e.description) + '</div>' : '') +
                        '<div class="event-meta">' + time + loc + '</div>' +
                    '</div>' +
                '</div>'
            );
            footer ? panel.insertBefore(item, footer) : panel.appendChild(item);
        });
    }

    /* ---------- TESTIMONIALS ---------- */
    function updateTestimonials(testimonials) {
        if (!testimonials || !testimonials.length) return;
        var grid = document.querySelector('.testimonial-grid');
        if (!grid) return;
        grid.querySelectorAll('.testimonial-card').forEach(function (c) {
            if (!c.querySelector('a')) c.remove();
        });
        var viewAll = Array.prototype.filter.call(grid.querySelectorAll('.testimonial-card'), function (c) {
            return c.querySelector('a');
        })[0];
        testimonials.forEach(function (t, i) {
            var rating = Math.min(5, Math.max(0, parseInt(t.rating, 10) || 5));
            var stars = '';
            for (var s = 1; s <= 5; s++) {
                stars += s > rating
                    ? '<i class="fas fa-star-half-alt" style="color:#cbd5e1;"></i> '
                    : '<i class="fas fa-star"></i> ';
            }
            var delay = i === 1 ? ' reveal-delay-1' : (i === 2 ? ' reveal-delay-2' : '');
            var card = el(
                '<div class="testimonial-card reveal' + delay + '">' +
                    '<div class="testimonial-stars">' + stars + '</div>' +
                    '<p>"' + esc(t.message) + '"</p>' +
                    '<div class="testimonial-author">' +
                        '<div class="testimonial-avatar">' + esc(String(t.name || '?').charAt(0).toUpperCase()) + '</div>' +
                        '<div class="testimonial-author-info">' +
                            '<h5>' + esc(t.name) + '</h5>' +
                            '<span>' + esc(t.role) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>'
            );
            viewAll ? grid.insertBefore(card, viewAll) : grid.appendChild(card);
        });
        if (typeof window.hawwiObserveReveals === 'function') window.hawwiObserveReveals();
    }

    /* ---------- BOOT ---------- */
    function init() {
        if (!window.fetch) return;
        fetch('live_data.php', { cache: 'no-store' })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (data) {
                updateStats(data.stats);
                updateNotices(data.notices);
                updateEvents(data.events);
                updateTestimonials(data.testimonials);
            })
            .catch(function () { /* offline or file:// - keep baked-in content */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
