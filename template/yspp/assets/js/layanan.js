/* Pertahankan tautan pengurutan tabel buatan SLiMS. */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table.memberLoanList tr.dataListHeader > td').forEach(cell => {
      const heading = document.createElement('th');
      for (const attr of cell.attributes) heading.setAttribute(attr.name, attr.value);
      heading.scope = 'col';
      heading.append(...cell.childNodes);
      cell.replaceWith(heading);
    });
    document.querySelectorAll('table.memberLoanList').forEach(table => {
      const titles = [...table.querySelectorAll('th[scope=col]')].map(th => th.textContent.trim());
      if (!titles.length) return;
      table.querySelectorAll('tr:not(.dataListHeader)').forEach(row => {
        [...row.cells].forEach((td, i) => {td.dataset.label = titles[i] || '';});
      });
      table.classList.add('ys-loans');
    });
});

// Kumpulkan pilihan dan pertahankan format parameter filter milik SLiMS.
if (window.jQuery) jQuery(function ($) {
    const filters = document.getElementById('ys-filters');
    if (!filters) return;
    const form = $('#search-filter');
    form.find('input:not(.input-slider)').off('change.filter');
    // Hilangkan rentang bawaan agar judul tanpa tahun tetap dapat ditemukan.
    const order = $('#search-order');
    const apply = event => {
        event.preventDefault();
        const url = new URL(window.location.href);
        const selected = Object.fromEntries(new FormData(form[0]));
        const range = form[0].querySelector('.input-slider');
        if (range && (selected.years === range.dataset.min + ';' + range.dataset.max ||
                      !/^\d+;\d+$/.test(selected.years || ''))) delete selected.years;
        selected.sort = order.val();
        url.searchParams.delete('page');
        url.searchParams.set('filter', JSON.stringify(selected));
        window.location.assign(url.pathname + url.search);
    };
    form.off('submit.filter').on('submit.yspp', apply);
    order.off('change.sort').on('change.yspp', apply);
    filters.open = matchMedia('(min-width:768px)').matches;
    filters.addEventListener('toggle', () => {
        if (filters.open) form.find('.input-slider').data('ionRangeSlider')?.update({});
    });
    document.getElementById('ys-edit')?.addEventListener('click', () => {
        const search = document.getElementById('search-input');
        if (search) {search.focus(); search.select();}
    });
});

