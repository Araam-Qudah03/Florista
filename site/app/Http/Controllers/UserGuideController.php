<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The user guide as a PDF to download, for the signed-in team: from the web admin's menu and from the app's admin menu.
 * It is printed from resources/guide/user-guide-ar.html (docs/MIGRATION-LOG.md says how).
 */
class UserGuideController extends Controller
{
    public const FILE = 'guide/user-guide-ar.pdf';

    public function __invoke(): BinaryFileResponse
    {
        return response()->download(resource_path(self::FILE), 'florista-user-guide.pdf', ['Content-Type' => 'application/pdf']);
    }
}
