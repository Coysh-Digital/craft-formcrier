<?php

namespace formcrier\craft\tests\Unit;

use formcrier\craft\integrations\ContactForm;
use PHPUnit\Framework\TestCase;

final class ContactFormTest extends TestCase
{
    public function testItCapturesTheStandardFields(): void
    {
        $capture = ContactForm::capture('Ruth Evans', 'ruth@example.com', 'Boiler service', "Please call me.\nThanks");

        $this->assertSame('contact-form', $capture->plugin);
        $this->assertSame('contact-form', $capture->ref);
        $this->assertSame(['fromName', 'fromEmail', 'subject', 'message'], array_column($capture->fields, 'key'));
        $this->assertSame(['text', 'email', 'text', 'textarea'], array_column($capture->fields, 'type'));
        $this->assertSame("Please call me.\nThanks", $capture->fields[3]['value']);
    }

    public function testItSplitsAMessageArrayIntoFields(): void
    {
        $capture = ContactForm::capture(null, 'ruth@example.com', null, ['phoneNumber' => '07700 900123', 'Preferred time' => ['Morning', 'Afternoon'], 'body' => '']);

        $this->assertSame(['fromEmail', 'message[phoneNumber]', 'message[Preferred time]'], array_column($capture->fields, 'key'));
        $this->assertSame('Phone number', $capture->fields[1]['label']);
        $this->assertSame('Preferred time', $capture->fields[2]['label']);
        $this->assertSame('Morning, Afternoon', $capture->fields[2]['value']);
    }
}
