// jQuery SlimScroll Plugin
// Version: 1.3.8
(function ($) {
    $.fn.extend({
        slimScroll: function (options) {
            // Default settings
            var defaults = {
                width: "auto",
                height: "250px",
                size: "7px",
                color: "#000",
                position: "right",
                distance: "1px",
                start: "top",
                opacity: 0.4,
                alwaysVisible: false,
                disableFadeOut: false,
                railVisible: false,
                railColor: "#333",
                railOpacity: 0.2,
                railDraggable: true,
                railClass: "slimScrollRail",
                barClass: "slimScrollBar",
                wrapperClass: "slimScrollDiv",
                allowPageScroll: false,
                wheelStep: 20,
                touchScrollStep: 200,
                borderRadius: "7px",
                railBorderRadius: "7px"
            };

            var settings = $.extend(defaults, options);

            return this.each(function () {
                var isOverPanel, isOverBar, isDragg, queueHide, touchDif, barHeight, percentScroll, lastScrollTop;
                var minBarHeight = 30;
                var releaseScroll = false;
                var me = $(this);

                // Handle already wrapped
                if (me.parent().hasClass(settings.wrapperClass)) {
                    var scrollTop = me.scrollTop();
                    var bar = me.closest("." + settings.barClass);
                    var rail = me.closest("." + settings.railClass);

                    setBarHeight();

                    if ($.isPlainObject(options)) {
                        if ("height" in options && options.height === "auto") {
                            me.parent().css("height", "auto");
                            me.css("height", "auto");
                            var wrapperHeight = me.parent().parent().height();
                            me.parent().css("height", wrapperHeight);
                            me.css("height", wrapperHeight);
                        }
                        if ("scrollTo" in options) {
                            scrollTop = parseInt(settings.scrollTo);
                        } else if ("scrollBy" in options) {
                            scrollTop += parseInt(settings.scrollBy);
                        } else if ("destroy" in options) {
                            bar.remove();
                            rail.remove();
                            me.unwrap();
                            return;
                        }
                        scrollContent(scrollTop, false, true);
                    }
                    return;
                }

                // Wrap content
                var wrapper = $("<div></div>")
                    .addClass(settings.wrapperClass)
                    .css({
                        position: "relative",
                        overflow: "hidden",
                        width: settings.width,
                        height: settings.height
                    });

                me.css({
                    overflow: "hidden",
                    width: settings.width,
                    height: settings.height
                });

                // Scrollbar rail
                var rail = $("<div></div>")
                    .addClass(settings.railClass)
                    .css({
                        width: settings.size,
                        height: "100%",
                        position: "absolute",
                        top: 0,
                        display: settings.alwaysVisible && settings.railVisible ? "block" : "none",
                        "border-radius": settings.railBorderRadius,
                        background: settings.railColor,
                        opacity: settings.railOpacity,
                        zIndex: 90
                    });

                // Scrollbar
                var bar = $("<div></div>")
                    .addClass(settings.barClass)
                    .css({
                        background: settings.color,
                        width: settings.size,
                        position: "absolute",
                        top: 0,
                        opacity: settings.opacity,
                        display: settings.alwaysVisible ? "block" : "none",
                        "border-radius": settings.borderRadius,
                        zIndex: 99
                    });

                // Set scrollbar position
                var posCss = (settings.position === "right") ? { right: settings.distance } : { left: settings.distance };
                rail.css(posCss);
                bar.css(posCss);

                // Wrap and append
                me.wrap(wrapper);
                me.parent().append(bar);
                me.parent().append(rail);

                // Make scrollbar draggable
                if (settings.railDraggable) {
                    bar.on("mousedown", function (e) {
                        var $doc = $(document);
                        isDragg = true;
                        var t = parseFloat(bar.css("top"));
                        var pageY = e.pageY;

                        $doc.on("mousemove.slimscroll", function (e) {
                            var currTop = t + e.pageY - pageY;
                            bar.css("top", currTop);
                            scrollContent(0, bar.position().top, false);
                        });

                        $doc.on("mouseup.slimscroll", function () {
                            isDragg = false;
                            hideBar();
                            $doc.off(".slimscroll");
                        });

                        return false;
                    }).on("selectstart.slimscroll", function (e) {
                        e.stopPropagation();
                        e.preventDefault();
                        return false;
                    });
                }

                // Mousewheel handling
                function _onWheel(e) {
                    if (!isOverPanel) return;
                    var delta = 0;
                    if (e.originalEvent.wheelDelta) {
                        delta = -e.originalEvent.wheelDelta / 120;
                    }
                    if (e.originalEvent.detail) {
                        delta = e.originalEvent.detail / 3;
                    }
                    scrollContent(delta, true);
                    e.preventDefault();
                }

                function scrollContent(y, isWheel, isJump) {
                    releaseScroll = false;
                    var delta = y;
                    var maxTop = me.outerHeight() - bar.outerHeight();

                    if (isWheel) {
                        delta = parseInt(bar.css("top")) + y * parseInt(settings.wheelStep) / 100 * bar.outerHeight();
                        delta = Math.min(Math.max(delta, 0), maxTop);
                        bar.css({ top: delta + "px" });
                    }

                    percentScroll = parseInt(bar.css("top")) / (me.outerHeight() - bar.outerHeight());
                    delta = percentScroll * (me[0].scrollHeight - me.outerHeight());

                    if (isJump) {
                        delta = y;
                        var offsetTop = delta / me[0].scrollHeight * me.outerHeight();
                        bar.css({ top: offsetTop + "px" });
                    }

                    me.scrollTop(delta);
                    showBar();
                    hideBar();
                }

                function setBarHeight() {
                    barHeight = Math.max(me.outerHeight() / me[0].scrollHeight * me.outerHeight(), minBarHeight);
                    bar.css({ height: barHeight + "px" });
                    var display = (barHeight === me.outerHeight()) ? "none" : "block";
                    bar.css({ display: display });
                }

                function showBar() {
                    setBarHeight();
                    if (settings.railVisible) rail.fadeIn("fast");
                    bar.fadeIn("fast");
                }

                function hideBar() {
                    if (!settings.alwaysVisible) {
                        queueHide = setTimeout(function () {
                            if (!isOverPanel && !isOverBar && !isDragg) {
                                bar.fadeOut("slow");
                                rail.fadeOut("slow");
                            }
                        }, 1000);
                    }
                }

                // Init
                setBarHeight();
                if (settings.start === "bottom") {
                    bar.css({ top: me.outerHeight() - bar.outerHeight() });
                    scrollContent(0, true);
                } else if (settings.start !== "top") {
                    scrollContent($(settings.start).position().top, null, true);
                }

                // Event bindings
                me.on("mousewheel DOMMouseScroll", _onWheel);
                me.hover(function () {
                    isOverPanel = true;
                    showBar();
                    hideBar();
                }, function () {
                    isOverPanel = false;
                    hideBar();
                });

            });
        }
    });

    $.fn.extend({
        slimscroll: $.fn.slimScroll
    });
})(jQuery);
