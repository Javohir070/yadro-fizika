@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => 'Oylik hisobot'])

    <div class="mb-9">
        <h2 class="mb-2 fw-semibold">Oylik hisobot</h2>
        <p class="text-body-tertiary mb-4">
            Holat, o'lchovlar soni va avariyalar o'zi hisoblanadi. Siz faqat oylik xulosani yozasiz. Hammasi egovga beriladi.
        </p>

        @include('admin.radiation._alerts')

        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Oy</th>
                            <th>Oy holati</th>
                            <th>O'lchovlar</th>
                            <th>Avariyalar</th>
                            <th>Xulosa</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($months as $month)
                            <tr>
                                <td class="text-nowrap">
                                    {{ $month['nomi'] }}
                                    @if ($month['davr'] === $current)
                                        <div class="text-body-tertiary">Oy tugamagan</div>
                                    @endif
                                </td>
                                <td>@include('admin.radiation.reports._level')</td>
                                <td class="text-nowrap">
                                    @if ($month['olchovlar_soni'])
                                        <a href="{{ route('admin.radiation.measurements.index', ['oy' => $month['davr']]) }}">{{ $month['olchovlar_soni'] }} ta</a>
                                    @else
                                        0 ta
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $month['avariyalar']->count() }} ta</td>
                                <td>
                                    @if ($month['hisobot'])
                                        {{ \Illuminate\Support\Str::limit($month['hisobot']->xulosa, 160) }}
                                        <div class="text-body-tertiary">
                                            {{ \App\Support\LocalTime::format($month['hisobot']->updated_at) }}, {{ $month['hisobot']->user?->name ?? '—' }}
                                        </div>
                                    @else
                                        <span class="text-body-tertiary">Yozilmagan</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.radiation.reports.edit', $month['davr']) }}" class="btn btn-sm btn-outline-primary"
                                        aria-label="{{ $month['nomi'] }}: {{ $month['hisobot'] ? 'xulosani tahrirlash' : 'xulosa yozish' }}">
                                        {{ $month['hisobot'] ? 'Tahrirlash' : 'Xulosa yozish' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
