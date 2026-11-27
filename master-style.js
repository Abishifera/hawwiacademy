// master-style.js - ELMS Interactive Features

document.addEventListener('DOMContentLoaded', function() {
    
    // Inject news ticker marquee
    var contentWrapper = document.querySelector('.content-wrapper') || document.querySelector('.main-content') || document.querySelector('.main');
    if (contentWrapper && !document.querySelector('.news-ticker')) {
        var ticker = document.createElement('div');
        ticker.className = 'news-ticker';
        ticker.innerHTML = '<div class="ticker-content"><span class="ticker-label"><i class="fas fa-bullhorn"></i> ANNOUNCEMENTS</span><div style="flex:1;overflow:hidden;"><div class="ticker-text"><span>Welcome to Hawwi Academy ELMS Portal</span><span>Stay updated with your academic progress</span><span>Check your exams and results regularly</span><span>Complete your assignments before the deadline</span><span>Contact administration for any inquiries</span></div></div></div>';
        contentWrapper.insertBefore(ticker, contentWrapper.firstChild);
    }
    
    // Sidebar treeview toggle
    // Single source of truth for every module's sidebar accordion. Toggles the
    // .menu-open class on the nearest .treeview, which is what the per-module
    // CSS keys off (.treeview.menu-open>.treeview-menu). Deliberately avoids
    // poking inline styles: the open/close animation is driven by max-height,
    // and an inline display:none left behind by a previous handler would kill it.
    // closest('.treeview') is used instead of parentElement so the handler works
    // whether the .treeview class sits on the <li> (most modules) or a wrapper.
    document.querySelectorAll('.treeview-toggle').forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            var parent = this.closest('.treeview');
            if (!parent) return;
            var isOpen = parent.classList.contains('menu-open');
            if (isOpen) {
                parent.classList.remove('menu-open');
            } else {
                parent.classList.add('menu-open');
            }
            var icon = this.querySelector('.fa-chevron-right, .fa-chevron-down');
            if (icon) {
                if (isOpen) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-right');
                } else {
                    icon.classList.remove('fa-chevron-right');
                    icon.classList.add('fa-chevron-down');
                }
            }
        });
    });

    // Print button functionality
    document.querySelectorAll('.btn-print').forEach(function(btn) {
        btn.addEventListener('click', function() {
            window.print();
        });
    });

    // Confirm delete
    document.querySelectorAll('.btn-delete').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // Auto-hide alerts
    document.querySelectorAll('.alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() { alert.style.display = 'none'; }, 300);
        }, 5000);
    });

    // Data tables search
    document.querySelectorAll('.data-table-search').forEach(function(input) {
        input.addEventListener('keyup', function() {
            var search = this.value.toLowerCase();
            var table = document.querySelector(this.dataset.table);
            if (!table) return;
            table.querySelectorAll('tbody tr').forEach(function(row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(search) > -1 ? '' : 'none';
            });
        });
    });
});
