@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => 'Radiatsion monitoring'])

    <div class="mb-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <h2 class="mb-0 fw-semibold">Umumiy radiatsion holat</h2>
            <a href="{{ route('admin.radiation.measurements.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>O'lchov kiritish</span>
            </a>
        </div>

        @include('admin.radiation._alerts')

        @if ($unassessed > 0 || $points->isEmpty())
            <div class="alert alert-subtle-warning" role="alert">
                @if ($points->isEmpty())
                    Faol o'lchov nuqtasi yo'q.
                @else
                    {{ $unassessed }} ta faol nuqtada o'lchov yoki me'yor yo'q, shuning uchun ular umumiy holatda hisobga olinmaydi.
                @endif
                Egovga hozir “{{ $overall['nomi'] }}” deb beriladi.
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-tertiary mb-2">Egovga beriladigan holat</div>
                        <x-admin.radiation-badge :code="$overall['kod']" class="fs-8">{{ $overall['nomi'] }}</x-admin.radiation-badge>
                        <div class="mt-2">
                            Oxirgi o'lchov: {{ \App\Support\LocalTime::format($overall['oxirgi_olchov_vaqti']) ?? "hali yo'q" }}
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-tertiary mb-2">Shu oy ({{ \App\Support\LocalTime::month($month) }}) o'lchov kiritilgan</div>
                        <div class="fs-6 fw-semibold">{{ $filledThisMonth }} / {{ $points->count() }} nuqta</div>
                        <a href="{{ route('admin.radiation.measurements.index', ['oy' => $month->format('Y-m')]) }}">Shu oy o'lchovlari</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-body-tertiary mb-2">Faol avariya holatlari</div>
                        <div class="fs-6 fw-semibold">{{ $activeIncidents }} ta</div>
                        <a href="{{ route('admin.radiation.incidents.index') }}">Batafsil</a>
                    </div>
                </div>
            </div>
        </div>

        <h4 class="mb-3">Nuqtalar bo'yicha oxirgi o'lchovlar</h4>
        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Obyekt / nuqta</th>
                            <th>O'lchov turi</th>
                            <th>Oxirgi qiymat</th>
                            <th>Ogohlantirish / nazorat</th>
                            <th>Holat</th>
                            <th>Vaqt</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($points as $point)
                            @php $last = $point->latestMeasurement; @endphp
                            <tr>
                                <td>{{ $point->obyekt }}<div class="text-body-tertiary">{{ $point->nomi }}</div></td>
                                <td>{{ $point->olchov_turi_nomi }}</td>
                                <td class="text-nowrap">{{ $last ? $last->qiymat . ' ' . $point->birlik : '—' }}</td>
                                <td class="text-nowrap">
                                    @if ($point->hasThresholds())
                                        {{ $point->ogohlantirish_darajasi ?? '—' }} / {{ $point->nazorat_darajasi ?? '—' }}
                                    @else
                                        <a href="{{ route('admin.radiation.points.edit', $point) }}">Me'yor kiritish</a>
                                    @endif
                                </td>
                                <td>
                                    @if ($last)
                                        <x-admin.radiation-badge :code="$last->holat_kodi">{{ $last->holat }}</x-admin.radiation-badge>
                                    @else
                                        <span class="text-body-tertiary">O'lchov yo'q</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    {{ \App\Support\LocalTime::format($last?->olchangan_vaqt) ?? '—' }}
                                    @if ($point->shu_oy_soni > 0)
                                        <div class="text-body-tertiary">Shu oy: {{ $point->shu_oy_soni }} ta</div>
                                    @else
                                        <div class="text-warning-emphasis text-wrap">Shu oy kiritilmagan</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <a href="{{ route('admin.radiation.points.create') }}" class="btn btn-primary btn-sm">Birinchi nuqtani qo'shish</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
