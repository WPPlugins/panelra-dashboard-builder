/* Panelra 2.2.0 — optional Folderra content analytics. */
(function ($) {
    'use strict';
    var cfg = window.pnlrdbFolderra || {};
    if (!cfg.ajaxUrl || !cfg.nonce) { return; }
    var labels = cfg.i18n || {};

    function safeUrl(input) {
        if (typeof input !== 'string' || !input) { return ''; }
        try {
            var url = new URL(input, window.location.href);
            return /^(https?:)$/.test(url.protocol) ? url.href : '';
        } catch (e) {
            return '';
        }
    }

    function renderItems($container, items) {
        $container.empty();
        if (!Array.isArray(items) || !items.length) {
            $('<p class="pnlrdb-fra__message">').text(labels.empty || 'No views recorded for this period yet.').appendTo($container);
            return;
        }
        var $list = $('<ol class="pnlrdb-fra__list">');
        items.forEach(function (item, index) {
            var title = (item && typeof item.title === 'string' && item.title) || '(Untitled)';
            var views = Math.max(0, parseInt(item && item.views, 10) || 0);
            var editUrl = safeUrl(item && item.edit_url);
            var viewUrl = safeUrl(item && item.view_url);
            var $li = $('<li class="pnlrdb-fra__item">');
            $('<span class="pnlrdb-fra__rank">').text(index + 1).appendTo($li);
            var $text = $('<div class="pnlrdb-fra__item-info">').appendTo($li);
            if (editUrl) {
                $('<a class="pnlrdb-fra__title">').attr('href', editUrl).text(title).appendTo($text);
            } else {
                $('<span class="pnlrdb-fra__title">').text(title).appendTo($text);
            }
            if (viewUrl) {
                $('<a class="pnlrdb-fra__view">').attr({href:viewUrl,target:'_blank',rel:'noopener noreferrer'}).text(labels.view || 'View').appendTo($text);
            }
            $('<span class="pnlrdb-fra__count">').text(views.toLocaleString() + ' ' + (labels.views || 'views')).appendTo($li);
            $list.append($li);
        });
        $container.append($list);
    }

    function load($card, period) {
        var $results = $card.find('.pnlrdb-fra__results');
        var previous = $card.data('folderraRequest');
        if (previous && previous.readyState !== 4) { previous.abort(); }
        $results.empty().text(labels.loading || 'Loading content views…').addClass('is-loading');
        var type = $card.attr('data-folderra-type');
        var req = $.ajax({
            url: cfg.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: { action: 'fold82sm_get_mini_analytics', nonce: cfg.nonce, post_type: type, period: period }
        });
        $card.data('folderraRequest', req);
        req.done(function (resp) {
            if ($card.data('folderraRequest') !== req) { return; }
            $results.removeClass('is-loading');
            if (!resp || resp.success !== true || !resp.data || !Array.isArray(resp.data[type])) {
                $results.text(labels.error || 'Unable to load Folderra analytics. Please refresh the page.');
                return;
            }
            renderItems($results, resp.data[type]);
        });
        req.fail(function (xhr, status) {
            if (status === 'abort' || $card.data('folderraRequest') !== req) { return; }
            $results.removeClass('is-loading').text(labels.error || 'Unable to load Folderra analytics. Please refresh the page.');
        });
    }

    $(function () {
        $('.pnlrdb-fra[data-folderra-type] .pnlrdb-fra__periods').each(function () {
            var $card = $(this).closest('.pnlrdb-fra');
            load($card, $card.attr('data-default-period') || 'week');
        });
    });
    $(document).on('click', '.pnlrdb-fra__period', function () {
        var $button = $(this);
        var $card = $button.closest('.pnlrdb-fra');
        var period = $button.attr('data-period');
        if (!/^(today|week|month|year|all)$/.test(period || '')) { return; }
        $card.find('.pnlrdb-fra__period').removeClass('is-active').attr('aria-pressed', 'false');
        $button.addClass('is-active').attr('aria-pressed', 'true');
        load($card, period);
    });
})(jQuery);
