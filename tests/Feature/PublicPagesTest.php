<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_are_indexable_and_set_no_cookies(): void
    {
        foreach (['/', '/status'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeaderMissing('X-Robots-Tag');
            $response->assertSee('<link rel="canonical"', false)->assertSee('og:image', false)->assertDontSee('content="noindex', false);
            $this->assertEmpty($response->headers->getCookies());
        }
    }

    public function test_private_and_error_pages_are_not_indexable(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/missing')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Page not found');
    }

    public function test_the_sitemap_lists_the_public_pages(): void
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent());

        $this->assertSame([route('home'), route('status')], array_map(strval(...), iterator_to_array($xml->url, false) ? [(string) $xml->url[0]->loc, (string) $xml->url[1]->loc] : []));
    }

    public function test_structured_data_is_valid_json(): void
    {
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $this->get('/')->getContent(), $match);

        $this->assertSame('SoftwareApplication', json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@type']);
    }

    public function test_the_policy_allows_no_inline_or_third_party_code(): void
    {
        $response = $this->get('/');
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('unsafe', $policy);
        $this->assertStringNotContainsString('https:', $policy);
        $this->assertDoesNotMatchRegularExpression('/\sstyle="|\son[a-z]+="/', $response->getContent());
    }
}
