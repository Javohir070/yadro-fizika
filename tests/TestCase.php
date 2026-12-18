<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * `config:cache` qilingan bo'lsa, phpunit.xml dagi DB_* qiymatlari e'tiborga olinmaydi va
     * RefreshDatabase ishchi bazani tozalab yuboradi. Shuning uchun baza migratsiyadan oldin tekshiriladi.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');

        self::ensureInMemoryDatabase(
            $app['config']->get("database.connections.{$connection}.driver"),
            $app['config']->get("database.connections.{$connection}.database"),
        );

        return $app;
    }

    protected static function ensureInMemoryDatabase(?string $driver, ?string $database): void
    {
        if ($driver === 'sqlite' && $database === ':memory:') {
            return;
        }

        throw new RuntimeException(
            "Testlar to'xtatildi: ular \":memory:\" o'rniga \"{$database}\" ({$driver}) bazasiga ulanmoqda. "
            .'Avval `php artisan config:clear` ni bajaring.'
        );
    }
}
