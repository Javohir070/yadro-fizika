@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h3 class="mb-0">O'lchov — kiritish</h3>
        <a href="{{ route('admin.radiation.measurements.index') }}" class="btn btn-secondary">Orqaga</a>
    </div>

    @if ($points->isEmpty())
        <div class="alert alert-subtle-warning" role="alert">
            Faol o'lchov nuqtasi yo'q. Avval <a href="{{ route('admin.radiation.points.create') }}">nuqta qo'shing</a>.
        </div>
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="{{ route('admin.radiation.measurements.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="monitoring_point_id">O'lchov nuqtasi *</label>
                        <select id="monitoring_point_id" name="monitoring_point_id" required
                            class="form-select @error('monitoring_point_id') is-invalid @enderror">
                            <option value="">— tanlang —</option>
                            @foreach ($points as $point)
                                <option value="{{ $point->id }}" @selected(old('monitoring_point_id') == $point->id)>
                                    {{ $point->obyekt }} — {{ $point->nomi }} ({{ $point->birlik }}) — shu oy {{ $point->shu_oy_soni }} ta kiritilgan
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Hisobot oylik, lekin o'tkazilgan har bir o'lchov alohida kiritiladi.</div>
                        @error('monitoring_point_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="qiymat">Qiymat *</label>
                        <input id="qiymat" type="number" step="0.0001" min="0" name="qiymat" value="{{ old('qiymat') }}" required
                            class="form-control @error('qiymat') is-invalid @enderror">
                        @error('qiymat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="olchangan_vaqt">O'lchangan vaqt (Toshkent) *</label>
                        <input id="olchangan_vaqt" type="datetime-local" name="olchangan_vaqt" required
                            value="{{ old('olchangan_vaqt', \App\Support\LocalTime::now()->format('Y-m-d\TH:i')) }}"
                            class="form-control @error('olchangan_vaqt') is-invalid @enderror">
                        @error('olchangan_vaqt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="xizmat">Xizmat *</label>
                        <select id="xizmat" name="xizmat" required class="form-select @error('xizmat') is-invalid @enderror">
                            @foreach ($xizmatlar as $code => $name)
                                <option value="{{ $code }}" @selected(old('xizmat') === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('xizmat') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="olchagan_xodim">O'lchagan xodim (F.I.Sh.) *</label>
                        <input id="olchagan_xodim" type="text" name="olchagan_xodim" maxlength="150" required
                            value="{{ old('olchagan_xodim', auth()->user()->name) }}"
                            class="form-control @error('olchagan_xodim') is-invalid @enderror">
                        <div class="form-text">Ism egovga berilmaydi.</div>
                        @error('olchagan_xodim') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="izoh">Izoh</label>
                        <textarea id="izoh" name="izoh" rows="3" maxlength="1000"
                            class="form-control @error('izoh') is-invalid @enderror">{{ old('izoh') }}</textarea>
                        @error('izoh') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary">Saqlash</button>
                    <a href="{{ route('admin.radiation.measurements.index') }}" class="btn btn-outline-secondary">Bekor qilish</a>
                </div>
            </form>
        </div>
    </div>
@endsection
