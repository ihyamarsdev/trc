<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TemporaryUploadTest extends TestCase
{
    public function test_temporary_uploads_stay_off_the_public_disk(): void
    {
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
    }

    public function test_php_files_are_refused_and_spreadsheets_accepted(): void
    {
        $rules = ['file' => config('livewire.temporary_file_upload.rules')];

        $shell = UploadedFile::fake()->createWithContent('universal_shell.php', '<?php echo 1;');
        // a real file, so its type comes from the content rather than the name
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, "<?php system(\$_GET['cmd']);");
        $disguised = new UploadedFile($path, 'img.png', null, null, true);
        $sheet = UploadedFile::fake()->createWithContent('data.csv', "a,b\n1,2\n");

        $this->assertTrue(Validator::make(['file' => $shell], $rules)->fails());
        $this->assertTrue(Validator::make(['file' => $disguised], $rules)->fails());
        $this->assertFalse(Validator::make(['file' => $sheet], $rules)->fails());
    }
}
