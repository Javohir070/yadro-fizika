@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h3 class="mb-0">Avariya holati — qayd etish</h3>
        <a href="{{ route('admin.radiation.incidents.index') }}" class="btn btn-secondary">Orqaga</a>
    </div>

    <div class="alert alert-subtle-warning" role="alert">
        Saqlangan holat egovga beriladi va yopilguncha umumiy holatni shu darajaga ko'taradi.
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form action="{{ route('admin.radiation.incidents.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="xavf_darajasi_kodi">Xavf darajasi *</label>
                        <select id="xavf_darajasi_kodi" name="xavf_darajasi_kodi" required
                            class="form-select @error('xavf_darajasi_kodi') is-invalid @enderror">
                            <option value="">— tanlang —</option>
                            @foreach ($darajalar as $code => $name)
                                <option value="{{ $code }}" @selected(old('xavf_darajasi_kodi') == $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('xavf_darajasi_kodi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="obyekt">Obyekt *</label>
                        <input id="obyekt" type="text" name="obyekt" value="{{ old('obyekt') }}" maxlength="255" required
                            class="form-control @error('obyekt') is-invalid @enderror">
                        @error('obyekt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="boshlangan_vaqt">Boshlangan vaqt (Toshkent) *</label>
                        <input id="boshlangan_vaqt" type="datetime-local" name="boshlangan_vaqt" required
                            value="{{ old('boshlangan_vaqt', \App\Support\LocalTime::now()->format('Y-m-d\TH:i')) }}"
                            class="form-control @error('boshlangan_vaqt') is-invalid @enderror">
                        @error('boshlangan_vaqt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="tavsif">Tavsif *</label>
                        <textarea id="tavsif" name="tavsif" rows="4" maxlength="5000" required
                            class="form-control @error('tavsif') is-invalid @enderror">{{ old('tavsif') }}</textarea>
                        @error('tavsif') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="korilgan_choralar">Ko'rilgan choralar</label>
                        <textarea id="korilgan_choralar" name="korilgan_choralar" rows="3" maxlength="5000"
                            class="form-control @error('korilgan_choralar') is-invalid @enderror">{{ old('korilgan_choralar') }}</textarea>
                        @error('korilgan_choralar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="xabar_berilgan_tashkilotlar">Xabar berilgan tashkilotlar</label>
                        <input id="xabar_berilgan_tashkilotlar" type="text" name="xabar_berilgan_tashkilotlar" maxlength="2000"
                            value="{{ old('xabar_berilgan_tashkilotlar') }}"
                            class="form-control @error('xabar_berilgan_tashkilotlar') is-invalid @enderror">
                        <div class="form-text">Faqat panelda ko'rinadi, egovga berilmaydi.</div>
                        @error('xabar_berilgan_tashkilotlar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary">Saqlash</button>
                    <a href="{{ route('admin.radiation.incidents.index') }}" class="btn btn-outline-secondary">Bekor qilish</a>
                </div>
            </form>
        </div>
    </div>
@endsection
