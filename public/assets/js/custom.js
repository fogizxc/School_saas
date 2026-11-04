document.addEventListener('DOMContentLoaded', function() {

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
        return 'lumora_parent_sidebar_retracted';
    }

    function setParentSidebarState(retracted) {
        var storageKey = getSidebarStorageKey();
        if (retracted) {
            document.documentElement.classList.add('parent-sidebar-retracted');
            $body.addClass('parent-sidebar-retracted sidebar-xs').removeClass('sidebar-mobile-main');
            localStorage.setItem(storageKey, 'true');
            $('#parentSidebarArrowToggle .parent-toggle-arrow-icon').addClass('rotated');
            $('#parentSidebarArrowToggle').attr('title', 'Expand Sidebar (Ctrl+B)');
        } else {
            document.documentElement.classList.remove('parent-sidebar-retracted', 'sidebar-xs');
            $body.removeClass('parent-sidebar-retracted sidebar-xs');
            localStorage.setItem(storageKey, 'false');
            $('#parentSidebarArrowToggle .parent-toggle-arrow-icon').removeClass('rotated');
            $('#parentSidebarArrowToggle').attr('title', 'Retract Sidebar (Ctrl+B)');
        }
        if ($flyout) $flyout.removeClass('show');
        window.dispatchEvent(new Event('resize'));
    }

    // Restore state from localStorage immediately on DOM load
    var savedState = localStorage.getItem(getSidebarStorageKey());
    setParentSidebarState(savedState === 'true');

    // Core Toggle Function
    function toggleParentSidebar(e) {
        if (e && e.preventDefault) e.preventDefault();
        var isRetracted = $body.hasClass('parent-sidebar-retracted') || document.documentElement.classList.contains('parent-sidebar-retracted');
        setParentSidebarState(!isRetracted);
    }

    // Attach click events to both Sidebar Arrow Button and Topbar Button
    $(document).on('click', '#parentSidebarArrowToggle', toggleParentSidebar);
    $(document).on('click', '#parentNavbarToggleBtn', toggleParentSidebar);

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

    // Clean generic tooltips initialization
    if (typeof $.fn.tooltip !== 'undefined') {
        $('[data-popup="tooltip"]').tooltip({
            boundary: 'window'
        });
    }

});
