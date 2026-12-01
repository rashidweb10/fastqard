<?php

namespace Tests\Unit;

use App\Support\ShareMessage;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Mockery;
use PHPUnit\Framework\TestCase;

class ShareMessageTest extends TestCase
{
    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Mockery::close();

        parent::tearDown();
    }

    public function test_it_resolves_contact_tokens_from_the_card_owner_account(): void
    {
        $accountQuery = Mockery::mock();
        $accountQuery->shouldReceive('where')
            ->once()
            ->with('user_id', 'owner-1')
            ->andReturnSelf();
        $accountQuery->shouldReceive('first')
            ->once()
            ->with(['email', 'country_code', 'mobile_number'])
            ->andReturn((object) [
                'email' => 'owner@example.test',
                'country_code' => '+1',
                'mobile_number' => '5551234',
            ]);

        $database = Mockery::mock();
        $database->shouldReceive('table')
            ->once()
            ->with('users')
            ->andReturn($accountQuery);

        $container = new Container();
        $container->instance('db', $database);
        Facade::setFacadeApplication($container);

        $message = ShareMessage::replaceAccountContactDetails(
            'Email: { business_email }; Phone: { business_phone }',
            'owner-1'
        );

        $this->assertSame('Email: owner@example.test; Phone: +1 5551234', $message);
    }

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
