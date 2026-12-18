<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * The three real companies of the group.
     */
    public const COMPANIES = [
        [
            'code' => 'laxmi',
            'slug' => 'laxmi',
            'company_name' => 'CHENDUR FOODS',
            'tagline' => 'PURE | HEALTHY | DELICIOUS',
            'sub_tagline' => 'Pure | Healthy | Delicious',
            'short_name' => 'Chendur',
            'address' => 'Ariyamangalam',
            'city' => 'Tiruchirappalli',
            'district' => 'Tiruchirappalli',
            'state' => 'Tamil Nadu',
            'state_code' => '33',
            'pincode' => '620010',
            'gstin' => '33BWLKP6363A3ZN',
            'phone' => '0431-2456789',
            'email' => 'chendurfoods@example.com',
            'settlement_prefix' => 'LT',
            'sort_order' => 1,
            'logo_path' => '/chendur-emblem.png',
            'logo_transparent_path' => '/chendur-emblem.png',
            'banner_path' => '/banners/laxmi_traders_banner.png',
            'signature_path' => '/signatures/laxmi_signature.png',
            'branches' => [
                ['BR-LT01', 'CHENDUR FOODS (Ariyamangalam)'],
                ['BR-LT02', 'CHENDUR FOODS (Trichy Bazaar)'],
            ],
        ],
        [
            'code' => 'sm',
            'slug' => 'sm',
            'company_name' => 'CHENDUR FOODS - RICE',
            'tagline' => 'RICE TRADING & SUPPLY',
            'sub_tagline' => 'Trusted Traders | Honest Weighing | Fair Pricing',
            'short_name' => 'Chendur Rice',
            'address' => 'Ariyamangalam',
            'city' => 'Tiruchirappalli',
            'district' => 'Tiruchirappalli',
            'state' => 'Tamil Nadu',
            'state_code' => '33',
            'pincode' => '620010',
            'gstin' => '33DTNPM3407G1ZQ',
            'phone' => '0431-2456790',
            'email' => 'smtraders@example.com',
            'settlement_prefix' => 'SM',
            'sort_order' => 2,
            'logo_path' => '/chendur-emblem.png',
            'logo_transparent_path' => '/chendur-emblem.png',
            'banner_path' => '/banners/sm_traders_banner.png',
            'signature_path' => '/signatures/sm_signature.png',
            'branches' => [
                ['BR-SM01', 'CHENDUR FOODS - RICE (Ariyamangalam)'],
            ],
        ],
        [
            'code' => 'shriee',
            'slug' => 'shriee',
            'company_name' => 'CHENDUR FOODS - FEEDS',
            'tagline' => 'ANIMAL FEEDS & NUTRITION',
            'sub_tagline' => 'Quality Feed | Better Yield | Healthier Stock',
            'short_name' => 'Chendur Feeds',
            'address' => 'Manapparai',
            'city' => 'Manapparai',
            'district' => 'Tiruchirappalli',
            'state' => 'Tamil Nadu',
            'state_code' => '33',
            'pincode' => '621306',
            'gstin' => '33BOZPS3759G1Z5',
            'phone' => '0431-2456791',
            'email' => 'shrieefeeds@example.com',
            'settlement_prefix' => 'SF',
            'sort_order' => 3,
            'logo_path' => '/chendur-emblem.png',
            'logo_transparent_path' => '/chendur-emblem.png',
            'banner_path' => '/banners/shree_feeds_banner.png',
            'signature_path' => '/signatures/shriee_signature.png',
            'branches' => [
                ['BR-SF01', 'CHENDUR FOODS - FEEDS (Manapparai)'],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::COMPANIES as $data) {
            $branches = $data['branches'];
            unset($data['branches']);

            $company = Company::updateOrCreate(
                ['code' => $data['code']],
                $data + ['status' => 'active']
            );

            foreach ($branches as [$code, $name]) {
                Branch::updateOrCreate(
                    ['branch_code' => $code],
                    [
                        'company_id' => $company->id,
                        'branch_name' => $name,
                        'address' => $company->address,
                        'city' => $company->city,
                        'district' => $company->district,
                        'state' => $company->state,
                        'pincode' => $company->pincode,
                        'gstin' => $company->gstin,
                        'phone' => $company->phone,
                        'email' => $company->email,
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
