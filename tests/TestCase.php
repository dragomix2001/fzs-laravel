<?php

namespace Tests;

use Database\Seeders\StatusGodineTableSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected static bool $databasePrepared = false;

    protected bool $disableAutomaticTransactions = false;

    private bool $testTransactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Factories rely on the baseline status ID being present.
        if (Schema::hasTable('status_godine') && ! DB::table('status_godine')->where('id', 1)->exists()) {
            $this->seed(StatusGodineTableSeeder::class);
        }

        if (! $this->disableAutomaticTransactions && ! $this->usesRefreshDatabase() && ! $this->usesDatabaseTransactions()) {
            DB::beginTransaction();
            $this->testTransactionStarted = true;
        }
    }

    protected function tearDown(): void
    {
        if ($this->testTransactionStarted && DB::connection()->transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    protected function setUpTraits()
    {
        if (DB::connection()->getDatabaseName() !== 'fzs_testing') {
            throw new RuntimeException('Refusing to run tests against a database other than fzs_testing.');
        }

        if (! $this->usesRefreshDatabase() && ! self::$databasePrepared) {
            $exitCode = Artisan::call('migrate:fresh', [
                '--force' => true,
            ]);
            if ($exitCode !== 0) {
                throw new RuntimeException(Artisan::output() ?: 'Failed to prepare the PHPUnit database.');
            }
        }

        $traits = parent::setUpTraits();
        self::$databasePrepared = true;

        return $traits;
    }

    private function usesRefreshDatabase(): bool
    {
        $traits = class_uses_recursive(static::class);

        return in_array(RefreshDatabase::class, $traits, true);
    }

    private function usesDatabaseTransactions(): bool
    {
        $traits = class_uses_recursive(static::class);

        return in_array(DatabaseTransactions::class, $traits, true);
    }
}
