/** Panelra 2.1.1 — Menu tab UI only. All inputs remain in the Settings API form. */
(function () {
  'use strict';
  function initMenuRenamer() {
    var root = document.getElementById('pnlrdb-menu-renamer');
    if (!root) { return; }
    var search = document.getElementById('pnlrdb-menu-search');
    var onlyCustomized = document.getElementById('pnlrdb-menu-modified-only');
    var rows = Array.prototype.slice.call(root.querySelectorAll('.pnlrdb-menu-renamer__row'));
    var visibleCount = document.getElementById('pnlrdb-menu-visible-count');
    var totalCount = document.getElementById('pnlrdb-menu-total-count');
    var customCount = document.getElementById('pnlrdb-menu-custom-count');
    var noResults = document.getElementById('pnlrdb-menu-no-results');
    totalCount.textContent = String(rows.length);

    function update() {
      var query = search.value.toLocaleLowerCase().trim();
      var customized = 0;
      var visible = 0;
      rows.forEach(function (row) {
        var field = row.querySelector('.pnlrdb-menu-renamer__input');
        var hasCustom = field.value.trim().length > 0;
        var badge = row.querySelector('.pnlrdb-menu-renamer__badge');
        var clear = row.querySelector('.pnlrdb-menu-renamer__clear');
        if (hasCustom) { customized++; }
        badge.hidden = !hasCustom;
        clear.hidden = !hasCustom;
        var haystack = (row.getAttribute('data-menu-search') + ' ' + field.value).toLocaleLowerCase();
        var show = (!query || haystack.indexOf(query) !== -1) && (!onlyCustomized.checked || hasCustom);
        row.hidden = !show;
        if (show) { visible++; }
      });
      customCount.textContent = String(customized);
      visibleCount.textContent = String(visible);
      noResults.hidden = visible !== 0;
    }

    search.addEventListener('input', update);
    onlyCustomized.addEventListener('change', update);
    rows.forEach(function (row) {
      var field = row.querySelector('.pnlrdb-menu-renamer__input');
      var clear = row.querySelector('.pnlrdb-menu-renamer__clear');
      field.addEventListener('input', update);
      clear.addEventListener('click', function () {
        field.value = '';
        update();
        field.focus();
      });
    });
    update();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMenuRenamer);
  } else {
    initMenuRenamer();
  }
}());
