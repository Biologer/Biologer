<?php

namespace Tests\Feature;

use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The base TestCase disables the vendor locale redirect middleware, so the
 * tests here re-enable them to cover the interaction with the
 * ClearLocaleOnDefault middleware.
 */
final class LanguageSwitchTest extends TestCase
{
    private const SERBIAN_BROWSER = 'sr-RS,sr;q=0.9,en-US;q=0.8,en;q=0.7';

    private function enableLocaleRedirectMiddleware(): void
    {
        $this->withMiddleware([
            LaravelLocalizationRedirectFilter::class,
            LocaleSessionRedirect::class,
            LocaleCookieRedirect::class,
        ]);
    }

    #[Test]
    public function visitor_with_serbian_session_can_switch_to_english(): void
    {
        $this->enableLocaleRedirectMiddleware();

        $response = $this->withSession(['locale' => 'sr'])
            ->withHeader('Accept-Language', self::SERBIAN_BROWSER)
            ->get('/');

        // Must not be bounced back to /sr by Accept-Language renegotiation.
        $response->assertSuccessful();
        $this->assertSame('en', session('locale'));
    }

    #[Test]
    public function visitor_with_english_session_but_missing_locale_cookie_is_not_bounced(): void
    {
        $this->enableLocaleRedirectMiddleware();

        $response = $this->withSession(['locale' => 'en'])
            ->withHeader('Accept-Language', self::SERBIAN_BROWSER)
            ->get('/');

        $response->assertSuccessful();
        $this->assertSame('en', session('locale'));
    }

    #[Test]
    public function first_visit_negotiates_browser_language(): void
    {
        $this->enableLocaleRedirectMiddleware();

        $response = $this->withHeader('Accept-Language', self::SERBIAN_BROWSER)
            ->get('/');

        // Without any prior preference the visitor is redirected to the
        // locale negotiated from the Accept-Language header.
        $response->assertRedirect();
        $this->assertSame('/sr', parse_url($response->headers->get('Location'), PHP_URL_PATH));
    }
}
