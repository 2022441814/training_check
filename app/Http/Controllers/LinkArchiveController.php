<?php

namespace App\Http\Controllers;

use App\Models\ExternalLink;
use App\Models\LinkArchive;
use App\Services\LinkArchiveService;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class LinkArchiveController extends Controller
{
    public function __construct(protected LinkArchiveService $archives)
    {
    }

    /**
     * Capture a fresh snapshot of an external link.
     */
    public function store(Request $request, ExternalLink $externalLink)
    {
        Gate::authorize(RolePermissions::LINKS_MANAGE);
        $this->authorize('update', $externalLink->training);

        $archive = $this->archives->archive(
            $externalLink,
            auth()->user(),
            'manual'
        );

        $message = $archive->status === 'captured'
            ? "Evidence snapshot v{$archive->version} archived successfully."
            : 'Snapshot capture failed: ' . $archive->error_message;

        $redirect = $request->input('redirect');

        return redirect()
            ->to($redirect ?: route('link-health.index'))
            ->with(
                $archive->status === 'captured' ? 'success' : 'error',
                $message
            );
    }

    /**
     * Show the archived snapshot preview (text is always escaped).
     */
    public function show(LinkArchive $archive)
    {
        abort_unless($archive->status === 'captured', 404);

        $archive->load('externalLink.training');

        $this->authorize('view', $archive->externalLink->training);

        $integrity = $this->integrityStatus($archive);

        return view('archives.show', compact('archive', 'integrity'));
    }

    /**
     * Download the archived file exactly as stored.
     */
    public function download(LinkArchive $archive)
    {
        abort_unless($archive->status === 'captured', 404);

        $archive->load('externalLink.training');
        $this->authorize('view', $archive->externalLink->training);

        abort_unless(
            $archive->file_path && Storage::disk('local')->exists($archive->file_path),
            404,
            'The archived snapshot is no longer available on disk.'
        );

        return Storage::disk('local')->download(
            $archive->file_path,
            $archive->file_name
        );
    }

    /**
     * Compare the stored bytes against the recorded checksum.
     */
    protected function integrityStatus(LinkArchive $archive): array
    {
        if (! $archive->file_path || ! Storage::disk('local')->exists($archive->file_path)) {
            return ['status' => 'missing', 'label' => 'File missing from storage'];
        }

        $actual = hash('sha256', Storage::disk('local')->get($archive->file_path));

        if (blank($archive->checksum)) {
            return ['status' => 'unverified', 'label' => 'No checksum recorded'];
        }

        return hash_equals($archive->checksum, $actual)
            ? ['status' => 'verified', 'label' => 'Checksum verified (SHA-256)']
            : ['status' => 'tampered', 'label' => 'Checksum mismatch - snapshot altered'];
    }
}
