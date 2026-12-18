@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => "O'lchovlar"])

    <div class="mb-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h2 class="mb-1 fw-semibold">O'lchovlar</h2>
                <div class="text-body-tertiary">Hisobot oylik, lekin o'tkazilgan har bir o'lchov alohida kiritiladi.</div>
            </div>
            <a href="{{ route('admin.radiation.measurements.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>Qo'shish</span>
            </a>
        </div>

        @include('admin.radiation._alerts')

        <form action="{{ route('admin.radiation.measurements.index') }}" method="GET" class="row g-3 align-items-end mb-4">
            <div class="col-md-6 col-xl-4">
                <label class="form-label" for="nuqta">Nuqta</label>
                <select id="nuqta" name="nuqta" class="form-select">
                    <option value="">Barchasi</option>
                    @foreach ($points as $point)
                        <option value="{{ $point->id }}" @selected(request('nuqta') == $point->id)>{{ $point->obyekt }} — {{ $point->nomi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-xl-3">
                <label class="form-label" for="holat">Holat</label>
                <select id="holat" name="holat" class="form-select">
                    <option value="">Barchasi</option>
                    @foreach ($holatlar as $code => $name)
                        <option value="{{ $code }}" @selected(request('holat') === (string) $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-xl-3">
                <label class="form-label" for="oy">Oy</label>
                <input id="oy" type="month" name="oy" value="{{ request('oy') }}" placeholder="2026-12" class="form-control">
            </div>
            <div class="col-md-6 col-xl-auto">
                <button type="submit" class="btn btn-outline-secondary">Saralash</button>
            </div>
        </form>

        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>O'lchangan vaqt</th>
                            <th>Obyekt / nuqta</th>
                            <th>Qiymat</th>
                            <th>Ogohlantirish / nazorat</th>
                            <th>Holat</th>
                            <th>Xizmat / xodim</th>
                            <th class="text-end">Amallar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $shownMonth = null; @endphp
                        @forelse ($measurements as $measurement)
                            @php $month = \App\Support\LocalTime::month($measurement->olchangan_vaqt); @endphp
                            @if ($month !== $shownMonth)
                                @php $shownMonth = $month; @endphp
                                <tr>
                                    <th colspan="7" scope="rowgroup" class="bg-body-tertiary ps-2">{{ $month }}</th>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-nowrap">{{ \App\Support\LocalTime::format($measurement->olchangan_vaqt) }}</td>
                                <td>{{ $measurement->point->obyekt }}<div class="text-body-tertiary">{{ $measurement->point->nomi }}</div></td>
                                <td class="text-nowrap">{{ $measurement->qiymat }} {{ $measurement->point->birlik }}</td>
                                <td class="text-nowrap">{{ $measurement->ogohlantirish_darajasi ?? '—' }} / {{ $measurement->nazorat_darajasi ?? '—' }}</td>
                                <td><x-admin.radiation-badge :code="$measurement->holat_kodi">{{ $measurement->holat }}</x-admin.radiation-badge></td>
                                <td>
                                    {{ $measurement->xizmat_nomi }}
                                    <div class="text-body-tertiary">{{ $measurement->olchagan_xodim }}{{ $measurement->izoh ? ' — ' . $measurement->izoh : '' }}</div>
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('admin.radiation.measurements.destroy', $measurement) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="O'lchovni o'chirish"
                                            class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center p-0"
                                            style="width: 36px; height: 36px;"
                                            onclick="return confirm('O\'lchov o\'chirilsinmi? U egovga ham berilmaydigan bo\'ladi.')">
                                            <i data-feather="trash" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-body-tertiary py-5">O'lchovlar topilmadi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 pb-3 d-flex justify-content-center">
            {{ $measurements->links() }}
        </div>
    </div>
@endsection
