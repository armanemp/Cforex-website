/**
 * CFOREX WordPress admin interactions.
 *
 * Keep both native Screen Options and Help controls available while switching
 * between their mutually exclusive panels. WordPress core hides the inactive
 * toggle with an inline visibility style; this handler preserves the core
 * events and accessibility state while allowing direct panel switching.
 */
(function ($) {
  'use strict';

  if (!$) {
    return;
  }

  $(function () {
    const $screenMeta = $('#screen-meta');
    const $screenMetaLinks = $('#screen-meta-links');
    const $buttons = $screenMetaLinks.find('.show-settings');
    const $panels = $('#screen-options-wrap, #contextual-help-wrap');

    if (!$screenMeta.length || !$buttons.length || !$panels.length) {
      return;
    }

    // Remove only the handler installed by WordPress core. Other plugin
    // listeners remain untouched.
    if (
      window.screenMeta &&
      typeof window.screenMeta.toggleEvent === 'function'
    ) {
      $buttons.off('click', window.screenMeta.toggleEvent);
    }

    $buttons
      .off('click.cforexScreenMeta')
      .on('click.cforexScreenMeta', function (event) {
        event.preventDefault();

        const $button = $(this);
        const controlledId =
          $button.attr('aria-controls') ||
          (($button.attr('href') || '').split('#').pop() || '');
        const panelElement = controlledId
          ? document.getElementById(controlledId)
          : null;

        if (!panelElement) {
          return;
        }

        const $panel = $(panelElement);
        const isOpen = $panel.is(':visible') && !$panel.hasClass('hidden');

        if (isOpen) {
          $panel.stop(true, true).slideUp('fast', function () {
            $panel.addClass('hidden');
            $button
              .removeClass('screen-meta-active')
              .attr('aria-expanded', 'false');

            if (!$panels.filter(':visible').length) {
              $screenMeta.hide();
            }
          });

          $button
            .removeClass('screen-meta-active')
            .attr('aria-expanded', 'false');
          $screenMetaLinks.find('.screen-meta-toggle').css('visibility', '');
          $(document).trigger('screen:options:close');
          return;
        }

        // Screen Options and Help are mutually exclusive panels, not
        // competing controls. Switch the panel without hiding either button.
        $panels
          .not($panel)
          .stop(true, true)
          .hide()
          .addClass('hidden');

        $buttons
          .not($button)
          .removeClass('screen-meta-active')
          .attr('aria-expanded', 'false');

        $screenMetaLinks
          .find('.screen-meta-toggle')
          .css('visibility', 'visible');

        $screenMeta.show();
        $panel.removeClass('hidden').stop(true, true).slideDown('fast', function () {
          $panel.trigger('focus');
        });

        $button
          .addClass('screen-meta-active')
          .attr('aria-expanded', 'true');

        $(document).trigger('screen:options:open');
      });
  });
})(window.jQuery);
