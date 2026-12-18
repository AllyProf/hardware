@if($multiBusiness)
<div class="alert alert-info py-2 mb-3">
  <i class="fa fa-store"></i>
  @if(!empty($branchFilterId))
    Choose which business type this item belongs to for <strong>{{ active_branch()?->name ?? 'this branch' }}</strong> — categories and units update automatically.
  @else
    Your shop has <strong>{{ count($businessTypes) }}</strong> business types. Choose which one this item belongs to — categories and units will update automatically.
  @endif
</div>
<div class="form-group">
  <label class="control-label">Business Type <span class="text-danger">*</span></label>
  <select class="form-control" name="business_type_key" id="itemBusinessTypeKey" required>
    <option value="">Select Business Type</option>
    @foreach($businessTypes as $type)
      <option value="{{ $type['key'] }}" {{ (string) old('business_type_key', $defaultBusinessTypeKey ?? '') === (string) $type['key'] ? 'selected' : '' }}>
        {{ $type['label'] }}
      </option>
    @endforeach
  </select>
  <small class="text-muted">Items are grouped by business type in stock and POS filters.</small>
</div>
@elseif(! empty($defaultBusinessTypeKey))
<input type="hidden" name="business_type_key" id="itemBusinessTypeKey" value="{{ $defaultBusinessTypeKey }}">
@elseif(count($businessTypes) === 0)
<div class="alert alert-warning py-2 mb-3">
  <i class="fa fa-exclamation-triangle"></i>
  No business type set up yet.
  <a href="{{ route('categories.index') }}" class="alert-link">Set up Categories</a> or
  <a href="{{ route('packagings.index') }}" class="alert-link">Packaging & Units</a> first.
</div>
@endif

@push('scripts')
<script>
(function () {
  const categoriesPayload = @json($categoriesPayload ?? []);
  const packagingsPayload = @json($packagingsPayload ?? []);
  const multiBusiness = @json($multiBusiness ?? false);
  const defaultBusinessTypeKey = @json($defaultBusinessTypeKey ?? null);

  function pickDefaultBasePackaging() {
    const $select = $('#itemBasePackagingSelect');
    if (!$select.length) {
      return;
    }

    if ($select.val()) {
      return;
    }

    let picked = '';
    $select.find('option').each(function () {
      const id = String($(this).val() || '');
      const name = String($(this).data('name') || $(this).text() || '');
      if (!id) {
        return;
      }
      if (/\b(piece|pieces|pcs|pc|each|single|unit|part|parts)\b/i.test(name)) {
        picked = id;
        return false;
      }
      if (!picked) {
        picked = id;
      }
    });

    if (picked) {
      $select.val(picked);
    }
  }

  function matchesBusinessType(item, typeKey) {
    if (!typeKey || !multiBusiness) {
      return true;
    }

    const key = item.business_type_key || 'other';

    return key === typeKey || key === 'other';
  }

  function packagingOptionsHtml(typeKey, selectedId) {
    let html = '<option value="">Select Unit</option>';

    packagingsPayload
      .filter(function (pkg) {
        return matchesBusinessType(pkg, typeKey);
      })
      .forEach(function (pkg) {
        const selected = String(selectedId || '') === String(pkg.id) ? ' selected' : '';
        const name = String(pkg.name || '').replace(/"/g, '&quot;');
        html += '<option value="' + pkg.id + '" data-name="' + name + '"' + selected + '>' + pkg.name + '</option>';
      });

    return html;
  }

  function repopulatePackagingSelect(selectEl, typeKey, selectedId) {
    const $select = $(selectEl);
    const keep = selectedId !== undefined ? selectedId : $select.val();
    $select.html(packagingOptionsHtml(typeKey, keep));

    if (!$select.val() && keep) {
      $select.val('');
    }
  }

  function sellingPackageRowHtml(typeKey) {
    const editablePrices = String($('#sellingPackagesWrap').data('editable-prices') || '') === '1';
    const priceColHtml = editablePrices
      ? '<div class="sell-pkg-price pl-2" style="width:130px;max-width:130px;flex:0 0 130px;">' +
          '<input type="number" class="form-control sell-pkg-selling-price" value="0" min="0" step="1" placeholder="0">' +
        '</div>'
      : '';

    return (
      '<div class="selling-package-row mt-2">' +
        '<div class="d-flex align-items-end">' +
          '<div class="flex-grow-1 pr-2">' +
            '<select class="form-control sell-pkg-select" required>' + packagingOptionsHtml(typeKey) + '</select>' +
          '</div>' +
          '<div class="pkg-qty-col sell-pkg-contains">' +
            '<span class="sell-pkg-qty-label d-none">Qty</span>' +
            '<input type="number" class="form-control sell-pkg-qty text-center" value="1" min="1" step="1">' +
          '</div>' +
          priceColHtml +
          '<div class="pl-2 sell-pkg-remove" style="width:28px;flex:0 0 28px;">' +
            '<button type="button" class="btn btn-sm btn-link text-danger p-0 remove-selling-package" title="Remove"><i class="fa fa-times"></i></button>' +
          '</div>' +
        '</div>' +
      '</div>'
    );
  }

  function updateSellingPackageTemplate(typeKey) {
    const tpl = document.getElementById('sellingPackageRowTemplate');
    if (!tpl) {
      return;
    }

    const wrap = document.createElement('div');
    wrap.innerHTML = sellingPackageRowHtml(typeKey).trim();
    const row = wrap.firstElementChild;
    if (!row) {
      return;
    }

    while (tpl.content.firstChild) {
      tpl.content.removeChild(tpl.content.firstChild);
    }
    tpl.content.appendChild(row);
  }

  window.filterItemFormByBusinessType = function (typeKey) {
    const $catSelect = $('#itemCategorySelect');
    const currentCat = $catSelect.val();

    $catSelect.find('option:not(:first)').remove();

    categoriesPayload
      .filter(function (cat) {
        return matchesBusinessType(cat, typeKey);
      })
      .forEach(function (cat) {
        $catSelect.append('<option value="' + cat.id + '">' + cat.name + '</option>');
      });

    if (currentCat && $catSelect.find('option[value="' + currentCat + '"]').length) {
      $catSelect.val(currentCat);
    } else {
      $catSelect.val('');
    }

    repopulatePackagingSelect('#itemBasePackagingSelect', typeKey);
    pickDefaultBasePackaging();
    repopulatePackagingSelect('#itemReceivingPackagingSelect', typeKey);
    $('#sellingPackagesList .sell-pkg-select').each(function () {
      repopulatePackagingSelect(this, typeKey);
    });
    updateSellingPackageTemplate(typeKey);

    if (typeof refreshBaseUnitLabels === 'function') {
      refreshBaseUnitLabels();
    } else {
      if (typeof refreshReceivingQtyField === 'function') {
        refreshReceivingQtyField();
      }
      if (typeof refreshAllSellingPackageQtyRows === 'function') {
        refreshAllSellingPackageQtyRows();
      }
    }
  };

  $(document).ready(function () {
    const $typeSelect = $('#itemBusinessTypeKey');

    if (!$typeSelect.length) {
      return;
    }

    function applyFilter() {
      const typeKey = $typeSelect.val() || defaultBusinessTypeKey || '';
      filterItemFormByBusinessType(typeKey);
    }

    if (multiBusiness) {
      $typeSelect.on('change', applyFilter);
    }

    applyFilter();
  });
})();
</script>
@endpush
