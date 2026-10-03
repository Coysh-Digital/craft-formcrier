<?php

namespace formcrier\craft\tests\Unit;

use formcrier\craft\api\Response;
use formcrier\craft\services\Sends;
use formcrier\craft\support\Capture;
use PHPUnit\Framework\TestCase;

final class CaptureTest extends TestCase
{
    public function testItMapsFormieFieldClasses(): void
    {
        $this->assertSame('email', Capture::type('verbb\formie\fields\Email'));
        $this->assertSame('textarea', Capture::type('verbb\formie\fields\MultiLineText'));
        $this->assertSame('text', Capture::type('verbb\formie\fields\Name'));
        $this->assertSame('tel', Capture::type('verbb\formie\fields\Phone'));
        $this->assertSame('checkbox', Capture::type('verbb\formie\fields\Checkboxes'));
        $this->assertSame('radio', Capture::type('verbb\formie\fields\Radio'));
        $this->assertSame('file', Capture::type('verbb\formie\fields\FileUpload'));
        $this->assertSame('password', Capture::type('verbb\formie\fields\Payment'));
        $this->assertSame('text', Capture::type('verbb\formie\fields\Signature'));
    }

    public function testItMapsFreeformTypeNames(): void
    {
        $this->assertSame('tel', Capture::type('phone'));
        $this->assertSame('select', Capture::type('dropdown'));
        $this->assertSame('select', Capture::type('multiple-select'));
        $this->assertSame('checkbox', Capture::type('checkboxes'));
        $this->assertSame('radio', Capture::type('radios'));
        $this->assertSame('file', Capture::type('file-dnd'));
        $this->assertSame('date', Capture::type('datetime'));
        $this->assertSame('url', Capture::type('website'));
        $this->assertSame('hidden', Capture::type('invisible'));
        $this->assertSame('textarea', Capture::type('rich-text'));
        $this->assertSame('text', Capture::type('opinion-scale'));
        $this->assertSame('text', Capture::type('confirm'));
        $this->assertSame('text', Capture::type('signature'));
        // Card details are typed password so the sensitive filter drops them.
        $this->assertSame('password', Capture::type('credit-card'));
        $this->assertSame('password', Capture::type('cc-number'));
        $this->assertSame('password', Capture::type('cc-cvc'));
    }

    public function testItTurnsValuesIntoText(): void
    {
        $this->assertSame('Red, Blue', Capture::stringify(['Red', '', ['Blue']]));
        $this->assertSame('No', Capture::stringify(false));
        $this->assertSame('2026-09-26 10:30', Capture::stringify(new \DateTimeImmutable('2026-09-26 10:30')));
        $this->assertSame('', Capture::stringify(null));
    }

    public function testItBuildsThePayload(): void
    {
        $capture = (new Capture('formie', 'formie-contact', 'Contact us'))
            ->add('fields[yourName]', 'Your Name *', 'verbb\formie\fields\Name', 'Ruth Evans')
            ->add('fields[card]', 'Notes', 'verbb\formie\fields\MultiLineText', '4242 4242 4242 4242')
            ->add('fields[payment]', 'Payment', 'verbb\formie\fields\Payment', 'pi_123')
            ->add('fields[empty]', 'Empty', 'text', '');
        $capture->pageUrl = 'https://acmeplumbing.co.uk/contact';

        $payload = $capture->payload('site123');

        $this->assertSame('craft', $payload['source']);
        $this->assertSame(['external_ref' => 'formie-contact', 'name' => 'Contact us', 'plugin' => 'formie'], $payload['form']);
        $this->assertSame([['key' => 'fields[yourName]', 'label' => 'Your Name', 'type' => 'text', 'value' => 'Ruth Evans']], $payload['fields']);
        $this->assertSame('site123', $payload['site']);
        $this->assertArrayNotHasKey('site', $capture->payload());
    }

    public function testItKeepsAtMostTwoHundredFields(): void
    {
        $capture = new Capture('custom', 'custom-big', 'Big');
        for ($i = 0; $i < 250; $i++) {
            $capture->add("f$i", "Field $i", 'text', 'x');
        }

        $this->assertCount(Capture::MAX_FIELDS, $capture->fields);
    }

    public function testItInsistsOnAPluginSlug(): void
    {
        $this->assertSame('contact-form', (new Capture('contact-form', 'contact-form', 'Contact Form'))->plugin);

        $this->expectException(\InvalidArgumentException::class);
        new Capture('Contact Form', 'contact-form', 'Contact Form');
    }

    public function testItRetriesOnlyWhatMightWorkLater(): void
    {
        $this->assertSame('sent', Sends::outcome(new Response(202), 1));
        $this->assertSame('retry', Sends::outcome(new Response(0, [], 'timed out'), 1));
        $this->assertSame('retry', Sends::outcome(new Response(503), 5));
        $this->assertSame('failed', Sends::outcome(new Response(503), 6));
        $this->assertSame('failed', Sends::outcome(new Response(422, ['error' => 'invalid']), 1));
        $this->assertTrue((new Response(403, ['error' => 'plan_upgrade_required']))->blocksSending());
        $this->assertTrue((new Response(401, ['error' => 'unauthenticated']))->blocksSending());
        // No key yet (the client's own answer) mustn't stop sending once a key is added.
        $this->assertFalse((new Response(401, ['error' => 'no_key']))->blocksSending());
    }
}
