<?php

use App\Contracts\SettingsRepository;
use App\Enums\Status;
use App\Models\Member;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

function actingAsApiUserWith(string ...$permissions): void
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
    }

    Sanctum::actingAs($user);
}

it('stores every subscription status the application writes', function (Status $status): void {
    $subscription = Subscription::factory()->create();

    DB::table('subscriptions')->where('id', $subscription->id)->update(['status' => $status->value]);

    expect(DB::table('subscriptions')->where('id', $subscription->id)->value('status'))->toBe($status->value);
})->with([
    Status::Upcoming,
    Status::Ongoing,
    Status::Expiring,
    Status::Expired,
    Status::Renewed,
    Status::PendingPayment,
    Status::Cancelled,
]);

it('resolves duplicate member codes before the unique index is added', function (): void {
    Schema::table('members', fn (Blueprint $table) => $table->dropUnique(['code']));

    $insert = fn (?string $code, bool $deleted = false): int => DB::table('members')->insertGetId([
        'code' => $code,
        'name' => 'Member',
        'deleted_at' => $deleted ? now() : null,
    ]);

    $deleted = $insert('GY-2', true);
    $oldestLive = $insert('GY-2');
    $newerLive = $insert('GY-2');
    $unique = $insert('GY-3');
    $blank = $insert('');
    $otherBlank = $insert('');

    (require database_path('migrations/2026_08_08_000000_resolve_duplicate_member_codes.php'))->up();
    (require database_path('migrations/2026_08_08_145856_add_unique_index_to_members_code.php'))->up();

    $codes = DB::table('members')->pluck('code', 'id');

    expect($codes[$oldestLive])->toBe('GY-2')
        ->and($codes[$deleted])->toBe("GY-2-DUP{$deleted}")
        ->and($codes[$newerLive])->toBe("GY-2-DUP{$newerLive}")
        ->and($codes[$unique])->toBe('GY-3')
        ->and($codes[$blank])->toBeNull()
        ->and($codes[$otherBlank])->toBeNull();
});

it('searches the API case-insensitively', function (): void {
    actingAsApiUserWith('ViewAny:Member');
    Member::factory()->create(['name' => 'Alexandra Pop']);

    getJson('/api/v1/members?q=alexandra')->assertOk()->assertJsonCount(1, 'data');
});

it('returns 404 for a non-numeric id in the URL', function (string $method, string $url): void {
    actingAsApiUserWith('View:Member', 'RestoreAny:Member');

    $this->json($method, $url)->assertNotFound();
})->with([
    'show' => ['GET', '/api/v1/members/abc'],
    'restore' => ['POST', '/api/v1/members/abc/restore'],
    'overflowing id' => ['GET', '/api/v1/members/99999999999999999999'],
]);

it('rejects filter values the database cannot compare', function (string $query, string $errorKey): void {
    actingAsApiUserWith('ViewAny:Subscription', 'ViewAny:Member');

    getJson('/api/v1/'.$query)
        ->assertBadRequest()
        ->assertJsonStructure(['errors' => [$errorKey]]);
})->with([
    'text as id' => ['subscriptions?filter[plan_id]=abc', 'filter.plan_id'],
    'text in id list' => ['subscriptions?filter[member_id]=1,a', 'filter.member_id'],
    'text as date' => ['members?filter[created_at]=zzz', 'filter.created_at'],
    'text as range' => ['members?filter[created_at]=a..b', 'filter.created_at'],
    'impossible date' => ['members?filter[created_at]=2026-13-45', 'filter.created_at'],
]);

it('still accepts valid id lists and date ranges', function (): void {
    actingAsApiUserWith('ViewAny:Subscription', 'ViewAny:Member');

    getJson('/api/v1/subscriptions?filter[member_id]=1,2')->assertOk();
    getJson('/api/v1/members?filter[created_at]=2026-01-01..2026-12-31')->assertOk();
});

it('reports a non-numeric related id as a validation error', function (): void {
    actingAsApiUserWith('Create:Subscription');

    postJson('/api/v1/subscriptions', ['member_id' => 'abc', 'plan_id' => 'abc'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['member_id', 'plan_id']);
});

describe('backup and restore on PostgreSQL', function (): void {
    beforeEach(function (): void {
        $this->originalConnection = config('database.default');
        $this->backupDirectory = storage_path('app/testing-pg-backups');

        config(['database.connections.backup_pg' => [
            'driver' => 'pgsql',
            'host' => 'db.internal',
            'port' => 5433,
            'database' => 'gym',
            'username' => 'gym',
            'password' => 'secret',
        ]]);

        app(SettingsRepository::class)->setTestOverride([
            'backup' => ['enabled' => true, 'path' => $this->backupDirectory],
        ]);
    });

    afterEach(function (): void {
        config(['database.default' => $this->originalConnection]);
        app(SettingsRepository::class)->setTestOverride(null);
        File::deleteDirectory($this->backupDirectory);
    });

    it('puts a pg_dump of the database in the zip', function (): void {
        Process::fake(function (PendingProcess $process) {
            $file = collect($process->command)->first(fn (string $argument): bool => str_starts_with($argument, '--file='));
            file_put_contents(substr($file, 7), '-- dump');

            return Process::result();
        });
        config(['database.default' => 'backup_pg']);

        $this->artisan('app:backup')->assertSuccessful();

        $files = File::files($this->backupDirectory);
        $zip = new ZipArchive;
        $zip->open($files[0]->getPathname());

        expect($files)->toHaveCount(1)
            ->and($zip->getFromName('database.sql'))->toBe('-- dump');

        $zip->close();

        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'pg_dump'
            && in_array('--host=db.internal', $process->command, true)
            && $process->environment === ['PGPASSWORD' => 'secret']);
    });

    it('fails instead of writing a backup without the database', function (): void {
        Process::fake(['*' => Process::result(errorOutput: 'connection refused', exitCode: 1)]);
        config(['database.default' => 'backup_pg']);

        $this->artisan('app:backup')
            ->expectsOutputToContain('connection refused')
            ->assertFailed();

        expect(File::files($this->backupDirectory))->toBeEmpty();
    });

    it('refuses the SQLite-only restore', function (): void {
        config(['database.default' => 'backup_pg']);

        $this->artisan('app:restore', ['zip' => 'missing.zip'])
            ->expectsOutputToContain('only supports SQLite')
            ->assertFailed();
    });
});
