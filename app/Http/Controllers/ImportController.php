<?php

namespace App\Http\Controllers;

use App\Services\VoterImporterService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Import/Index');
    }

    public function upload(Request $request, VoterImporterService $importer): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,xlsx,xls', 'max:51200'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        $result = $importer->import($file);

        $redirect = redirect()->route('import.conflicts', ['batch' => $result['batch_id']])
            ->with('success', "Import complete: {$result['created']} created, {$result['skipped']} skipped, {$result['conflicts']} conflicts.");

        if (!empty($result['warnings'])) {
            $redirect->with('warnings', $result['warnings']);
        }

        return $redirect;
    }
}
