<?php

namespace Tests\Unit;

use App\Services\BirdHttpClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BirdHttpClientTest extends TestCase
{
    public function test_send_sms_posts_to_platform_v1_sms_messages(): void
    {
        config([
            'services.bird.api_key' => 'bk_eu1_test',
            'services.bird.base_url' => 'https://eu1.platform.bird.com',
            'services.bird.sms_from' => 'ANOTEH',
            'services.bird.sms_category' => 'transactional',
        ]);

        Http::fake([
            'eu1.platform.bird.com/v1/sms/messages' => Http::response(['id' => 'sms_test'], 202),
        ]);

        (new BirdHttpClient)->sendSms('+37120000000', 'Hello');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://eu1.platform.bird.com'.BirdHttpClient::SMS_MESSAGES_PATH
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer bk_eu1_test')
                && $request['to'] === '+37120000000'
                && $request['from'] === 'ANOTEH'
                && $request['text'] === 'Hello'
                && $request['category'] === 'transactional';
        });
    }

    public function test_send_whatsapp_template_posts_to_platform_v1_whatsapp_messages(): void
    {
        config([
            'services.bird.api_key' => 'bk_eu1_test',
            'services.bird.base_url' => 'https://eu1.platform.bird.com',
        ]);

        Http::fake([
            'eu1.platform.bird.com/v1/whatsapp/messages' => Http::response(['id' => 'wam_test'], 202),
        ]);

        (new BirdHttpClient)->sendWhatsAppTemplate(
            '+37120000000',
            'bird_test',
            'ru',
            [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => 'Hi']]]],
        );

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://eu1.platform.bird.com'.BirdHttpClient::WHATSAPP_MESSAGES_PATH
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer bk_eu1_test')
                && $request['to'] === '+37120000000'
                && ($request['template']['slug'] ?? null) === 'bird_test'
                && ($request['template']['language'] ?? null) === 'ru';
        });
    }

    public function test_verify_connection_accepts_validation_response_from_sms_path(): void
    {
        config([
            'services.bird.api_key' => 'bk_eu1_test',
            'services.bird.base_url' => 'https://eu1.platform.bird.com',
        ]);

        Http::fake([
            'eu1.platform.bird.com/v1/sms/messages' => Http::response([
                'error' => ['type' => 'validation_error'],
            ], 422),
        ]);

        (new BirdHttpClient)->verifyConnection();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://eu1.platform.bird.com'.BirdHttpClient::SMS_MESSAGES_PATH
            && $request->method() === 'POST');
    }
}
