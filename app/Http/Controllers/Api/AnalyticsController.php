<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function dashboard()
    {
        return response()->json([
            'total_shipments' => Shipment::count(),
            'active_shipments' => Shipment::where('status', 'in_transit')->count(),
            'total_clients'   => User::where('role', 'customer')->count(),
            'total_revenue'   => Invoice::where('status', 'paid')->sum('total_amount'),
        ]);
    }

    public function monthly()
    {
        $data = Shipment::select(
            DB::raw('MONTH(created_at) as month'),
            DB::raw('YEAR(created_at) as year'),
            DB::raw('COUNT(*) as shipments')
        )
        ->whereYear('created_at', date('Y'))
        ->groupBy('year', 'month')
        ->orderBy('month')
        ->get();

        return response()->json($data);
    }

    public function cities()
    {
        $data = Shipment::select('sender_address_id', DB::raw('COUNT(*) as count'))
            ->with('senderAddress:id,city')
            ->groupBy('sender_address_id')
            ->orderByDesc('count')
            ->limit(10)
            ->get()
            ->map(fn($s) => ['city' => $s->senderAddress?->city, 'count' => $s->count]);

        return response()->json($data);
    }

    public function statusDistribution()
    {
        $data = Shipment::select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get();

        return response()->json($data);
    }
}
