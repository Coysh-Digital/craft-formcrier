<?php

namespace formcrier\craft\tests\Unit;

use formcrier\craft\support\RequestCapture;
use PHPUnit\Framework\TestCase;

final class RequestCaptureTest extends TestCase
{
    public function testItTakesEveryInputButCraftsAndOurs(): void
    {
        $capture = RequestCapture::fromParams([
            'action' => 'formcrier/submit',
            'redirect' => 'abc123',
            'CRAFT_CSRF_TOKEN' => 'token',
            'formcrier' => ['form' => 'booking', 'check' => ''],
            'fullName' => 'Ruth Evans',
            'email' => 'ruth@example.com',
            'phone_number' => '07700 900123',
            'message' => "Two nights\nfrom Friday",
            'extras' => ['Breakfast', 'Parking'],
            'address' => ['line1' => '1 High St', 'town' => 'Leeds'],
            'newsletter' => '',
        ], 'booking', 'Booking request');

        $this->assertSame('custom', $capture->plugin);
        $this->assertSame('custom-booking', $capture->ref);
        $this->assertSame('Booking request', $capture->name);
        $this->assertSame(
            ['fullName', 'email', 'phone_number', 'message', 'extras', 'address[line1]', 'address[town]'],
            array_column($capture->fields, 'key'),
        );
        $this->assertSame(['text', 'email', 'tel', 'textarea', 'select', 'text', 'text'], array_column($capture->fields, 'type'));
        $this->assertSame(['Full name', 'Email', 'Phone number', 'Message', 'Extras', 'Address line1', 'Address town'], array_column($capture->fields, 'label'));
        $this->assertSame('Breakfast, Parking', $capture->fields[4]['value']);
    }

    public function testItDropsSecretsWhenSent(): void
    {
        $capture = RequestCapture::fromParams(['password' => 'hunter2', 'name' => 'Ruth'], 'login', '');

        $this->assertSame('login', $capture->name);
        $this->assertSame('password', $capture->fields[0]['type']);
        $this->assertSame(['name'], array_column($capture->payload()['fields'], 'key'));
    }
}
