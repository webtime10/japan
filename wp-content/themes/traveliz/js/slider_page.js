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

    function setTrackShift($items, px, animate) {
        $items.css({
            transition: animate ? 'transform 200ms ease' : 'none',
            transform: px ? 'translateX(' + px + 'px)' : 'none'
        });
    }

    // Обработка клика на стрелку вправо
    $(document).on('click', ".now-carousel-button-right", function () {
        var carusel = $(this).parents('.now-carousel');
        if (isCarouselRtl(carusel)) {
            left_carusel(carusel);
        } else {
            right_carusel(carusel);
        }
        return false;
    });

    // Обработка клика на стрелку влево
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
        var step = slideStep($carusel, $blocks.eq(-1));
        $blocks.eq(-1).clone().prependTo($items);
        setTrackShift($items, -step, false);
        $items[0].offsetHeight;
        setTrackShift($items, 0, true);

        window.setTimeout(function () {
            $items.find('.now-carousel-block').eq(-1).remove();
            setTrackShift($items, 0, false);
            setActiveCenter($carusel, false);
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
        var step = slideStep($carusel, $blocks.eq(0));
        setTrackShift($items, -step, true);

        window.setTimeout(function () {
            $items.find('.now-carousel-block').eq(0).clone().appendTo($items);
            $items.find('.now-carousel-block').eq(0).remove();
            setTrackShift($items, 0, false);
            setActiveCenter($carusel, false);
            animating = false;
        }, 200);
    }

    function setActiveCenter(carusel, preserveIfAlreadyActive) {
        var $carusel = $(carusel);
        var $wrapper = $carusel.find(".now-carousel-wrapper").first();
        if (!$wrapper.length) return;

        // If server already marked some slide as active, preserve it during initial init.
        if (preserveIfAlreadyActive) {
            if ($carusel.find(".now-carousel-items .now-carousel-block.is-active").length) {
                return;
            }
        }

        var wrapperRect = $wrapper[0].getBoundingClientRect();
        var wrapperLeft = wrapperRect.left;
        var wrapperRight = wrapperRect.right;
        var visibleLeft = Math.max(wrapperLeft, 0);
        var visibleRight = Math.min(wrapperRight, window.innerWidth || document.documentElement.clientWidth);
        if (visibleRight <= visibleLeft) {
            visibleLeft = wrapperLeft;
            visibleRight = wrapperRight;
        }
        var viewCenter = (visibleLeft + visibleRight) / 2;

        var visibleBlocks = [];
        $carusel.find(".now-carousel-items .now-carousel-block").each(function () {
            var el = this;
            var rect = el.getBoundingClientRect();
            var left = rect.left;
            var right = rect.right;

            // блок считается видимым, если он хотя бы частично попадает в область wrapper
            if (right > wrapperLeft && left < wrapperRight) {
                var center = left + rect.width / 2;
                visibleBlocks.push({ el: $(el), center: center });
            }
        });

        var $blocks = $carusel.find(".now-carousel-items .now-carousel-block");
        $blocks.removeClass("is-active");

        if (visibleBlocks.length === 0) {
            // Fallback: mark the middle block active (works with flex + justify-content center).
            if ($blocks.length) {
                var midIndex = Math.floor($blocks.length / 2);
                $blocks.eq(midIndex).addClass("is-active");
            }
            return;
        }

        // находим блок, чей центр ближе всего к центру области просмотра
        var active = visibleBlocks.reduce(function (best, curr) {
            if (!best) return curr;
            return (Math.abs(curr.center - viewCenter) < Math.abs(best.center - viewCenter)) ? curr : best;
        }, null);

        // если по геометрии не получилось выбрать - ставим "центр" по индексу
        if (active && active.el) {
            active.el.addClass("is-active");
        } else if ($blocks.length) {
            var midIndex = Math.floor($blocks.length / 2);
            $blocks.eq(midIndex).addClass("is-active");
        }
    }

    // Инициализация: выбираем именно seasons (slider-pogoda), иначе другая карусель может перехватить active.
    function initCarouselActive() {
        // First try visible seasons block (ACF). If none found, fallback to first.
        var $carousel = $('.slider-pogoda:visible .now-carousel').first();
        if (!$carousel.length) {
            $carousel = $('.slider-pogoda .now-carousel').first();
        }
        if (!$carousel.length) return;

        // Если сервер уже отметил активный слайд (is-active), сохраняем его.
        // Иначе ставим актив на "середину" и потом уточняем геометрией.
        var $blocks = $carousel.find(".now-carousel-items .now-carousel-block");
        var hasActive = $blocks.filter(".is-active").length > 0;

        if (!hasActive && $blocks.length) {
            $blocks.removeClass("is-active");
            $blocks.eq(Math.floor($blocks.length / 2)).addClass("is-active");
        }

        setActiveCenter($carousel, true);
    }
    initCarouselActive();
    // Доп. повторы: размеры/offsets могут корректно появляться не сразу
    setTimeout(initCarouselActive, 250);
    setTimeout(initCarouselActive, 800);
    window.addEventListener('load', initCarouselActive);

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

    // Навели курсор на карусель
    $(document).on('mouseenter', '.now-carousel', function () { $(this).addClass('now-hover'); });
    // Убрали курсор с карусели
    $(document).on('mouseleave', '.now-carousel', function () { $(this).removeClass('now-hover'); });
});
