<option value="">Semua Kategori</option>
@foreach ($categories as $category)
    <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
@endforeach
@if ($filters['category'] !== '' && ! $categories->contains($filters['category']))
    <option value="{{ $filters['category'] }}" selected>{{ $filters['category'] }} (tidak tersedia)</option>
@endif
