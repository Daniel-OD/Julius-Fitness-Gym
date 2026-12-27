<?php

use App\Models\Member;
use App\Models\User;
use App\Services\Members\MemberImportColumnMapper;
use App\Services\Members\MemberImportService;
use App\Support\Filament\InitialsAvatarProvider;
use App\Support\InitialsAvatar;
use App\Support\Members\MemberImportDataset;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;
use function Pest\Laravel\travel;

it('serves a member photo only through a valid signed link', function (): void {
    Storage::disk('member_photos')->put('images/test-photo.jpg', 'photo-bytes');

    $url = Storage::disk('member_photos')->temporaryUrl('images/test-photo.jpg', now()->addMinutes(5));

    get($url)->assertOk()->assertStreamedContent('photo-bytes');
    get('/member-photo?path=images/test-photo.jpg')->assertForbidden();
    get($url.'x')->assertForbidden();

    travel(6)->minutes();
    get($url)->assertForbidden();

    Storage::disk('member_photos')->delete('images/test-photo.jpg');
});

it('moves existing member photos off the public disk and keeps shared files public', function (): void {
    Storage::fake('public');
    Storage::fake('member_photos');

    foreach (['images/member.jpg', 'images/shared.jpg'] as $path) {
        Storage::disk('public')->put($path, 'x');
    }

    Member::factory()->create(['photo' => 'images/member.jpg']);
    Member::factory()->create(['photo' => 'images/shared.jpg']);
    User::factory()->create(['photo' => 'images/shared.jpg']);

    $migration = require database_path('migrations/2026_12_27_000000_move_member_photos_to_private_storage.php');
    $migration->up();

    Storage::disk('member_photos')->assertExists(['images/member.jpg', 'images/shared.jpg']);
    Storage::disk('public')->assertMissing('images/member.jpg');
    Storage::disk('public')->assertExists('images/shared.jpg');

    $photos = Storage::disk('member_photos');
    expect(fileperms($photos->path('images')) & 0070)->toBe(0070)
        ->and(fileperms($photos->path('images/member.jpg')) & 0060)->toBe(0060);

    $migration->down();

    Storage::disk('public')->assertExists('images/member.jpg');
});

it('builds avatars on the server without calling an outside service', function (): void {
    $url = InitialsAvatar::url('Ștefan Popescu <b>');
    $svg = base64_decode(str($url)->after('base64,')->value());

    expect($url)->toStartWith('data:image/svg+xml;base64,')
        ->and($svg)->toContain('>ȘP</text>')
        ->and(Filament::getPanel('admin')->getDefaultAvatarProvider())->toBe(InitialsAvatarProvider::class)
        ->and(Filament::getPanel('office')->getDefaultAvatarProvider())->toBe(InitialsAvatarProvider::class);
});

it('never writes an imported notes column into health data', function (): void {
    $headers = ['Nume complet', 'Email', 'Note'];
    $dataset = new MemberImportDataset($headers, [$headers, ['Ana Pop', 'ana@example.test', 'Abonament anual']]);
    $mapping = app(MemberImportColumnMapper::class)->suggest($headers);
    $service = app(MemberImportService::class);

    $service->importChunk($service->buildMappedRows($dataset, true, $mapping), 0, 'skip');

    expect(Member::query()->where('email', 'ana@example.test')->sole()->health_issue)->toBeNull();
});
