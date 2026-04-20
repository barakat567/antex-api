<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\PricingRule;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Shipment::with(['senderAddress', 'receiverAddress', 'user'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('tracking_number', 'like', "%{$request->search}%")
                ->orWhere('sender_name', 'like', "%{$request->search}%")
                ->orWhere('receiver_name', 'like', "%{$request->search}%"));

        if ($request->user()?->role !== 'admin') {
            $query->where('user_id', $request->user()?->id);
        }

        return response()->json($query->latest()->paginate(8));
    }

    public function store(Request $request)
    {
        $request->validate([
            'sender_name'    => 'required|string',
            'sender_phone'   => 'required|string',
            'sender_city'    => 'required|string',
            'receiver_name'  => 'required|string',
            'receiver_phone' => 'required|string',
            'receiver_city'  => 'required|string',
            'shipment_type'  => 'required|in:parcel,document,fragile,heavy',
            'weight'         => 'required|numeric|min:0.1',
            'scope'          => 'required|in:local,international',
            'payment_method' => 'required|in:cod,card,bank_transfer',
        ]);

        // محاولة قراءة المستخدم من التوكن إذا موجود (اختياري)
        $authUser = $request->bearerToken()
            ? auth('sanctum')->user()
            : null;

        $senderAddress = Address::create(['city' => $request->sender_city, 'street' => $request->sender_address]);
        $receiverAddress = Address::create(['city' => $request->receiver_city, 'street' => $request->receiver_address]);

        $shipment = Shipment::create([
            'tracking_number'     => 'ANX-' . date('Y') . '-' . strtoupper(Str::random(5)),
            'user_id'             => $authUser?->id,
            'sender_address_id'   => $senderAddress->id,
            'receiver_address_id' => $receiverAddress->id,
            'sender_name'         => $request->sender_name,
            'sender_phone'        => $request->sender_phone,
            'sender_email'        => $request->sender_email,
            'receiver_name'       => $request->receiver_name,
            'receiver_phone'      => $request->receiver_phone,
            'receiver_email'      => $request->receiver_email,
            'shipment_type'       => $request->shipment_type,
            'weight'              => $request->weight,
            'unit_count'          => $request->unit_count ?? 1,
            'scope'               => $request->scope,
            'payment_method'      => $request->payment_method,
            'notes'               => $request->notes,
        ]);

        // إضافة أول event تلقائياً
        ShipmentEvent::create([
            'shipment_id'  => $shipment->id,
            'event_type'   => 'created',
            'location'     => $senderAddress->city,
            'description'  => 'تم تسجيل الطلب وجارٍ الاستلام من المرسل في ' . $senderAddress->city,
            'occurred_at'  => now(),
        ]);

        // إنشاء الفاتورة تلقائياً
        $cost = $this->calculateCost($request->scope, $request->weight, $senderAddress->city, $receiverAddress->city);
        $shipment->update(['cost' => $cost]);

        Invoice::create([
            'invoice_number' => 'INV-' . date('Y') . '-' . strtoupper(Str::random(6)),
            'user_id'        => $authUser?->id,
            'shipment_id'    => $shipment->id,
            'total_amount'   => $cost,
            'status'         => $request->payment_method === 'cod' ? 'pending' : 'paid',
            'issued_date'    => now(),
            'due_date'       => now()->addDays(7),
        ]);

        // إنشاء إشعار للأدمن
        Notification::create([
            'type'    => 'info',
            'title'   => 'طلب شحنة جديد',
            'message' => 'طلب شحنة جديد من ' . $shipment->sender_name . ' إلى ' . $receiverAddress->city . ' — رقم التتبع: ' . $shipment->tracking_number,
            'data'    => ['shipment_id' => $shipment->id, 'tracking_number' => $shipment->tracking_number],
        ]);

        return response()->json($shipment->load(['senderAddress', 'receiverAddress', 'invoice']), 201);
    }

    private function calculateCost(string $scope, float $weight, string $fromCity, string $toCity): float
    {
        $rule = PricingRule::where('from_city', $fromCity)
            ->where('to_city', $toCity)
            ->where('scope', $scope)
            ->where('weight_min', '<=', $weight)
            ->where('weight_max', '>=', $weight)
            ->where('active', true)
            ->first();

        if ($rule) return $rule->economy_rate;

        $base = $scope === 'local' ? 20 : 80;
        return round($base + ($weight * 2), 2);
    }

    public function show(Shipment $shipment)
    {
        return response()->json($shipment->load(['senderAddress', 'receiverAddress', 'events', 'user']));
    }

    public function track(Request $request)
    {
        $request->validate(['tracking_number' => 'required|string']);

        $shipment = Shipment::with(['senderAddress', 'receiverAddress', 'events'])
            ->where('tracking_number', trim($request->tracking_number))
            ->first();

        if (!$shipment) {
            return response()->json(['message' => 'رقم التتبع غير موجود'], 404);
        }

        return response()->json($shipment);
    }

    public function update(Request $request, Shipment $shipment)
    {
        $old = $shipment->status;
        $shipment->update($request->only(['status', 'notes', 'estimated_delivery']));

        if ($request->has('status') && $request->status !== $old) {
            $eventDescriptions = [
                'pending'    => 'تم إعادة الشحنة إلى قائمة الانتظار',
                'in_transit' => 'الشحنة في الطريق إلى المستلم',
                'delivered'  => 'تم تسليم الشحنة إلى المستلم بنجاح',
                'cancelled'  => 'تم إلغاء الشحنة',
            ];
            $eventTypes = [
                'pending'    => 'status_update',
                'in_transit' => 'in_transit',
                'delivered'  => 'delivered',
                'cancelled'  => 'cancelled',
            ];

            ShipmentEvent::create([
                'shipment_id'  => $shipment->id,
                'event_type'   => $eventTypes[$request->status] ?? 'status_update',
                'location'     => $shipment->receiverAddress?->city ?? '',
                'description'  => $eventDescriptions[$request->status] ?? 'تم تحديث حالة الشحنة',
                'occurred_at'  => now(),
            ]);

            $statusLabels = [
                'in_transit' => 'قيد الشحن',
                'delivered'  => 'تم التسليم',
                'cancelled'  => 'ملغي',
                'pending'    => 'قيد الانتظار',
            ];
            $label = $statusLabels[$request->status] ?? $request->status;
            $type  = $request->status === 'delivered' ? 'success' : ($request->status === 'cancelled' ? 'alert' : 'info');

            Notification::create([
                'type'    => $type,
                'title'   => 'تحديث حالة شحنة',
                'message' => 'تم تغيير حالة الشحنة ' . $shipment->tracking_number . ' إلى: ' . $label,
                'data'    => ['shipment_id' => $shipment->id, 'tracking_number' => $shipment->tracking_number, 'status' => $request->status],
            ]);
        }

        return response()->json($shipment);
    }

    public function destroy(Shipment $shipment)
    {
        $shipment->update(['status' => 'cancelled']);
        return response()->json(['message' => 'تم إلغاء الشحنة']);
    }

    // Admin: إضافة حدث تتبع يدوياً
    public function addEvent(Request $request, Shipment $shipment)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $request->validate([
            'event_type'  => 'required|string',
            'location'    => 'required|string',
            'description' => 'required|string',
            'new_status'  => 'nullable|in:pending,in_transit,delivered,cancelled',
        ]);

        $event = ShipmentEvent::create([
            'shipment_id'  => $shipment->id,
            'event_type'   => $request->event_type,
            'location'     => $request->location,
            'description'  => $request->description,
            'occurred_at'  => now(),
        ]);

        // تحديث حالة الشحنة إذا تم تحديدها
        if ($request->new_status) {
            $shipment->update(['status' => $request->new_status]);
        }

        return response()->json([
            'event'    => $event,
            'shipment' => $shipment->fresh(['senderAddress', 'receiverAddress', 'events']),
        ], 201);
    }
}
