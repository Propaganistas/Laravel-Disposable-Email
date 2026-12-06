<?php

namespace Propaganistas\LaravelDisposableEmail\Tests;

use PHPUnit\Framework\Attributes\Test;
use Propaganistas\LaravelDisposableEmail\DisposableDomains;

class DisposableDomainsTest extends TestCase
{
    #[Test]
    public function it_can_be_resolved_using_alias()
    {
        $this->assertEquals(DisposableDomains::class, get_class($this->app->make('disposable_email.domains')));
    }

    #[Test]
    public function it_can_be_resolved_using_class()
    {
        $this->assertEquals(DisposableDomains::class, get_class($this->app->make(DisposableDomains::class)));
    }

    #[Test]
    public function it_can_get_storage_path()
    {
        $this->assertEquals(
            $this->app['config']['disposable-email.storage'],
            $this->disposable()->getStoragePath()
        );
    }

    #[Test]
    public function it_can_set_storage_path()
    {
        $this->disposable()->setStoragePath('foo');

        $this->assertEquals('foo', $this->disposable()->getStoragePath());
    }

    #[Test]
    public function it_can_get_include_subdomains()
    {
        $this->assertEquals(
            $this->app['config']['disposable-email.include_subdomains'],
            $this->disposable()->getIncludeSubdomains()
        );
    }

    #[Test]
    public function it_can_set_include_subdomains()
    {
        $this->disposable()->setIncludeSubdomains(true);

        $this->assertEquals(true, $this->disposable()->getIncludeSubdomains());
    }

    #[Test]
    public function it_can_get_cache_key()
    {
        $this->assertEquals(
            $this->app['config']['disposable-email.cache.key'],
            $this->disposable()->getCacheKey()
        );
    }

    #[Test]
    public function it_can_set_cache_key()
    {
        $this->disposable()->setCacheKey('foo');

        $this->assertEquals('foo', $this->disposable()->getCacheKey());
    }

    #[Test]
    public function it_takes_cached_domains_if_available()
    {
        $this->app['cache.store'][$this->disposable()->getCacheKey()] = ['foo'];

        $this->disposable()->bootstrap();

        $domains = $this->disposable()->getDomains();

        $this->assertEquals(['foo'], $domains);
    }

    #[Test]
    public function it_flushes_invalid_cache_values()
    {
        $this->app['cache.store'][$this->disposable()->getCacheKey()] = 'foo';

        $this->disposable()->bootstrap();

        $this->assertNotEquals('foo', $this->app['cache.store'][$this->disposable()->getCacheKey()]);
    }

    #[Test]
    public function it_skips_cache_when_configured()
    {
        $this->app['config']['disposable-email.cache.enabled'] = false;

        $domains = $this->disposable()->getDomains();

        $this->assertIsArray($domains);
        $this->assertNull($this->app['cache.store'][$this->disposable()->getCacheKey()]);
        $this->assertContains('yopmail.com', $domains);
    }

    #[Test]
    public function it_takes_storage_domains_when_cache_is_not_available()
    {
        $this->app['config']['disposable-email.cache.enabled'] = false;

        file_put_contents($this->storagePath, json_encode(['foo']));

        $this->disposable()->bootstrap();

        $domains = $this->disposable()->getDomains();

        $this->assertEquals(['foo'], $domains);
    }

    #[Test]
    public function it_takes_package_domains_when_storage_is_not_available()
    {
        $this->app['config']['disposable-email.cache.enabled'] = false;

        $domains = $this->disposable()->getDomains();

        $this->assertIsArray($domains);
        $this->assertContains('yopmail.com', $domains);
    }

    #[Test]
    public function it_can_flush_storage()
    {
        file_put_contents($this->storagePath, 'foo');

        $this->disposable()->flushStorage();

        $this->assertFileDoesNotExist($this->storagePath);
    }

    #[Test]
    public function it_doesnt_throw_exceptions_for_flush_storage_when_file_doesnt_exist()
    {
        $this->disposable()->flushStorage();

        $this->assertTrue(true);
    }

