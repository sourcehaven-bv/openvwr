<?php

declare(strict_types=1);

use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\Storage;
use Tests\Helpers\ConfigTestHelper;

it('executes each SQL file in version and filename order', function (): void {
    $storage = Storage::fake(ConfigTestHelper::get('sql-generator.filesystem_disk'));
    $storage->put('v1.10.0/0001.sql', 'SELECT 3');
    $storage->put('v1.2.0/0002.sql', 'SELECT 2');
    $storage->put('v1.2.0/0001.sql', 'SELECT 1');

    $database = $this->mock(DatabaseManager::class);
    foreach (['SELECT 1', 'SELECT 2', 'SELECT 3'] as $query) {
        $database->shouldReceive('unprepared')->with($query)->once()->ordered();
    }

    $this->artisan('sql-execute')
        ->assertSuccessful();
});

it('can run the artisan sql-execute command with a version', function (): void {
    $version = fake()->slug(1);

    $storage = Storage::fake();
    Storage::shouldReceive('disk')
        ->with(ConfigTestHelper::get('sql-generator.filesystem_disk'))
        ->andReturn($storage);
    Storage::shouldReceive('allFiles')
        ->with($version)
        ->andReturn([]);

    $this->mock(DatabaseManager::class)
        ->shouldReceive('unprepared')
        ->times(0);

    $this->artisan(sprintf('sql-execute %s', $version))
        ->assertSuccessful();
});
