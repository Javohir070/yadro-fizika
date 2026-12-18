@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h3 class="mb-0">{{ $month['nomi'] }} — oylik xulosa</h3>
        <a href="{{ route('admin.radiation.reports.index') }}" class="btn btn-secondary">Orqaga</a>
    </div>

    <div class="alert alert-subtle-warning" role="alert">
        Saqlangan xulosa egovga shu holicha beriladi. Unga xodimlar ismi, telefoni va boshqa shaxsiy ma'lumotni yozmang.
        @if ($isCurrent)
            Bu oy hali tugamagan: oy oxirida xulosani yangilang.
        @endif
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <dl class="row mb-4">
                <dt class="col-sm-3">Oy holati</dt>
                <dd class="col-sm-9">@include('admin.radiation.reports._level')</dd>
                <dt class="col-sm-3">O'lchovlar soni</dt>
                <dd class="col-sm-9">{{ $month['olchovlar_soni'] }} ta</dd>
                <dt class="col-sm-3">Avariya holatlari</dt>
                <dd class="col-sm-9">
                    @forelse ($month['avariyalar'] as $incident)
                        <div class="mb-1">
                            <x-admin.radiation-badge :code="$incident->xavf_darajasi_kodi">{{ $incident->xavf_darajasi }}</x-admin.radiation-badge>
                            {{ $incident->obyekt }}, {{ \App\Support\LocalTime::format($incident->boshlangan_vaqt) }} —
                            {{ \App\Support\LocalTime::format($incident->tugagan_vaqt) ?? 'davom etmoqda' }}
                        </div>
                    @empty
                        Yo'q
                    @endforelse
                </dd>
            </dl>

            <form action="{{ route('admin.radiation.reports.update', $month['davr']) }}" method="POST">
                @csrf
                @method('PUT')

                <label class="form-label" for="xulosa">Oylik xulosa *</label>
                <textarea id="xulosa" name="xulosa" rows="6" maxlength="5000" required
                    class="form-control @error('xulosa') is-invalid @enderror">{{ old('xulosa', $month['hisobot']?->xulosa) }}</textarea>
                @error('xulosa') <div class="invalid-feedback">{{ $message }}</div> @enderror

                <div class="mt-4 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary">Saqlash</button>
                    <a href="{{ route('admin.radiation.reports.index') }}" class="btn btn-outline-secondary">Bekor qilish</a>
                </div>
            </form>
        </div>
    </div>
@endsection
