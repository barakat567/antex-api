<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Notification;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with(['user', 'shipment'])
            ->when($request->status, fn($q) => $q->where('status', $request->status));

        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json($query->latest()->paginate(10));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $request->validate(['status' => 'required|in:paid,pending,overdue,cancelled']);

        $oldStatus = $invoice->status;
        $invoice->update(['status' => $request->status]);

        if ($request->status === 'paid' && $oldStatus !== 'paid') {
            Notification::create([
                'type'    => 'success',
                'title'   => 'دفعة مستلمة',
                'message' => 'تم استلام دفعة بقيمة ' . number_format($invoice->total_amount, 2) . ' ر.س — فاتورة ' . $invoice->invoice_number,
                'data'    => ['invoice_id' => $invoice->id, 'amount' => $invoice->total_amount],
            ]);
        }

        return response()->json($invoice->load(['user', 'shipment']));
    }

    public function show(Invoice $invoice)
    {
        return response()->json($invoice->load(['user', 'shipment']));
    }

    public function summary(Request $request)
    {
        $query = Invoice::query();
        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json([
            'total'   => $query->clone()->sum('total_amount'),
            'paid'      => $query->clone()->where('status', 'paid')->sum('total_amount'),
            'pending'   => $query->clone()->where('status', 'pending')->sum('total_amount'),
            'overdue'   => $query->clone()->where('status', 'overdue')->sum('total_amount'),
            'cancelled' => $query->clone()->where('status', 'cancelled')->sum('total_amount'),
        ]);
    }
}
