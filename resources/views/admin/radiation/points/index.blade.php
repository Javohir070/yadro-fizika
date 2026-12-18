@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => "O'lchov nuqtalari"])

    <div class="mb-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h2 class="mb-0 fw-semibold">O'lchov nuqtalari</h2>
            <a href="{{ route('admin.radiation.points.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>Qo'shish</span>
            </a>
        </div>
        <p class="text-body-tertiary mb-4">
            Ogohlantirish va nazorat darajalarini “Yadroviy va radiatsiyaviy xavfsizlik” xizmati belgilaydi.
            Me'yor kiritilmagan nuqtadagi o'lchovlar “Me'yor belgilanmagan” holatida qoladi.
        </p>

        @include('admin.radiation._alerts')

        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Obyekt / nuqta</th>
                            <th>O'lchov turi</th>
                            <th>Birlik</th>
                            <th>Ogohlantirish</th>
                            <th>Nazorat</th>
                            <th>O'lchovlar</th>
                            <th>Holati</th>
                            <th class="text-end">Amallar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($points as $point)
                            <tr>
                                <td>{{ $point->obyekt }}<div class="text-body-tertiary">{{ $point->nomi }}</div></td>
                                <td>{{ $point->olchov_turi_nomi }}</td>
                                <td class="text-nowrap">{{ $point->birlik }}</td>
                                <td>{{ $point->ogohlantirish_darajasi ?? '—' }}</td>
                                <td>{{ $point->nazorat_darajasi ?? '—' }}</td>
                                <td>{{ $point->measurements_count }}</td>
                                <td><x-admin.radiation-badge :code="$point->faol ? 1 : 0">{{ $point->faol ? 'Aktiv' : 'Nofaol' }}</x-admin.radiation-badge></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.radiation.points.edit', $point) }}" aria-label="Nuqtani tahrirlash"
                                        class="btn btn-outline-primary" style="display:inline-block;padding:8px;">
                                        <i data-feather="edit" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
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
