<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Demonstration data ONLY (never runs in production). All names/numbers are fictional. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = Str::password(14, symbols: false);
        \App\Services\PermissionCatalog::sync();
        User::makeSuperAdmin('Demo Super Admin', 'admin@purnagiri.test', $password);
        $this->command?->warn("Demo admin: admin@purnagiri.test  /  {$password}   (shown once — change or delete it before going live)");

        // Demo staff (one per template role) so the RBAC screens have something to show.
        $staffPw = Str::password(14, symbols: false).'a1';
        $admin = User::where('email', 'admin@purnagiri.test')->first();
        foreach ([['Booking Staff', 'booking.staff@purnagiri.test', 'own'], ['Payment Manager', 'payments.staff@purnagiri.test', 'all'], ['Document Verification Staff', 'docs.staff@purnagiri.test', 'assigned'], ['Report Manager', 'reports.staff@purnagiri.test', 'all']] as [$role, $email, $scope]) {
            if (! User::where('email', $email)->exists()) {
                app(\App\Services\StaffService::class)->create($admin, ['full_name' => 'Demo '.$role, 'email' => $email, 'password' => $staffPw, 'mobile_number' => '9000000000', 'gender' => 'other', 'account_status' => 'active', 'role' => $role, 'data_access_scope' => $scope]);
            }
        }
        $this->command?->warn('Demo staff (booking.staff@, payments.staff@, docs.staff@, reports.staff@purnagiri.test) password: '.$staffPw.' — must be changed at first login.');

        $svc = app(BookingService::class);
        $pay = app(PaymentService::class);
        $names = ['रामेश्वर प्रसाद', 'सीता देवी', 'मोहन लाल', 'गीता शर्मा', 'अजय कुमार', 'सुनीता रानी', 'विकास यादव', 'पूजा गुप्ता', 'हरीश चंद्र', 'कमला देवी',
            'राजेश सिंह', 'अनीता वर्मा', 'दिनेश पांडे', 'मीना कुमारी', 'संजय मिश्रा', 'रेखा जोशी', 'प्रकाश नेगी', 'सरिता रावत', 'अमित चौहान', 'नीलम बिष्ट'];

        foreach ($names as $i => $name) {
            $b = $svc->create([
                'full_name' => $name,
                'mobile_number' => '98'.str_pad((string) (10000000 + intdiv($i, 3) * 111), 8, '0', STR_PAD_LEFT), // some families share a mobile
                'age' => 22 + ($i * 3) % 55,
                'gender' => $i % 3 === 1 ? 'female' : ($i % 7 === 0 ? 'other' : 'male'),
                'address' => 'डेमो पता '.($i + 1).', डेमो नगर, उत्तराखंड — 262309',
            ], null, byAdmin: true);
            $b->forceFill(['created_at' => now()->subDays(13 - ($i % 13))])->save();

            if ($i % 2 === 0) {
                $svc->setBookingStatus($b, 'confirmed', 'Demo');
            }
            if ($i % 5 === 0) {
                $svc->setBookingStatus($b, 'cancelled', 'Demo');
                continue;
            }
            if ($i % 3 === 0) {
                $pay->record($b, ['amount' => (float) $b->ticket_amount, 'payment_method' => 'cash', 'payment_date' => now()->toDateString()]);
            } elseif ($i % 3 === 1 && $b->ticket_amount > 0) {
                $pay->record($b, ['amount' => round($b->ticket_amount / 2, 2), 'payment_method' => 'upi', 'payment_date' => now()->toDateString(), 'transaction_reference' => 'DEMO'.$i]);
            }
        }
    }
}
