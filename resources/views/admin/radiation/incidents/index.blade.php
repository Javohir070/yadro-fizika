@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => 'Avariya holatlari'])

    <div class="mb-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <h2 class="mb-0 fw-semibold">Avariya holatlari</h2>
            <a href="{{ route('admin.radiation.incidents.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i>
                <span>Holatni qayd etish</span>
            </a>
        </div>

        @include('admin.radiation._alerts')

        <h4 class="mb-3">Faol holatlar</h4>
        @forelse ($active as $incident)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <x-admin.radiation-badge :code="$incident->xavf_darajasi_kodi">{{ $incident->xavf_darajasi }}</x-admin.radiation-badge>
                        <strong>{{ $incident->obyekt }}</strong>
                        <span class="text-body-tertiary">
                            {{ \App\Support\LocalTime::format($incident->boshlangan_vaqt) }} dan, kiritdi: {{ $incident->user?->name ?? '—' }}
                        </span>
                    </div>
                    <p class="mb-2">{{ $incident->tavsif }}</p>
                    @if ($incident->korilgan_choralar)
                        <p class="text-body-tertiary mb-1">Ko'rilgan choralar: {{ $incident->korilgan_choralar }}</p>
                    @endif
                    @if ($incident->xabar_berilgan_tashkilotlar)
                        <p class="text-body-tertiary mb-1">Xabar berilgan: {{ $incident->xabar_berilgan_tashkilotlar }}</p>
                    @endif
                    <form action="{{ route('admin.radiation.incidents.close', $incident) }}" method="POST" class="row g-2 align-items-end mt-2">
                        @csrf
                        @method('PATCH')
                        <div class="col-md">
                            <label class="form-label" for="yakuniy_izoh_{{ $incident->id }}">Yakuniy izoh (oylik hisobotda egovga beriladi)</label>
                            <input id="yakuniy_izoh_{{ $incident->id }}" type="text" name="yakuniy_izoh" maxlength="5000" required class="form-control">
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-outline-secondary">Holatni yopish</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-body-tertiary">Faol avariya holatlari yo'q.</p>
        @endforelse

        <h4 class="mt-5 mb-3">Yopilgan holatlar</h4>
        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Daraja</th>
                            <th>Obyekt</th>
                            <th>Davr</th>
                            <th>Tavsif</th>
                            <th>Yakuniy izoh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($closed as $incident)
                            <tr>
                                <td><x-admin.radiation-badge :code="$incident->xavf_darajasi_kodi">{{ $incident->xavf_darajasi }}</x-admin.radiation-badge></td>
                                <td>{{ $incident->obyekt }}</td>
                                <td class="text-nowrap">
                                    {{ \App\Support\LocalTime::format($incident->boshlangan_vaqt) }} —
                                    {{ \App\Support\LocalTime::format($incident->tugagan_vaqt) }}
                                </td>
                                <td>{{ $incident->tavsif }}</td>
                                <td>{{ $incident->yakuniy_izoh }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-tertiary py-5">Yopilgan holatlar yo'q.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 pb-3 d-flex justify-content-center">
            {{ $closed->links() }}
        </div>
    </div>
@endsection
