(function($){
  'use strict';

  function initializeTabs($scope){
    var $containers = ($scope && $scope.length) ? $scope : $('.ai-faq-tabs');
    $containers.each(function(){
      var $container = $(this);
      var $headers = $container.find('.ai-faq-tab-header');
      var $contents = $container.find('.ai-faq-tab-content');
      if (!$headers.length || !$contents.length) return;

      // Ensure a single active tab on load
      $headers.removeClass('active').attr('aria-selected','false');
      $contents.removeClass('active').attr('aria-hidden','true');
      $headers.eq(0).addClass('active').attr('aria-selected','true');
      $contents.eq(0).addClass('active').attr('aria-hidden','false');

      $headers.off('click.aiFaq tabs keydown.aiFaq').on('click.aiFaq tabs keydown.aiFaq', function(e){
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        var idx = $headers.index(this);
        if (idx < 0) return;
        $headers.removeClass('active').attr('aria-selected','false');
        $contents.removeClass('active').attr('aria-hidden','true');
        $headers.eq(idx).addClass('active').attr('aria-selected','true');
        $contents.eq(idx).addClass('active').attr('aria-hidden','false');
      });
    });
  }

  function initializeToggle(){
    $('.ai-faq-toggle .ai-faq-item').each(function(){
      var $item = $(this);
      var $input = $item.find('.ai-faq-toggle-input').first();
      var $label = $item.find('.ai-faq-toggle-label').first();
      var $answer = $item.find('.ai-faq-toggle-answer').first();
      if (!$input.length || !$label.length || !$answer.length) return;

      var syncState = function(isOpen){
        $input.prop('checked', isOpen);
        $label.attr('aria-expanded', isOpen ? 'true' : 'false');
        $answer.attr('aria-hidden', isOpen ? 'false' : 'true');
        $item.toggleClass('active', isOpen);
      };

      syncState($input.is(':checked'));

      $label.off('click.aiFaqToggle').on('click.aiFaqToggle', function(e){
        e.preventDefault();
        syncState(!$input.is(':checked'));
      });

      $input.off('change.aiFaqToggle').on('change.aiFaqToggle', function(){
        syncState($input.is(':checked'));
      });
    });
  }

  function init(){
    initializeTabs();
    initializeToggle();
  }

  $(document).ready(init);
  $(window).on('load', init);
  $(document).on('ai-faq-loaded', init);

})(jQuery); 