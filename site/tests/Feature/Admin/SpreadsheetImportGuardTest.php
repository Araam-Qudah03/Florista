<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * composer.json ignores advisory PKSA-fzw3-cjhk-3239 (openspout's XLSX/ODS readers can exhaust memory on a crafted
 * file) because every Filament 5 release still needs openspout 4. That is safe only while the admin never reads an
 * uploaded spreadsheet, so no Filament import action or importer may appear in the app.
 */
class SpreadsheetImportGuardTest extends TestCase
{
    public function test_the_admin_never_imports_spreadsheets(): void
    {
        foreach (File::allFiles(app_path()) as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/ImportAction|Filament\\\\Actions\\\\Imports|OpenSpout\\\\Reader/',
                $file->getContents(),
                $file->getRelativePathname().' reads spreadsheets; remove it or update openspout first.',
            );
        }
    }
}
