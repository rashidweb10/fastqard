<?php

namespace Tests\Unit;

use App\Support\GoogleMapsUrlResolver;
use Illuminate\Container\Container;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\TestCase;

class GoogleMapsUrlResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $container = new Container();
        $container->instance(Factory::class, new Factory());
        Facade::setFacadeApplication($container);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstance(Factory::class);
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    public function test_it_accepts_google_maps_share_urls_and_rejects_other_hosts(): void
    {
        $this->assertTrue(GoogleMapsUrlResolver::supports('https://maps.app.goo.gl/Jaf4hxPLwdDZpPhB8'));
        $this->assertTrue(GoogleMapsUrlResolver::supports('https://www.google.com/maps/place/example'));
        $this->assertFalse(GoogleMapsUrlResolver::supports('https://example.com/maps/place/example'));
    }

    public function test_it_resolves_a_google_maps_short_link_to_the_map_url(): void
    {
        $shortUrl = 'https://maps.app.goo.gl/Jaf4hxPLwdDZpPhB8';
        $resolvedUrl = 'https://www.google.com/maps/place/Maptek/@19.2183,72.9781,15z';

        Http::fake([
            $shortUrl => Http::response('', 302, ['Location' => $resolvedUrl]),
            $resolvedUrl => Http::response('', 200),
        ]);

        $this->assertSame($resolvedUrl, GoogleMapsUrlResolver::resolve($shortUrl));
    }

    public function test_it_keeps_a_full_google_maps_url_without_a_network_request(): void
    {
        $mapsUrl = 'https://www.google.com/maps/place/Maptek/@19.2183,72.9781,15z';

        $this->assertSame($mapsUrl, GoogleMapsUrlResolver::resolve($mapsUrl));
        Http::assertNothingSent();
    }
}
