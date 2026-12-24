<?php

namespace Tests\Unit;

use App\Console\Commands\DiscoverProjects;
use App\Rules\RepositoryUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RepositoryUrlTest extends TestCase
{
    public static function addresses(): array
    {
        return [
            ['https://github.com/a/b.git', true],
            ['git@github.com:a/b.git', true],
            ['ssh://git@github.com/a/b.git', true],
            ['/srv/git/a.git', true],
            ['https://user:secret@github.com/a/b.git', false],
            ['https://token@github.com/a/b.git', false],
            ['ssh://git:secret@github.com/a/b.git', false],
            ['javascript:alert(1)', false],
            ['https://github.com/"><script>', false],
            ['', false],
        ];
    }

    #[DataProvider('addresses')]
    public function test_which_addresses_are_accepted(string $url, bool $accepted): void
    {
        $failed = false;
        (new RepositoryUrl)->validate('repository_url', $url, function () use (&$failed) {
            $failed = true;
        });

        $this->assertSame($accepted, ! $failed);
    }

    public function test_credentials_are_removed_and_the_rest_is_kept(): void
    {
        $this->assertSame('https://github.com/a/b.git', DiscoverProjects::withoutCredentials('https://u:p@github.com/a/b.git'));
        $this->assertSame('https://github.com/a/@b', DiscoverProjects::withoutCredentials('https://github.com/a/@b'));
        $this->assertSame('git@github.com:a/b.git', DiscoverProjects::withoutCredentials('git@github.com:a/b.git'));
    }
}
