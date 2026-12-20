<?php

namespace App\Http\Controllers;

use App\Models\RecordVersion;
use App\Models\Training;
use App\Services\VersionHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class TrainingVersionController extends Controller
{
    public function __construct(protected VersionHistoryService $versions)
    {
    }

    /**
     * Full version history for a training record.
     */
    public function index(Training $training)
    {
        $this->authorize('view', $training);

        $versions = $this->versions
            ->historyFor($training)
            ->paginate(20);

        $training->loadCount(['evidence', 'participants', 'externalLinks']);

        return view('trainings.history', compact('training', 'versions'));
    }

    /**
     * Restore a previous snapshot of a training record.
     *
     * The restore itself is written to the audit trail as a new version,
     * so the history remains append-only.
     */
    public function restore(Request $request, Training $training, RecordVersion $version)
    {
        $this->authorize('update', $training);

        abort_unless(
            $version->versionable_type === $training->getMorphClass()
                && (int) $version->versionable_id === (int) $training->getKey(),
            404
        );

        $snapshot = $version->snapshot ?? [];

        $restorable = Arr::only($snapshot, [
            'organization_id',
            'title',
            'description',
            'training_date',
            'start_time',
            'end_time',
            'location',
            'trainer',
            'department',
            'status',
        ]);

        $changed = [];
        foreach ($restorable as $field => $value) {
            if ($training->getAttribute($field) != $value) {
                $changed[$field] = [
                    'from' => $training->getAttribute($field),
                    'to' => $value,
                ];
            }
        }

        if ($changed === []) {
            return back()->with('success', 'This version already matches the current record.');
        }

        VersionHistoryService::withoutRecording(function () use ($training, $restorable) {
            $training->update($restorable);
        });

        $this->versions->record(
            $training->fresh(),
            RecordVersion::EVENT_RESTORED,
            $changed,
            'Restored from version ' . $version->version_number
        );

        return redirect()
            ->route('trainings.show', $training)
            ->with('success', "Training restored from version {$version->version_number}.");
    }
}
