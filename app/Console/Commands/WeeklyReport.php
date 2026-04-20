<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Console\Command;

class WeeklyReport extends Command
{
    protected $signature   = 'report:weekly';
    protected $description = 'Send weekly performance summary notification';

    public function handle(): void
    {
        $from = now()->subDays(7);

        $newShipments  = Shipment::where('created_at', '>=', $from)->count();
        $delivered     = Shipment::where('status', 'delivered')->where('updated_at', '>=', $from)->count();
        $revenue       = Invoice::where('status', 'paid')->where('updated_at', '>=', $from)->sum('total_amount');
        $newUsers      = User::where('created_at', '>=', $from)->count();

        Notification::create([
            'type'    => 'info',
            'title'   => 'التقرير الأسبوعي',
            'message' => "ملخص الأسبوع: {$newShipments} شحنة جديدة، {$delivered} تم تسليمها، إيرادات " . number_format($revenue, 2) . " ر.س، {$newUsers} مستخدم جديد.",
            'data'    => [
                'new_shipments' => $newShipments,
                'delivered'     => $delivered,
                'revenue'       => $revenue,
                'new_users'     => $newUsers,
                'from'          => $from->toDateString(),
                'to'            => now()->toDateString(),
            ],
        ]);

        $this->info('Weekly report notification created.');
    }
}
