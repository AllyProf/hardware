@php
  $selectedType = (string) ($selectedType ?? '');
  $types = collect($supplierTypes ?? [])->filter()->unique()->values()->all();
  if ($selectedType !== '' && ! in_array($selectedType, $types, true)) {
      array_unshift($types, $selectedType);
  }
@endphp
<select class="form-control" name="supplier_type">
  <option value="">— Select —</option>
  @forelse($types as $type)
    <option value="{{ $type }}" {{ $selectedType === (string) $type ? 'selected' : '' }}>{{ $type }}</option>
  @empty
    <option value="" disabled>No categories found</option>
  @endforelse
</select>
