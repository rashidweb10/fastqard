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

    public function test_it_resolves_business_name_from_the_card_owner_account(): void
    {
        $accountQuery = Mockery::mock();
        $accountQuery->shouldReceive('where')
            ->once()
            ->with('user_id', 'owner-1')
            ->andReturnSelf();
        $accountQuery->shouldReceive('first')
            ->once()
            ->with(['name'])
            ->andReturn((object) [
                'name' => 'Account Owner',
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
            'Name: { business_name }',
            'owner-1'
        );

        $this->assertSame('Name: Account Owner', $message);
    }

    public function test_it_resolves_company_email_phone_and_website_from_card_details(): void
    {
        $cardQuery = Mockery::mock();
        $cardQuery->shouldReceive('where')
            ->once()
            ->with('card_id', 'card-1')
            ->andReturnSelf();
        $cardQuery->shouldReceive('value')
            ->once()
            ->with('company_name')
            ->andReturn('Nexg');

        $fieldsQuery = Mockery::mock();
        $fieldsQuery->shouldReceive('where')
            ->once()
            ->with('card_id', 'card-1')
            ->andReturnSelf();
        $fieldsQuery->shouldReceive('whereIn')
            ->once()
            ->with('type', ['url', 'email', 'tel'])
            ->andReturnSelf();
        $fieldsQuery->shouldReceive('orderBy')
            ->once()
            ->with('id')
            ->andReturnSelf();
        $fieldsQuery->shouldReceive('get')
            ->once()
            ->with(['type', 'content'])
            ->andReturn(collect([
                (object) ['type' => 'email', 'content' => 'support@example.test'],
                (object) ['type' => 'tel', 'content' => '9939876533'],
                (object) ['type' => 'url', 'content' => 'https://example.test'],
            ]));

        $database = Mockery::mock();
        $database->shouldReceive('table')
            ->once()
            ->with('business_cards')
            ->andReturn($cardQuery);
        $database->shouldReceive('table')
            ->once()
            ->with('business_fields')
            ->andReturn($fieldsQuery);

        $container = new Container();
        $container->instance('db', $database);
        Facade::setFacadeApplication($container);

        $message = ShareMessage::replaceCardDetails(
            'Company: { business_title }; Email: { business_email }; Phone: {business_phone}; Web: { web_url }',
            'Rashid',
            'card-1'
        );

        $this->assertSame(
            'Company: Nexg; Email: support@example.test; Phone: 9939876533; Web: https://example.test',
            $message
        );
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

    public function test_it_skips_account_lookup_when_business_name_token_is_unused(): void
    {
        $message = ShareMessage::replaceAccountContactDetails('Company: { business_title }', 'owner-1');

        $this->assertSame('Company: { business_title }', $message);
    }
}
