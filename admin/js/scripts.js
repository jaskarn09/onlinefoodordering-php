$(function () {
    "use strict";

    // -----------------------------
    // Utility Functions
    // -----------------------------

    const setSidebarAndContentHeight = () => {
        const width = window.innerWidth || screen.width;
        const height = (window.innerHeight || screen.height) - 70;
        const adjustedHeight = Math.max(height, 1);

        if (width < 1170) {
            $("body").addClass("mini-sidebar");
            $(".navbar-brand span").hide();
            $(".scroll-sidebar, .slimScrollDiv")
                .css("overflow-x", "visible")
                .parent()
                .css("overflow", "visible");
            $(".sidebartoggler i").addClass("ti-menu");
        } else {
            $("body").removeClass("mini-sidebar");
            $(".navbar-brand span").show();
        }

        if (adjustedHeight > 70) {
            $(".page-wrapper").css("min-height", adjustedHeight + "px");
        }
    };

    const toggleMiniSidebar = () => {
        $("body").toggleClass("mini-sidebar");
        $("body").trigger("resize");

        const isMini = $("body").hasClass("mini-sidebar");
        $(".navbar-brand span").toggle(!isMini);

        $(".scroll-sidebar, .slimScrollDiv")
            .css("overflow-x", isMini ? "visible" : "hidden")
            .parent()
            .css("overflow", "visible");
    };

    const toggleSidebar = () => {
        $("body").toggleClass("show-sidebar");
        $(".nav-toggler i")
            .toggleClass("mdi-menu mdi-close");
    };

    const toggleSearchBox = () => {
        $(".app-search").slideToggle(200);
    };

    const highlightActiveSidebarLinks = () => {
        const currentUrl = window.location.href;
        let activeLink = $(`ul#sidebarnav a[href="${currentUrl}"]`)
            .addClass("active")
            .parent()
            .addClass("active");

        while (activeLink.is("li")) {
            activeLink = activeLink.parent().addClass("in").parent().addClass("active");
        }
    };

    const initSlimScrolls = () => {
        const slimScrollOptions = {
            position: "right",
            size: "5px",
            color: "#dcdcdc"
        };

        $(".scroll-sidebar").slimScroll({ ...slimScrollOptions, position: "left", height: "100%" });
        $(".message-center").slimScroll(slimScrollOptions);
        $(".aboutscroll").slimScroll({ ...slimScrollOptions, height: "80" });
        $(".message-scroll").slimScroll({ ...slimScrollOptions, height: "570" });
        $(".chat-box").slimScroll({ ...slimScrollOptions, height: "470" });
        $(".slimscrollright").slimScroll({ ...slimScrollOptions, height: "100%" });
    };

    // -----------------------------
    // Event Bindings
    // -----------------------------

    $(".preloader").fadeOut();

    $(document).on("click", ".mega-dropdown", e => e.stopPropagation());

    $(window).on("load resize", setSidebarAndContentHeight);

    $(".sidebartoggler").on("click", toggleMiniSidebar);

    $(".nav-toggler").on("click", toggleSidebar);

    $(".search-box a, .search-box .app-search .srh-btn").on("click", toggleSearchBox);

    $(".floating-labels .form-control")
        .on("focus blur", function (e) {
            $(this).parents(".form-group").toggleClass(
                "focused",
                e.type === "focus" || this.value.length > 0
            );
        })
        .trigger("blur");

    highlightActiveSidebarLinks();

    $("#sidebarnav").metisMenu();

    initSlimScrolls();

    $("body").trigger("resize");

    $(".list-task li label").on("click", function () {
        $(this).toggleClass("task-done");
    });

    $("#to-recover").on("click", function () {
        $("#loginform").slideUp();
        $("#recoverform").fadeIn();
    });

    $('a[data-action="collapse"]').on("click", function (e) {
        e.preventDefault();
        $(this)
            .closest(".card")
            .find('[data-action="collapse"] i')
            .toggleClass("ti-minus ti-plus")
            .end()
            .children(".card-body")
            .collapse("toggle");
    });

    $('a[data-action="expand"]').on("click", function (e) {
        e.preventDefault();
        $(this)
            .closest(".card")
            .find('[data-action="expand"] i')
            .toggleClass("mdi-arrow-expand mdi-arrow-compress")
            .end()
            .toggleClass("card-fullscreen");
    });

    $('a[data-action="close"]').on("click", function () {
        $(this).closest(".card").slideUp("fast");
    });
});
