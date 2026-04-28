/**
 * FAQ Groups Frontend JavaScript
 *
 * @package Logicrays_AI_FAQ_Builder
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        initializeFAQAccordion();
    });

    function initializeFAQAccordion() {
        // Handle FAQ accordion toggle
        $(document).on('click', '.ai-faq-question', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var $item = $button.closest('.ai-faq-item');
            var $answer = $item.find('.ai-faq-answer');
            var answerId = $button.attr('aria-controls');
            var isExpanded = $button.attr('aria-expanded') === 'true';

            // Toggle current item
            $button.attr('aria-expanded', !isExpanded);
            $answer.attr('aria-hidden', isExpanded);
            
            if (isExpanded) {
                $answer.slideUp(300);
                $item.removeClass('ai-faq-item-active');
            } else {
                $answer.slideDown(300);
                $item.addClass('ai-faq-item-active');
            }

            // Optional: Close other items in accordion style
            var $container = $button.closest('.ai-faq-container');
            if ($container.hasClass('ai-faq-accordion')) {
                $container.find('.ai-faq-item').not($item).each(function() {
                    var $otherItem = $(this);
                    var $otherButton = $otherItem.find('.ai-faq-question');
                    var $otherAnswer = $otherItem.find('.ai-faq-answer');
                    
                    $otherButton.attr('aria-expanded', 'false');
                    $otherAnswer.attr('aria-hidden', 'true').slideUp(300);
                    $otherItem.removeClass('ai-faq-item-active');
                });
            }
        });

        // Handle keyboard navigation
        $(document).on('keydown', '.ai-faq-question', function(e) {
            // Enter or Space to toggle
            if (e.which === 13 || e.which === 32) {
                e.preventDefault();
                $(this).click();
            }
        });
    }

})(jQuery);