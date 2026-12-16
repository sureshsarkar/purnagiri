<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * SMS delivery abstraction. The default "log" driver only writes a masked entry to the
 * log so no real SMS goes out. Plug a provider (MSG91, Twilio, ...) into send() for production.
 */
class SmsSender
{
    public function send(string $mobile, string $message): void
    {
        if (config('services.sms.driver', 'log') === 'log') {
            // The OTP itself is written to the log only in local/testing for development.
            Log::info('SMS to ******'.substr($mobile, -4).': '.(app()->environment('production') ? '[hidden]' : $message));

            return;
        }
        // TODO: integrate your SMS provider here.
    }
}
