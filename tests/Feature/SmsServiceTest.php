<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    public function test_unconfigured_provider_receives_no_recipient_data(): void
    {
        Http::fake();
        config(['services.sms.default_provider' => 'semaphore', 'services.semaphore.api_key' => '']);

        $result = app(SmsService::class)->sendSms('09000000000', 'Reminder');

        Http::assertNothingSent();
        $this->assertTrue($result['error']);
    }
}
