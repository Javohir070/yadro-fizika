@if ($month['holat_kodi'])
    <x-admin.radiation-badge :code="$month['holat_kodi']">{{ $month['holat'] }}</x-admin.radiation-badge>
@else
    <span class="text-body-tertiary">{{ $month['olchovlar_soni'] ? "Me'yor belgilanmagan" : "O'lchov yo'q" }}</span>
@endif
