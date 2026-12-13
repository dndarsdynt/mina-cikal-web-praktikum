(function (globalWindow, $) {
  'use strict';

  $(function () {
    let activeFilter = 'all';
    const $tabs = $('#review-tabs');
    const $cards = $('[data-review-card]');
    const $empty = $('#review-empty');

    function applyFilter() {
      $tabs.find('[data-filter]').each(function () {
        $(this).toggleClass('active', $(this).attr('data-filter') === activeFilter);
      });

      let visibleCount = 0;
      $cards.each(function () {
        const $card = $(this);
        const rating = Number($card.attr('data-rating') || 5);
        let match = true;
        if (activeFilter === '5') match = rating === 5;
        else if (activeFilter === '4') match = rating === 4;
        else if (activeFilter === '3') match = rating === 3;
        else if (activeFilter === 'low') match = rating <= 2;

        $card.prop('hidden', !match);
        if (match) visibleCount++;
      });

      $empty.prop('hidden', visibleCount > 0);
    }

    $tabs.on('click', '[data-filter]', function () {
      activeFilter = $(this).attr('data-filter');
      applyFilter();
    });

    $('#review-cards-list').on('click', 'button', function () {
      const $btn = $(this);
      const replyId = $btn.attr('data-reply') || $btn.attr('data-edit-reply');
      const cancelId = $btn.attr('data-cancel-reply');
      const saveId = $btn.attr('data-save-reply');

      if (replyId) {
        $('#reply-form-' + replyId).prop('hidden', false);
        return;
      }

      if (cancelId) {
        $('#reply-form-' + cancelId).prop('hidden', true);
        return;
      }

      if (saveId) {
        const replyText = String($('#reply-text-' + saveId).val() || '').trim();
        $.post('/admin/ulasan/' + encodeURIComponent(saveId) + '/balas', {
          admin_reply: replyText
        }).done(function (res) {
          if (res && res.ok) {
            globalWindow.location.reload();
          }
        });
      }
    });
  });
})(window, jQuery);
