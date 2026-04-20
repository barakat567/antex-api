<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\BlogPost;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\PricingRule;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Users
        $admin = User::create([
            'name'         => 'مدير النظام',
            'email'        => 'admin@antex.sa',
            'password'     => Hash::make('password'),
            'phone'        => '0500000001',
            'company_name' => 'Antex Logistics',
            'role'         => 'admin',
            'status'       => 'active',
        ]);

        $customers = collect([
            ['name' => 'أحمد محمد', 'email' => 'ahmed@example.com', 'phone' => '0501234567', 'company_name' => 'شركة النور'],
            ['name' => 'سارة علي', 'email' => 'sara@example.com', 'phone' => '0502345678', 'company_name' => null],
            ['name' => 'محمد خالد', 'email' => 'mohammed@example.com', 'phone' => '0503456789', 'company_name' => 'مؤسسة الفجر'],
            ['name' => 'فاطمة حسن', 'email' => 'fatima@example.com', 'phone' => '0504567890', 'company_name' => null],
        ])->map(fn($data) => User::create(array_merge($data, [
            'password' => Hash::make('password'),
            'role'     => 'customer',
            'status'   => 'active',
        ])));

        // Branches
        $branches = [
            ['name_ar' => 'المقر الرئيسي - الرياض', 'name_en' => 'HQ - Riyadh', 'city_ar' => 'الرياض', 'city_en' => 'Riyadh', 'type' => 'headquarters', 'phone' => '0114441234', 'latitude' => 24.7136, 'longitude' => 46.6753],
            ['name_ar' => 'فرع جدة', 'name_en' => 'Jeddah Branch', 'city_ar' => 'جدة', 'city_en' => 'Jeddah', 'type' => 'branch', 'phone' => '0122341234', 'latitude' => 21.4858, 'longitude' => 39.1925],
            ['name_ar' => 'فرع الدمام', 'name_en' => 'Dammam Branch', 'city_ar' => 'الدمام', 'city_en' => 'Dammam', 'type' => 'branch', 'phone' => '0133451234', 'latitude' => 26.3927, 'longitude' => 49.9777],
            ['name_ar' => 'فرع مكة', 'name_en' => 'Makkah Branch', 'city_ar' => 'مكة', 'city_en' => 'Makkah', 'type' => 'branch', 'phone' => '0125671234', 'latitude' => 21.3891, 'longitude' => 39.8579],
            ['name_ar' => 'فرع المدينة', 'name_en' => 'Madinah Branch', 'city_ar' => 'المدينة', 'city_en' => 'Madinah', 'type' => 'distribution_center', 'phone' => '0148901234', 'latitude' => 24.5247, 'longitude' => 39.5692],
        ];

        foreach ($branches as $branch) {
            Branch::create(array_merge($branch, ['active' => true]));
        }

        // Pricing Rules
        $cities = ['الرياض', 'جدة', 'الدمام', 'مكة', 'المدينة'];
        foreach ($cities as $from) {
            foreach ($cities as $to) {
                if ($from !== $to) {
                    PricingRule::create([
                        'from_city'    => $from,
                        'to_city'      => $to,
                        'scope'        => 'local',
                        'weight_min'   => 0,
                        'weight_max'   => 999,
                        'economy_rate' => rand(25, 60),
                        'express_rate' => rand(60, 120),
                        'same_day_rate'=> rand(120, 200),
                        'active'       => true,
                    ]);
                }
            }
        }

        // Shipments
        $statuses = ['pending', 'in_transit', 'delivered', 'cancelled'];
        $types = ['parcel', 'document', 'fragile'];

        foreach ($customers as $customer) {
            for ($i = 0; $i < 3; $i++) {
                $fromCity = $cities[array_rand($cities)];
                $toCity = $cities[array_rand($cities)];

                $sender = Address::create(['city' => $fromCity, 'street' => 'شارع الملك فهد', 'country' => 'SA']);
                $receiver = Address::create(['city' => $toCity, 'street' => 'شارع الأمير سلطان', 'country' => 'SA']);

                $shipment = Shipment::create([
                    'tracking_number'     => 'ANX-' . date('Y') . '-' . strtoupper(Str::random(5)),
                    'user_id'             => $customer->id,
                    'sender_address_id'   => $sender->id,
                    'receiver_address_id' => $receiver->id,
                    'sender_name'         => $customer->name,
                    'sender_phone'        => $customer->phone,
                    'sender_email'        => $customer->email,
                    'receiver_name'       => 'العميل المستلم',
                    'receiver_phone'      => '05' . rand(10000000, 99999999),
                    'shipment_type'       => $types[array_rand($types)],
                    'weight'              => rand(1, 50),
                    'unit_count'          => rand(1, 5),
                    'scope'               => 'local',
                    'status'              => $statuses[array_rand($statuses)],
                    'cost'                => rand(30, 300),
                    'payment_method'      => 'cod',
                ]);

                Invoice::create([
                    'invoice_number' => 'INV-' . date('Y') . '-' . rand(1000, 9999),
                    'user_id'        => $customer->id,
                    'shipment_id'    => $shipment->id,
                    'total_amount'   => $shipment->cost,
                    'status'         => $shipment->status === 'delivered' ? 'paid' : 'pending',
                    'issued_date'    => now()->subDays(rand(1, 30)),
                    'due_date'       => now()->addDays(rand(7, 30)),
                ]);
            }
        }

        // Blog Posts
        $posts = [
            ['title_ar' => 'مستقبل الشحن في المملكة', 'title_en' => 'The Future of Shipping in KSA', 'category' => 'news', 'read_time' => 5],
            ['title_ar' => 'نصائح لتغليف الشحنات الهشة', 'title_en' => 'Tips for Packing Fragile Items', 'category' => 'tips', 'read_time' => 4],
            ['title_ar' => 'حلول اللوجستيات للتجارة الإلكترونية', 'title_en' => 'E-commerce Logistics Solutions', 'category' => 'business', 'read_time' => 6],
            ['title_ar' => 'الشحن الدولي دليل شامل', 'title_en' => 'International Shipping Complete Guide', 'category' => 'international', 'read_time' => 8],
            ['title_ar' => 'تتبع شحنتك في الوقت الفعلي', 'title_en' => 'Track Your Shipment in Real Time', 'category' => 'tips', 'read_time' => 3],
            ['title_ar' => 'خدمة التوصيل السريع', 'title_en' => 'Express Delivery Service', 'category' => 'local', 'read_time' => 4],
        ];

        foreach ($posts as $post) {
            BlogPost::create(array_merge($post, [
                'slug'           => Str::slug($post['title_en']),
                'excerpt_ar'     => 'مقتطف من المقال بالعربية',
                'excerpt_en'     => 'A short excerpt from the article in English',
                'author_id'      => $admin->id,
                'published'      => true,
                'published_date' => now()->subDays(rand(1, 60)),
            ]));
        }
    }
}
