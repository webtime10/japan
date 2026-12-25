jQuery(function($) {
    var animating = false;

    function isCarouselRtl(carusel) {
        var $items = $(carusel).find('.now-carousel-items').first();
        if ($items.length) {
            if ($items.attr('dir') === 'rtl' || $items.css('direction') === 'rtl') {
                return true;
            }
        }
        return document.documentElement.getAttribute('dir') === 'rtl';
    }

    function slideStep($carusel, $block) {
        var $items = $carusel.find('.now-carousel-items').first();
        var gap = parseFloat($items.css('column-gap'));
        if (isNaN(gap)) {
            gap = parseFloat($items.css('gap'));
        }
        if (isNaN(gap)) {
            gap = 0;
        }
        return $block.outerWidth() + gap;
    }

    function viewCenter($wrapper) {
        var wrapperRect = $wrapper[0].getBoundingClientRect();
        var visibleLeft = Math.max(wrapperRect.left, 0);
        var visibleRight = Math.min(wrapperRect.right, window.innerWidth || document.documentElement.clientWidth);
        if (visibleRight <= visibleLeft) {
            visibleLeft = wrapperRect.left;
            visibleRight = wrapperRect.right;
        }
        return (visibleLeft + visibleRight) / 2;
    }

    function alignX($items) {
        var value = parseFloat($items.data('alignX'));
        return isNaN(value) ? 0 : value;
    }

    function setTrackShift($items, slidePx, animate) {
        var px = alignX($items) + slidePx;
        $items.css({
            transition: animate ? 'transform 200ms ease' : 'none',
            transform: px ? 'translateX(' + px + 'px)' : 'none'
        });
    }

    function cloneBlock($block) {
        return $block.clone().removeClass('is-active');
    }

    function clearActive($carusel) {
        $carusel.find('.now-carousel-block').removeClass('is-active');
    }

    function alignActive($carusel) {
        var $items = $carusel.find('.now-carousel-items').first();
        var $wrapper = $carusel.find('.now-carousel-wrapper').first();
        var $active = $items.find('.now-carousel-block.is-active').first();
        if (!$items.length || !$wrapper.length || !$active.length) {
            return;
        }
        var rect = $active[0].getBoundingClientRect();
        var delta = viewCenter($wrapper) - (rect.left + rect.width / 2);
        if (Math.abs(delta) < 1) {
            return;
        }
        $items.data('alignX', alignX($items) + delta);
        setTrackShift($items, 0, false);
    }

    $(document).on('click', ".now-carousel-button-right", function () {
        var carusel = $(this).parents('.now-carousel');
        if (isCarouselRtl(carusel)) {
            left_carusel(carusel);
        } else {
            right_carusel(carusel);
        }
        return false;
    });

    $(document).on('click', ".now-carousel-button-left", function () {
        var carusel = $(this).parents('.now-carousel');
        if (isCarouselRtl(carusel)) {
            right_carusel(carusel);
        } else {
            left_carusel(carusel);
        }
        return false;
    });

    function left_carusel(carusel) {
        if (animating) {
            return;
        }
        var $carusel = $(carusel);
        var $items = $carusel.find('.now-carousel-items').first();
        var $blocks = $items.find('.now-carousel-block');
        if ($blocks.length < 2) {
            return;
        }

        animating = true;
        clearActive($carusel);
        $items[0].offsetHeight;
        var step = slideStep($carusel, $items.find('.now-carousel-block').eq(-1));
        cloneBlock($items.find('.now-carousel-block').eq(-1)).prependTo($items);
        setTrackShift($items, -step, false);
        $items[0].offsetHeight;
        setTrackShift($items, 0, true);

        window.setTimeout(function () {
            $items.find('.now-carousel-block').eq(-1).remove();
            setTrackShift($items, 0, false);
            setActiveCenter($carusel);
            alignActive($carusel);
            animating = false;
        }, 200);
    }

    function right_carusel(carusel) {
        if (animating) {
            return;
        }
        var $carusel = $(carusel);
        var $items = $carusel.find('.now-carousel-items').first();
        var $blocks = $items.find('.now-carousel-block');
        if ($blocks.length < 2) {
            return;
        }

        animating = true;
        clearActive($carusel);
        $items[0].offsetHeight;
        var step = slideStep($carusel, $items.find('.now-carousel-block').eq(0));
        setTrackShift($items, -step, true);

        window.setTimeout(function () {
            cloneBlock($items.find('.now-carousel-block').eq(0)).appendTo($items);
            $items.find('.now-carousel-block').eq(0).remove();
            setTrackShift($items, 0, false);
            setActiveCenter($carusel);
            alignActive($carusel);
            animating = false;
        }, 200);
    }

    function setActiveCenter(carusel) {
        var $carusel = $(carusel);
        var $wrapper = $carusel.find(".now-carousel-wrapper").first();
        if (!$wrapper.length) return;

        var wrapperRect = $wrapper[0].getBoundingClientRect();
        var center = viewCenter($wrapper);
        var visibleBlocks = [];
        $carusel.find(".now-carousel-items .now-carousel-block").each(function () {
            var rect = this.getBoundingClientRect();
            if (rect.right > wrapperRect.left && rect.left < wrapperRect.right) {
                visibleBlocks.push({ el: $(this), center: rect.left + rect.width / 2 });
            }
        });

        var $blocks = $carusel.find(".now-carousel-items .now-carousel-block");
        $blocks.removeClass("is-active");

        if (!visibleBlocks.length) {
            if ($blocks.length) {
                $blocks.eq(Math.floor($blocks.length / 2)).addClass("is-active");
            }
            return;
        }

        var active = visibleBlocks.reduce(function (best, curr) {
            if (!best) return curr;
            return (Math.abs(curr.center - center) < Math.abs(best.center - center)) ? curr : best;
        }, null);

        if (active && active.el) {
            active.el.addClass("is-active");
        } else if ($blocks.length) {
            $blocks.eq(Math.floor($blocks.length / 2)).addClass("is-active");
        }
    }

    function initCarouselActive() {
        var $carousel = $('.slider-pogoda:visible .now-carousel').first();
        if (!$carousel.length) {
            $carousel = $('.slider-pogoda .now-carousel').first();
        }
        if (!$carousel.length) return;

        setActiveCenter($carousel);
        alignActive($carousel);
    }
    initCarouselActive();
    setTimeout(initCarouselActive, 250);
    setTimeout(initCarouselActive, 800);
    window.addEventListener('load', initCarouselActive);
    window.addEventListener('resize', function () {
        var $carousel = $('.slider-pogoda .now-carousel').first();
        if (!$carousel.length || animating) return;
        setActiveCenter($carousel);
        alignActive($carousel);
    });

    var touchStartX = 0;
    var touchStartY = 0;
    var touchEndX = 0;
    var touchEndY = 0;
    var swipeCarousel = null;

    function bindSeasonSwipe() {
        var wrappers = document.querySelectorAll('.slider-pogoda .now-carousel-wrapper');
        for (var i = 0; i < wrappers.length; i++) {
            var wrapper = wrappers[i];
            if (wrapper.getAttribute('data-season-swipe') === '1') {
                continue;
            }
            wrapper.setAttribute('data-season-swipe', '1');

            wrapper.addEventListener('touchstart', function (e) {
                if (!e.touches || !e.touches.length) {
                    return;
                }
                swipeCarousel = this.closest('.now-carousel');
                touchStartX = touchEndX = e.touches[0].clientX;
                touchStartY = touchEndY = e.touches[0].clientY;
            }, { passive: true });

            wrapper.addEventListener('touchmove', function (e) {
                if (!e.touches || !e.touches.length) {
                    return;
                }
                touchEndX = e.touches[0].clientX;
                touchEndY = e.touches[0].clientY;
                var dx = Math.abs(touchStartX - touchEndX);
                var dy = Math.abs(touchStartY - touchEndY);
                if (dx > 10 && dx > dy) {
                    e.preventDefault();
                }
            }, { passive: false });

            wrapper.addEventListener('touchend', function () {
                if (!swipeCarousel) {
                    return;
                }
                var dx = touchStartX - touchEndX;
                var dy = Math.abs(touchStartY - touchEndY);
                var carusel = swipeCarousel;
                swipeCarousel = null;
                if (Math.abs(dx) < 35 || dy > 70 || Math.abs(dx) < dy) {
                    return;
                }
                if (dx > 0) {
                    right_carusel(carusel);
                } else {
                    left_carusel(carusel);
                }
            }, { passive: true });
        }
    }
    bindSeasonSwipe();

    $(document).on('mouseenter', '.now-carousel', function () { $(this).addClass('now-hover'); });
    $(document).on('mouseleave', '.now-carousel', function () { $(this).removeClass('now-hover'); });
});
