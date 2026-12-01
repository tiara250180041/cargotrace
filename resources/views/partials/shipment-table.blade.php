<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50">
            <tr>
                <th class="th">No. Pengiriman</th><th class="th">Moda</th><th class="th">Pelanggan</th><th class="th">Pengangkut</th>
                <th class="th">Asal</th><th class="th">Tujuan</th><th class="th">ETA</th><th class="th">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $s)
                <tr class="hover:bg-slate-50">
                    <td class="td"><a class="font-medium text-brand-600 hover:underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a></td>
                    <td class="td"><x-transport-badge :mode="$s->transport_mode" /></td>
                    <td class="td">{{ $s->customer->name }}</td>
                    <td class="td">{{ $s->carrier->name }}</td>
                    <td class="td">{{ $s->origin->name }}</td>
                    <td class="td">{{ $s->destination->name }}</td>
                    <td class="td whitespace-nowrap">{{ ($s->estimated_arrival_at ?? $s->expected_arrival_at)->format('Y-m-d') }}</td>
                    <td class="td whitespace-nowrap">
                        <x-status-badge :status="$s->current_status" />
                        @if ($s->is_delayed && ! $s->current_status->isTerminal())<x-status-badge status="DELAYED" />@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="td py-8 text-center text-slate-400">Pengiriman tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
