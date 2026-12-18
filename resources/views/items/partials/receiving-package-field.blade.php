@php
  $receivingQty = old('units_per_receiving_pack', isset($item) ? ($item->units_per_receiving_pack ?? 1) : 1);
  $receivingPackagingId = old('receiving_packaging_id', isset($item) ? ($item->receiving_packaging_id ?? '') : '');

  $basePackagingId = old('base_packaging_id');
  if ($basePackagingId === null && ! empty($item) && $item->relationLoaded('packagings')) {
      $baseFromSelling = $item->packagings
          ->sortBy('quantity_per_unit')
          ->first();
      $basePackagingId = $baseFromSelling->packaging_id ?? '';
  }
  if ($basePackagingId === null || $basePackagingId === '') {
      $types = collect($packagingTypes ?? []);
      $pieceLike = $types->first(function ($pkg) {
          return preg_match('/\b(piece|pieces|pcs|pc|each|single|unit|part|parts)\b/i', (string) ($pkg->name ?? ''));
      });
      $basePackagingId = optional($pieceLike)->id ?? optional($types->first())->id ?? '';
  }
@endphp

<style>
  .pkg-qty-col { width: 110px; max-width: 110px; flex: 0 0 110px; }
</style>

<select class="d-none" name="base_packaging_id" id="itemBasePackagingSelect">
  @foreach($packagingTypes as $pkg)
    <option value="{{ $pkg->id }}" data-name="{{ $pkg->name }}" {{ (string) $basePackagingId === (string) $pkg->id ? 'selected' : '' }}>
      {{ $pkg->name }}
    </option>
  @endforeach
</select>

<div class="form-group mb-3">
  <div class="d-flex align-items-end">
    <div class="flex-grow-1 pr-2">
      <label class="control-label mb-1" for="itemReceivingPackagingSelect">Purchased as</label>
      <select class="form-control" name="receiving_packaging_id" id="itemReceivingPackagingSelect" required>
        <option value="">Select</option>
        @foreach($packagingTypes as $pkg)
          <option value="{{ $pkg->id }}" data-name="{{ $pkg->name }}" {{ (string) $receivingPackagingId === (string) $pkg->id ? 'selected' : '' }}>
            {{ $pkg->name }}
          </option>
        @endforeach
      </select>
    </div>
    <div class="pkg-qty-col" id="receivingQtyWrap">
      <label class="control-label mb-1" id="receivingQtyLabel" for="receivingQtyInput">Qty</label>
      <input type="number"
             class="form-control text-center @error('units_per_receiving_pack') is-invalid @enderror"
             name="units_per_receiving_pack"
             id="receivingQtyInput"
             value="{{ $receivingQty }}"
             min="1"
             step="1"
             required>
      <small class="text-muted d-none" id="receivingQtyHint"></small>
    </div>
  </div>
  @error('units_per_receiving_pack') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
</div>

@push('scripts')
<script>
(function () {
  window.refreshReceivingQtyField = function () {
    const $select = $('#itemReceivingPackagingSelect');
    const $input = $('#receivingQtyInput');

    if (!$select.length || !$input.length) {
      return;
    }

    const isBase = (typeof isBasePackagingSelected === 'function')
      ? isBasePackagingSelected($select)
      : false;

    if (isBase || String($select.val() || '') === String($('#itemBasePackagingSelect').val() || '')) {
      $input.val(1).prop('readonly', true).removeClass('border-primary');
    } else {
      $input.prop('readonly', false).addClass('border-primary');
    }
  };

  $(document).ready(function () {
    $('#receivingQtyInput').on('input', function () {
      $(this).data('userEdited', 1);
    });

    $('#itemReceivingPackagingSelect').on('change', refreshReceivingQtyField);
    refreshReceivingQtyField();
  });
})();
</script>
@endpush
