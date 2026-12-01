<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reports page (admin / operator): summary cards + shipment table + CSV export. */
class ReportController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        return view('reports.index', [
            'summary' => $dashboard->summary($request->user()),
            'shipments' => $this->query($request)->paginate(15)->withQueryString(),
            'from' => $request->query('date_from'),
            'to' => $request->query('date_to'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No. Pengiriman', 'Pelanggan', 'Pengangkut', 'Asal', 'Tujuan', 'Status', 'Perkiraan Tiba', 'Terlambat', 'Keterlambatan (menit)']);
            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->shipment_number, $s->customer->name, $s->carrier->name, $s->origin->name, $s->destination->name,
                    $s->current_status->value, $s->expected_arrival_at->format('Y-m-d H:i'),
                    $s->is_delayed ? 'ya' : 'tidak', $s->delay_minutes,
                ]);
            }
            fclose($out);
        }, 'cargotrace-report-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function query(Request $request)
    {
        $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date', 'after_or_equal:date_from']]);

        return Shipment::query()
            ->visibleTo($request->user())
            ->filter($request->only(['date_from', 'date_to']))
            ->with(['customer:id,name', 'carrier:id,name', 'origin', 'destination'])
            ->orderByDesc('id');
    }
}
