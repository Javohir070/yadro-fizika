@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <h3 class="mb-0">O'lchov nuqtasi — {{ $point->exists ? 'tahrirlash' : 'yaratish' }}</h3>
        <a href="{{ route('admin.radiation.points.index') }}" class="btn btn-secondary">Orqaga</a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="POST"
                action="{{ $point->exists ? route('admin.radiation.points.update', $point) : route('admin.radiation.points.store') }}">
                @csrf
                @if ($point->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="obyekt">Obyekt *</label>
                        <input id="obyekt" type="text" name="obyekt" value="{{ old('obyekt', $point->obyekt) }}" maxlength="255" required
                            placeholder="Masalan: Atom reaktori" class="form-control @error('obyekt') is-invalid @enderror">
                        @error('obyekt') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="nomi">Nuqta nomi *</label>
                        <input id="nomi" type="text" name="nomi" value="{{ old('nomi', $point->nomi) }}" maxlength="255" required
                            placeholder="Masalan: Reaktor zali" class="form-control @error('nomi') is-invalid @enderror">
                        @error('nomi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="olchov_turi">O'lchov turi *</label>
                        <select id="olchov_turi" name="olchov_turi" required class="form-select @error('olchov_turi') is-invalid @enderror">
                            @foreach ($turlar as $code => [$name, $unit])
                                {{-- O'lchovi bor nuqtaning turi o'zgarmaydi --}}
                                @continue($locked && $code !== $point->olchov_turi)
                                <option value="{{ $code }}" data-unit="{{ $unit }}" @selected(old('olchov_turi', $point->olchov_turi) === $code)>{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('olchov_turi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="birlik">O'lchov birligi *</label>
                        <input id="birlik" type="text" name="birlik" maxlength="32" required @readonly($locked)
                            value="{{ old('birlik', $point->birlik ?? head($turlar)[1]) }}"
                            class="form-control @error('birlik') is-invalid @enderror">
                        @error('birlik') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        @if ($locked)
                            <div class="form-text">Bu nuqtada o'lchovlar bor, shuning uchun tur va birlik o'zgarmaydi.</div>
                        @endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="ogohlantirish_darajasi">Ogohlantirish darajasi</label>
                        <input id="ogohlantirish_darajasi" type="number" step="0.0001" min="0" name="ogohlantirish_darajasi"
                            value="{{ old('ogohlantirish_darajasi', $point->ogohlantirish_darajasi) }}"
                            class="form-control @error('ogohlantirish_darajasi') is-invalid @enderror">
                        <div class="form-text">Qiymat shu darajaga yetsa — ogohlantirish.</div>
                        @error('ogohlantirish_darajasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="nazorat_darajasi">Nazorat darajasi (me'yor chegarasi)</label>
                        <input id="nazorat_darajasi" type="number" step="0.0001" min="0" name="nazorat_darajasi"
                            value="{{ old('nazorat_darajasi', $point->nazorat_darajasi) }}"
                            class="form-control @error('nazorat_darajasi') is-invalid @enderror">
                        <div class="form-text">Qiymat shu darajadan oshsa — avariya xavfi.</div>
                        @error('nazorat_darajasi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="faol">Holati *</label>
                        <select id="faol" name="faol" class="form-select @error('faol') is-invalid @enderror">
                            <option value="1" @selected(old('faol', (int) $point->faol) == 1)>Aktiv</option>
                            <option value="0" @selected(old('faol', (int) $point->faol) == 0)>Nofaol</option>
                        </select>
                        <div class="form-text">Nofaol nuqta umumiy holatda hisobga olinmaydi.</div>
                        @error('faol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-primary">Saqlash</button>
                    <a href="{{ route('admin.radiation.points.index') }}" class="btn btn-outline-secondary">Bekor qilish</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // O'lchov turi tanlanganda standart birlikni taklif qilish
        document.getElementById('olchov_turi').addEventListener('change', function () {
            document.getElementById('birlik').value = this.options[this.selectedIndex].dataset.unit;
        });
    </script>
@endsection
