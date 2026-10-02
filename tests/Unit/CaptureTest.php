<?php

namespace formcrier\craft\tests\Unit;

use formcrier\craft\api\Response;
use formcrier\craft\services\Sends;
use formcrier\craft\support\Capture;
use PHPUnit\Framework\TestCase;

final class CaptureTest extends TestCase
{
    public function testItMapsFieldTypes(): void
    {
        $this->assertSame('email', Capture::type('verbb\formie\fields\Email'));
        $this->assertSame('textarea', Capture::type('verbb\formie\fields\MultiLineText'));
        $this->assertSame('text', Capture::type('verbb\formie\fields\Name'));
        $this->assertSame('tel', Capture::type('phone'));
        $this->assertSame('select', Capture::type('dropdown'));
        $this->assertSame('text', Capture::type('signature'));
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
            ->add('fields[empty]', 'Empty', 'text', '');
        $capture->pageUrl = 'https://acmeplumbing.co.uk/contact';

        $payload = $capture->payload('site123');

        $this->assertSame('craft', $payload['source']);
        $this->assertSame(['external_ref' => 'formie-contact', 'name' => 'Contact us', 'plugin' => 'formie'], $payload['form']);
        $this->assertSame([['key' => 'fields[yourName]', 'label' => 'Your Name', 'type' => 'text', 'value' => 'Ruth Evans']], $payload['fields']);
        $this->assertSame('site123', $payload['site']);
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
