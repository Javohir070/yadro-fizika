<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_suite_runs_on_in_memory_sqlite(): void
    {
        $connection = config('database.default');

        $this->assertSame('sqlite', config("database.connections.{$connection}.driver"));
        $this->assertSame(':memory:', config("database.connections.{$connection}.database"));
    }

    #[DataProvider('persistentDatabases')]
    public function test_persistent_database_is_refused(?string $driver, ?string $database): void
    {
        $this->expectException(RuntimeException::class);

        self::ensureInMemoryDatabase($driver, $database);
    }

    public static function persistentDatabases(): array
    {
        return [
            'mysql' => ['mysql', 'yadro_fizika_back'],
            'sqlite fayl' => ['sqlite', 'database/database.sqlite'],
            'mysql nomi :memory:' => ['mysql', ':memory:'],
            'sozlanmagan' => [null, null],
        ];
    }
}
