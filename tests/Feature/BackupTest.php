<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Backup\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_download_a_backup(): void
    {
        $this->get(route('admin.settings.backup.download'))->assertRedirect(route('login'));
    }

    public function test_the_backup_page_offers_the_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.settings.backup.edit'))
            ->assertOk()
            ->assertSee('نسخة احتياطية');
    }

    public function test_the_archive_holds_the_database_and_the_uploaded_files(): void
    {
        $user = User::factory()->create();

        $uploadDir = storage_path('app/public/testing');
        File::ensureDirectoryExists($uploadDir);
        File::put($uploadDir.'/صورة منتج.txt', 'hello');

        try {
            $result = (new BackupService())->build($user->email);

            $this->assertFileExists($result['path']);
            $this->assertGreaterThan(0, $result['bytes']);
            $this->assertSame(1, $result['files']);

            $zip = new ZipArchive();
            $this->assertTrue($zip->open($result['path']) === true);

            $this->assertNotFalse($zip->locateName('database.sql'));
            $this->assertNotFalse($zip->locateName('manifest.json'));
            $this->assertNotFalse($zip->locateName('README-restore.txt'));
            $this->assertNotFalse($zip->locateName('files/public/testing/صورة منتج.txt'));

            $sql = (string) $zip->getFromName('database.sql');
            $this->assertStringContainsString('INSERT INTO "users"', $sql);
            $this->assertStringContainsString($user->email, $sql);

            $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
            $this->assertSame($user->email, $manifest['created_by']);
            $this->assertGreaterThan(0, $manifest['database']['tables']);

            $zip->close();
            File::delete($result['path']);
        } finally {
            File::deleteDirectory(storage_path('app/public/testing'));
        }
    }

    public function test_the_download_streams_a_zip(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('admin.settings.backup.download'));

        $response->assertOk();
        $this->assertStringContainsString('zip', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('demora-backup-', (string) $response->headers->get('content-disposition'));
    }
}
