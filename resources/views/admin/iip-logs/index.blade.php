@extends('layouts.admin')

@section('content')
    @include('admin.components.navbar_top', ['maniUrl' => 'IIP jurnali'])

    <div class="mb-9">
        <h2 class="mb-4 fw-semibold">Egov (IIP) so'rovlari jurnali</h2>

        <div class="mx-n4 px-4 mx-lg-n6 px-lg-6 bg-body-emphasis border-top border-bottom border-translucent pt-4 pb-4">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Vaqt</th>
                            <th>Natija</th>
                            <th>So'rov ID</th>
                            <th>Yuboruvchi JShShIR</th>
                            <th>Maqsad</th>
                            <th>Parametrlar</th>
                            <th>IP</th>
                            <th class="text-end">ms</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php $tone = $log->http_status < 300 ? 1 : ($log->http_status < 500 ? 2 : 3); @endphp
                            <tr>
                                <td class="text-nowrap">{{ \App\Support\LocalTime::format($log->created_at, 'd.m.Y H:i:s') }}</td>
                                <td><x-admin.radiation-badge :code="$tone">{{ $log->http_status }}</x-admin.radiation-badge></td>
                                <td class="text-break" style="min-width: 10rem;">{{ $log->transaction_id ?? '—' }}</td>
                                <td>{{ $log->sender_pinfl ?? '—' }}</td>
                                <td>{{ $log->purpose ?? '—' }}</td>
                                <td>{{ $log->params ?? '—' }}</td>
                                <td class="text-nowrap">{{ $log->ip ?? '—' }}</td>
                                <td class="text-end">{{ $log->duration_ms }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-body-tertiary py-5">Hali so'rov kelmagan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 pb-3 d-flex justify-content-center">
            {{ $logs->links() }}
        </div>
    </div>
@endsection