    #[Test]
    public function it_can_flush_cache()
    {
        $this->app['cache.store'][$this->disposable()->getCacheKey()] = 'foo';

        $this->assertEquals('foo', $this->app['cache']->get($this->disposable()->getCacheKey()));

        $this->disposable()->flushCache();

        $this->assertNull($this->app['cache']->get($this->disposable()->getCacheKey()));
    }

    #[Test]
    public function it_can_verify_disposability()
    {
        $this->assertTrue($this->disposable()->isDisposable('example@yopmail.com'));
        $this->assertFalse($this->disposable()->isNotDisposable('example@yopmail.com'));
        $this->assertFalse($this->disposable()->isIndisposable('example@yopmail.com'));

        $this->assertFalse($this->disposable()->isDisposable('example@gmail.com'));
        $this->assertTrue($this->disposable()->isNotDisposable('example@gmail.com'));
        $this->assertTrue($this->disposable()->isIndisposable('example@gmail.com'));
    }

    #[Test]
    public function it_can_verify_disposability_of_non_ascii_variants()
    {
        $this->assertTrue($this->disposable()->isDisposable('example@yopmail。com'));
        $this->assertTrue($this->disposable()->isDisposable('example@ＹＯＰＭＡＩＬ.com'));
        $this->assertTrue($this->disposable()->isDisposable('example@скала-уфмс.рф'));
    }

    #[Test]
    public function it_checks_the_full_email_domain()
    {
        $this->assertTrue($this->disposable()->isDisposable('example@mailinator.com'));
        $this->assertTrue($this->disposable()->isDisposable('example@mail.mailinator.com'));
        $this->assertTrue($this->disposable()->isNotDisposable('example@isnotdisposable.mailinator.com'));
    }

    #[Test]
    public function it_checks_the_domain_after_the_last_at_sign()
    {
        $this->assertTrue($this->disposable()->isDisposable('"a@b"@yopmail.com'));
        $this->assertFalse($this->disposable()->isDisposable('yopmail.com'));
        $this->assertFalse($this->disposable()->isDisposable('user@'));
    }

    #[Test]
    public function it_normalizes_unicode_domains_before_matching()
    {
        $this->assertTrue($this->disposable()->isDisposable('example@yopmail。com'));
        $this->assertTrue($this->disposable()->isDisposable('example@ＹＯＰＭＡＩＬ.com'));
        $this->assertTrue($this->disposable()->isDisposable('example@скала-уфмс.рф'));
    }

    #[Test]
    public function it_doesnt_check_subdomains_when_not_configured()
    {
        $this->disposable()->setIncludeSubdomains(false);

        $this->assertFalse($this->disposable()->isDisposable('example@subdomain.mailinator.com'));
    }

    #[Test]
    public function it_checks_subdomains_when_configured()
    {
        $this->disposable()->setIncludeSubdomains(true);

        $this->assertTrue($this->disposable()->isDisposable('example@subdomain.mailinator.com'));

        // Not a subdomain OR root domain!
        $this->assertFalse($this->disposable()->isDisposable('example@subdomainmailinator.com'));
    }

    #[Test]
    public function it_still_checks_root_domains_when_subdomain_checking_is_configured()
    {
        $this->disposable()->setIncludeSubdomains(true);

        $this->assertTrue($this->disposable()->isDisposable('example@mailinator.com'));

        // Not a subdomain OR root domain!
        $this->assertFalse($this->disposable()->isDisposable('example@subdomainmailinator.com'));
    }

    #[Test]
    public function it_can_exclude_whitelisted_domains()
    {
        $this->disposable()->setWhitelist(['yopmail.com']);
        $this->disposable()->bootstrap();

        $domains = $this->disposable()->getDomains();

        $this->assertIsArray($domains);
        $this->assertNotContains('yopmail.com', $domains);
        $this->assertTrue($this->disposable()->isNotDisposable('example@yopmail.com'));

        $this->disposable()->setIncludeSubdomains(true);
        $this->assertTrue($this->disposable()->isNotDisposable('example@subdomain.yopmail.com'));
    }
}
