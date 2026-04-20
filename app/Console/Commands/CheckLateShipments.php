<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Shipment;
use Illuminate\Console\Command;

class CheckLateShipments extends Command
{
    protected $signature   = 'shipments:check-late';
    protected $description = 'Create notifications for shipments past their estimated delivery date';

    public function handle(): void
    {
        $late = Shipment::whereIn('status', ['pending', 'in_transit'])
            ->whereNotNull('estimated_delivery')
            ->where('estimated_delivery', '<', now())
            ->get();

        foreach ($late as $shipment) {
            // Avoid duplicate notifications for the same shipment on the same day
            $exists = Notification::where('data->shipment_id', $shipment->id)
                ->where('type', 'alert')
                ->whereDate('created_at', today())
                ->exists();

            if ($exists) continue;

            Notification::create([
                'type'    => 'alert',
                'title'   => 'شحنة متأخرة',
                'message' => 'الشحنة ' . $shipment->tracking_number . ' متأخرة عن موعد التسليم المحدد — من ' . $shipment->sender_name . ' إلى ' . optional($shipment->receiverAddress)->city,
                'data'    => ['shipment_id' => $shipment->id, 'tracking_number' => $shipment->tracking_number],
            ]);
        }

        $this->info("Checked {$late->count()} late shipment(s).");
    }
}
