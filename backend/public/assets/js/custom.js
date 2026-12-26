function initLumoraCustomScripts() {

    if (typeof $.fn.datepicker !== 'undefined') {
        $('.date-pick').datepicker();
    }

    // =========================================================================
    // PARENT PORTAL ULTIMATE BEAST — SIDEBAR RETRACT / EXTRACT SYSTEM
    // =========================================================================
    var $body = $('body');

    // Dedicated Instant Floating Label for Retracted Mode (Logo & Nav Items)
    var $flyout = $('#parentSidebarFloatingLabel');
    if (!$flyout.length) {
        $flyout = $('<div id="parentSidebarFloatingLabel"></div>').appendTo('body');
    }

    function isParentSidebarRetracted() {
        return $body.hasClass('parent-sidebar-retracted') ||
               document.documentElement.classList.contains('parent-sidebar-retracted');
    }

    function showTooltip(el) {
        if (!isParentSidebarRetracted()) return;

        var $el = $(el);
        var title = $el.attr('data-title');
        if (!title && $el.hasClass('parent-sidebar-brand')) {
            title = $el.find('.parent-brand-logo-wrap').attr('data-title');
        }
        if (!title) {
            title = $el.find('span').first().text().trim();
        }
        if (!title) return;

        var rect = el.getBoundingClientRect();
        $flyout.text(title);

        var top = rect.top + (rect.height / 2);
        var left = Math.max(rect.right + 12, 82);

        $flyout.css({
            top: top + 'px',
            left: left + 'px'
        }).addClass('show');
    }

    function hideTooltip() {
        if ($flyout) $flyout.removeClass('show');
    }

    // Hover handler: "when the side bar is retracted when the cursor hover any logo of side bar show the name of that logo at that time only"
    $(document).on('mouseenter', 'body.parent-sidebar-retracted .parent-portal-nav .nav-link, body.parent-sidebar-retracted .parent-brand-logo-wrap, body.parent-sidebar-retracted .parent-sidebar-brand, body.parent-sidebar-retracted .teacher-active-class-pill', function() {
        showTooltip(this);
    });

    $(document).on('mouseleave', 'body.parent-sidebar-retracted .parent-portal-nav .nav-link, body.parent-sidebar-retracted .parent-brand-logo-wrap, body.parent-sidebar-retracted .parent-sidebar-brand, body.parent-sidebar-retracted .teacher-active-class-pill', function() {
        hideTooltip();
    });

    $(document).on('mouseenter', '.content-wrapper, .navbar, .page-header', hideTooltip);
    $(window).on('scroll', hideTooltip);

    function getSidebarStorageKey() {
        if ($('body').hasClass('school-owner-portal-theme')) return 'lumora_owner_sidebar_retracted';
        if ($('body').hasClass('teacher-portal-theme')) return 'lumora_teacher_sidebar_retracted';
        if ($('body').hasClass('student-portal-theme')) return 'lumora_student_sidebar_retracted';
        if ($('body').hasClass('accountant-portal-theme')) return 'lumora_accountant_sidebar_retracted';
        if ($('body').hasClass('principal-portal-theme')) return 'lumora_principal_sidebar_retracted';
        if ($('body').hasClass('software-owner-portal-theme')) return 'lumora_software_owner_sidebar_retracted';
        if ($('body').hasClass('account-manager-portal-theme')) return 'lumora_account_manager_sidebar_retracted';
        return 'lumora_parent_sidebar_retracted';
    }

    function setParentSidebarState(retracted) {
        var storageKey = getSidebarStorageKey();
        if (retracted) {
            document.documentElement.classList.add('parent-sidebar-retracted', 'sidebar-xs');
            $body.addClass('parent-sidebar-retracted sidebar-xs').removeClass('sidebar-mobile-main');
            localStorage.setItem(storageKey, 'true');
            $('.parent-toggle-arrow-icon').addClass('rotated');
            $('#parentSidebarArrowToggle, .parent-sidebar-arrow-btn').attr('title', 'Expand Sidebar (Ctrl+B)');
        } else {
            document.documentElement.classList.remove('parent-sidebar-retracted', 'sidebar-xs');
            $body.removeClass('parent-sidebar-retracted sidebar-xs');
            localStorage.setItem(storageKey, 'false');
            $('.parent-toggle-arrow-icon').removeClass('rotated');
            $('#parentSidebarArrowToggle, .parent-sidebar-arrow-btn').attr('title', 'Retract Sidebar (Ctrl+B)');
        }
        if ($flyout) $flyout.removeClass('show');
        window.dispatchEvent(new Event('resize'));
    }

    // Restore state from localStorage immediately on DOM load
    var savedState = localStorage.getItem(getSidebarStorageKey());
    setParentSidebarState(savedState === 'true');

    // Core Toggle Function (Desktop Retract/Extract + Mobile Drawer Toggle)
    function toggleParentSidebar(e) {
        if (e) {
            if (e.preventDefault) e.preventDefault();
            if (e.stopPropagation) e.stopPropagation();
        }
        if (window.innerWidth < 768) {
            $body.toggleClass('sidebar-mobile-main').removeClass('sidebar-mobile-secondary sidebar-mobile-right');
        } else {
            var isRetracted = $body.hasClass('parent-sidebar-retracted') || 
                              $body.hasClass('sidebar-xs') || 
                              document.documentElement.classList.contains('parent-sidebar-retracted');
            setParentSidebarState(!isRetracted);
        }
    }

    // Unbind duplicate default handlers from app.js to eliminate collision / double-toggle
    $('.sidebar-main-toggle, .sidebar-mobile-main-toggle').off('click');

    // Attach unified click events to Sidebar Arrow Buttons, Topbar Toggle, and Mobile Toggles
    $(document).on('click', '#parentSidebarArrowToggle, .parent-sidebar-arrow-btn, #parentNavbarToggleBtn, .sidebar-main-toggle, .sidebar-mobile-main-toggle', toggleParentSidebar);

    // Keyboard shortcut: Ctrl + B or Cmd + B to toggle sidebar
    $(document).on('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'b' || e.key === 'B')) {
            var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                e.preventDefault();
                toggleParentSidebar();
            }
        }
    });

    // =========================================================================
    // CLICK ANYWHERE OUTSIDE SIDEBAR TO CLOSE ON MOBILE / ALL RESOLUTIONS
    // =========================================================================
    function closeMobileSidebar() {
        if ($body.hasClass('sidebar-mobile-main')) {
            $body.removeClass('sidebar-mobile-main');
        }
    }

    // Dismiss on clicking backdrop
    $(document).on('click', '#sidebarMobileBackdrop', function(e) {
        e.preventDefault();
        closeMobileSidebar();
    });

    // Dismiss on clicking anywhere on the screen except inside .sidebar-main or on the hamburger toggle button
    $(document).on('click touchstart pointerdown', function(e) {
        if ($body.hasClass('sidebar-mobile-main')) {
            var $target = $(e.target);
            if (!$target.closest('.sidebar-main, .sidebar-mobile-main-toggle').length) {
                closeMobileSidebar();
            }
        }
    });

    // Dismiss on Escape key
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            closeMobileSidebar();
        }
    });

    // Clean generic tooltips initialization
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-popup="tooltip"]').tooltip({
            boundary: 'window'
        });
    }

    // =========================================================================
    // Universal Segmented Mobile Tab Switcher for APK & Mobile Panels
    // =========================================================================
    function initLumoraMobileTabs() {
        var $tabBars = $('.lumora-mobile-tabs, .parent-mobile-tab-bar');
        if (!$tabBars.length) return;

        $tabBars.each(function() {
            var $bar = $(this);
            var scopeKey = 'lumora_tab_' + window.location.pathname.replace(/[^a-zA-Z0-9]/g, '_');

            function getBtnTarget($btn) {
                return $btn.attr('data-tab-target') || $btn.attr('data-tab') || $btn.data('tab-target') || $btn.data('tab');
            }

            function applyTab(targetTab) {
                if (!targetTab) return;

                $bar.find('.lumora-mob-tab, .parent-mob-tab').each(function() {
                    var $btn = $(this);
                    if (getBtnTarget($btn) === targetTab) {
                        $btn.addClass('active').attr('aria-selected', 'true');
                    } else {
                        $btn.removeClass('active').attr('aria-selected', 'false');
                    }
                });

                $('[data-lumora-tab], [data-parent-tab]').each(function() {
                    var $pane = $(this);
                    var allowedStr = $pane.attr('data-lumora-tab') || $pane.attr('data-parent-tab') || '';
                    var allowed = allowedStr.split(/\s+/);
                    if (allowed.indexOf(targetTab) !== -1) {
                        $pane.removeClass('lumora-tab-pane-hidden parent-tab-pane-hidden');
                    } else {
                        $pane.addClass('lumora-tab-pane-hidden parent-tab-pane-hidden');
                    }
                });

                // Readjust DataTables column widths if any table became visible
                try {
                    if ($.fn.dataTable) {
                        $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
                    }
                } catch(err) {}

                try {
                    sessionStorage.setItem(scopeKey, targetTab);
                } catch(e) {}
            }

            $bar.on('click', '.lumora-mob-tab, .parent-mob-tab', function(e) {
                e.preventDefault();
                var target = getBtnTarget($(this));
                if (target) {
                    applyTab(target);
                }
            });

            // Auto-activate on mobile screens (<= 768px)
            if (window.innerWidth <= 768) {
                var $activeBtn = $bar.find('.lumora-mob-tab.active, .parent-mob-tab.active').first();
                var initialTab = $activeBtn.length ? getBtnTarget($activeBtn) : getBtnTarget($bar.find('.lumora-mob-tab, .parent-mob-tab').first());
                try {
                    var stored = sessionStorage.getItem(scopeKey);
                    if (stored) {
                        $bar.find('.lumora-mob-tab, .parent-mob-tab').each(function() {
                            if (getBtnTarget($(this)) === stored) {
                                initialTab = stored;
                            }
                        });
                    }
                } catch(e) {}
                if (initialTab) {
                    applyTab(initialTab);
                }
            }
        });
    }

    // =========================================================================
    // Mobile Table Swipe Hint & Touch Enhancement
    // =========================================================================
    function initLumoraMobileTables() {
        if (window.innerWidth > 768) return;

        // Auto-wrap any wide table in responsive container
        $('table.table').each(function() {
            var $t = $(this);
            if (!$t.closest('.table-responsive').length && !$t.hasClass('no-auto-responsive')) {
                $t.wrap('<div class="table-responsive"></div>');
            }
        });

        $('.table-responsive').each(function() {
            var $wrap = $(this);
            var $tbl = $wrap.find('> table');
            if ($tbl.length && !$wrap.prev('.lumora-table-swipe-hint').length && !$wrap.find('.lumora-table-swipe-hint').length) {
                var colCount = $tbl.find('tr:first > th, tr:first > td').length;
                if (colCount >= 4) {
                    var hintHtml = '<div class="lumora-table-swipe-hint d-md-none">' +
                        '<span class="d-flex align-items-center"><i class="icon-touch mr-1 text-primary"></i> <strong class="text-dark mr-1">Data Matrix:</strong> Swipe horizontally</span>' +
                        '<span class="badge badge-light border text-muted px-2 py-0 font-size-xs">&larr; Swipe &rarr;</span>' +
                        '</div>';
                    $wrap.before(hintHtml);
                }
            }
        });
    }

    initLumoraMobileTabs();
    initLumoraMobileTables();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLumoraCustomScripts);
} else {
    initLumoraCustomScripts();
}
