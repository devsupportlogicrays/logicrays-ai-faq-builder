// Updated Toggle/Accordion interactivity - Simplified for single accordion style
(function($) {
    'use strict';
    
    // Add custom easing functions
    $.easing.easeOutCubic = function (x, t, b, c, d) {
        return c * ((t = t/d - 1) * t * t + 1) + b;
    };
    
    $.easing.easeInOutCubic = function (x, t, b, c, d) {
        if ((t/=d/2) < 1) return c/2*t*t*t + b;
        return c/2*((t-=2)*t*t + 2) + b;
    };
    
    $(document).ready(function() {
        initializeFAQs();
    });
    
    function initializeFAQs() {
        
        // Handle ACCORDION style only (unified toggle and accordion behavior)
        $('.ai-faq-accordion .ai-faq-toggle-button').on('click keypress', function(e) {
            if (e.type === 'keypress' && e.which !== 13 && e.which !== 32) {
                return;
            }
            
            e.preventDefault();
            
            var $button = $(this);
            var $item = $button.closest('.ai-faq-item');
            var $container = $button.closest('.ai-faq-container');
            var targetId = $button.attr('aria-controls');
            var $answer = targetId ? $('#' + targetId) : $button.next('.ai-faq-answer');
            var isOpen = $button.attr('aria-expanded') === 'true';
            
            if (!$answer.length) return;
            
            // Check if this should behave as accordion (close others) or individual toggles
            var isAccordion = !$container.hasClass('ai-faq-individual-toggle');
            
            if (isAccordion) {
                // Close all other accordion items (accordion behavior)
                $container.find('.ai-faq-toggle-button').not($button).each(function() {
                    var $otherButton = $(this);
                    var $otherItem = $otherButton.closest('.ai-faq-item');
                    var otherTargetId = $otherButton.attr('aria-controls');
                    var $otherAnswer = otherTargetId ? $('#' + otherTargetId) : $otherButton.next('.ai-faq-answer');
                    
                    if (!$otherAnswer.length) return;
                    
                    $otherButton.attr('aria-expanded', 'false');
                    $otherAnswer.attr('aria-hidden', 'true');
                    $otherItem.removeClass('active');
                });
            }
            
            // Toggle current item using pure CSS transitions
            if (isOpen) {
                // Close current item
                $button.attr('aria-expanded', 'false');
                $answer.attr('aria-hidden', 'true');
                $item.removeClass('active');
            } else {
                // Open current item
                $button.attr('aria-expanded', 'true');
                $answer.attr('aria-hidden', 'false');
                $item.addClass('active');
                
                // Scroll to question if it's now open and not fully visible
                setTimeout(function() {
                    var questionTop = $button.offset().top;
                    var windowTop = $(window).scrollTop();
                    var windowHeight = $(window).height();
                    
                    if (questionTop < windowTop || questionTop > windowTop + windowHeight - 100) {
                        $('html, body').animate({
                            scrollTop: questionTop - 20
                        }, 400, 'easeOutCubic');
                    }
                }, 100);
            }
        });
        
        // Handle keyboard navigation for accordion buttons
        $('.ai-faq-accordion .ai-faq-toggle-button').on('keydown', function(e) {
            var $buttons = $('.ai-faq-accordion .ai-faq-toggle-button');
            var currentIndex = $buttons.index(this);
            var $target;
            
            switch(e.which) {
                case 38: // Up arrow
                    e.preventDefault();
                    $target = currentIndex > 0 ? $buttons.eq(currentIndex - 1) : $buttons.last();
                    $target.focus();
                    break;
                    
                case 40: // Down arrow
                    e.preventDefault();
                    $target = currentIndex < $buttons.length - 1 ? $buttons.eq(currentIndex + 1) : $buttons.first();
                    $target.focus();
                    break;
                    
                case 36: // Home
                    e.preventDefault();
                    $buttons.first().focus();
                    break;
                    
                case 35: // End
                    e.preventDefault();
                    $buttons.last().focus();
                    break;
            }
        });
        
        // Initialize accordion items with proper icon state
        $('.ai-faq-accordion .ai-faq-item').each(function() {
            var $item = $(this);
            var $button = $item.find('.ai-faq-toggle-button');
            var $answer = $item.find('.ai-faq-answer');
            var isActive = $item.hasClass('active');
            
            // Set initial aria attributes
            $button.attr('aria-expanded', isActive ? 'true' : 'false');
            $answer.attr('aria-hidden', isActive ? 'false' : 'true');
            
            // Set initial visual state - ensure CSS transitions work properly
            if (isActive) {
                $answer.css({
                    'max-height': '1000px',
                    'padding': '15px',
                    'opacity': '1'
                });
            } else {
                $answer.css({
                    'max-height': '0',
                    'padding': '0 15px',
                    'opacity': '0'
                });
            }
        });
        
        // Apply custom colors from WordPress settings
        applyCustomColors();
    }
    
    function applyCustomColors() {
        var primaryColor = getComputedStyle(document.documentElement).getPropertyValue('--ai-faq-primary-color').trim();
        var secondaryColor = getComputedStyle(document.documentElement).getPropertyValue('--ai-faq-secondary-color').trim();
        
        if (!primaryColor && typeof aiFactSettings !== 'undefined') {
            primaryColor = aiFactSettings.primaryColor || '#0073aa';
            secondaryColor = aiFactSettings.secondaryColor || '#f1f1f1';
            
            // Apply colors via CSS custom properties
            document.documentElement.style.setProperty('--ai-faq-primary-color', primaryColor);
            document.documentElement.style.setProperty('--ai-faq-secondary-color', secondaryColor);
            document.documentElement.style.setProperty('--ai-faq-primary-hover', darkenColor(primaryColor, 15));
        }
    }
    
    function darkenColor(hex, percent) {
        // Remove # if present
        hex = hex.replace('#', '');
        
        // Parse r, g, b values
        var r = parseInt(hex.substr(0, 2), 16);
        var g = parseInt(hex.substr(2, 2), 16);
        var b = parseInt(hex.substr(4, 2), 16);
        
        // Darken each component
        r = Math.max(0, Math.floor(r * (100 - percent) / 100));
        g = Math.max(0, Math.floor(g * (100 - percent) / 100));
        b = Math.max(0, Math.floor(b * (100 - percent) / 100));
        
        // Convert back to hex
        return '#' + 
               (r < 16 ? '0' : '') + r.toString(16) +
               (g < 16 ? '0' : '') + g.toString(16) +
               (b < 16 ? '0' : '') + b.toString(16);
    }
    
    // Reinitialize when content is loaded via AJAX
    $(document).on('ai-faq-loaded', function() {
        initializeFAQs();
    });
    
})(jQuery);