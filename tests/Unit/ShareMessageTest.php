<?php

namespace Tests\Unit;

use App\Support\ShareMessage;
use PHPUnit\Framework\TestCase;

class ShareMessageTest extends TestCase
{
    public function test_it_replaces_account_email_and_phone_tokens(): void
    {
        $message = ShareMessage::replaceContactDetails(
            'Email: { business_email }; Phone: { business_phone }',
            'owner@example.test',
            '+1',
            '5551234'
        );

        $this->assertSame('Email: owner@example.test; Phone: +1 5551234', $message);
    }

    public function test_it_replaces_missing_optional_contact_details_with_empty_values(): void
    {
        $message = ShareMessage::replaceContactDetails(
            '{ business_email } { business_phone }',
            null,
            null,
            null
        );

        $this->assertSame(' ', $message);
    }

    public function test_it_skips_account_lookup_when_contact_tokens_are_unused(): void
    {
        $message = ShareMessage::replaceAccountContactDetails('Card: { business_name }', 'owner-1');

        $this->assertSame('Card: { business_name }', $message);
    }
}
