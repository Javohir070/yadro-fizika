@foreach (['success', 'warning', 'danger'] as $type)
    @if (session($type))
        <div class="alert alert-subtle-{{ $type }}" role="{{ $type === 'success' ? 'status' : 'alert' }}">{{ session($type) }}</div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-subtle-danger" role="alert">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
