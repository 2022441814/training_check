<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Support\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TrainingEvidenceController extends Controller
{
    /**
     * Store a new evidence file for a training.
     */
    public function store(Request $request, Training $training)
    {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::EVIDENCE_MANAGE);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],

            'evidence_type' => [
                'required',
                'in:Certificate,Attendance Sheet,Training Material,Presentation,Photograph,Video,Assessment,Feedback,Other',
            ],

            'file' => [
                'required',
                'file',
                'max:51200',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,webp,mp4,mov,avi,txt,csv',
            ],
        ]);

        $file = $request->file('file');

        /*
         * Store files under:
         * storage/app/private/training-evidence/{training_id}
         */
        $path = $file->store(
            'training-evidence/' . $training->id,
            'local'
        );

        /*
         * Record a SHA-256 checksum at upload time so the Media Vault
         * can later prove the stored file has not been altered.
         */
        $checksum = hash('sha256', Storage::disk('local')->get($path));

        TrainingEvidence::create([
            'training_id' => $training->id,
            'title' => $validated['title'],
            'evidence_type' => $validated['evidence_type'],
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'checksum' => $checksum,
            'verified_at' => now(),
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()
            ->route('trainings.show', $training)
            ->with('success', 'Evidence uploaded successfully.');
    }

    /**
     * Download an evidence file.
     */
    public function download(Training $training, TrainingEvidence $evidence)
    {
        $this->authorize('view', $training);

        abort_unless(
            $evidence->training_id === $training->id,
            404
        );

        abort_unless(
            Storage::disk('local')->exists($evidence->file_path),
            404
        );

        return Storage::disk('local')->download(
            $evidence->file_path,
            $evidence->file_name
        );
    }

    /**
     * Delete an evidence file.
     */
    public function destroy(
        Training $training,
        TrainingEvidence $evidence
    ) {
        $this->authorize('update', $training);
        Gate::authorize(RolePermissions::EVIDENCE_MANAGE);

        abort_unless(
            $evidence->training_id === $training->id,
            404
        );

        if (Storage::disk('local')->exists($evidence->file_path)) {
            Storage::disk('local')->delete($evidence->file_path);
        }

        $evidence->delete();

        return redirect()
            ->route('trainings.show', $training)
            ->with('success', 'Evidence deleted successfully.');
    }
}
