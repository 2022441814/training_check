<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\ExternalLink;
use App\Models\LinkArchive;
use App\Models\Participant;
use App\Models\RecordVersion;
use App\Models\Training;
use App\Models\TrainingEvidence;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    public function index()
    {
        $user = request()->user();

        $trainings = fn (): Builder => Training::query()->visibleTo($user);

        $participants = fn (): Builder => Participant::query()->visibleTo($user);

        $evidence = fn (): Builder => TrainingEvidence::query()
            ->whereHas('training', fn (Builder $training) => $training->visibleTo($user));

        $links = fn (): Builder => ExternalLink::query()
            ->whereHas('training', fn (Builder $training) => $training->visibleTo($user));

        $archives = fn (): Builder => LinkArchive::query()
            ->whereHas('externalLink.training', fn (Builder $training) => $training->visibleTo($user));

        $totalTrainings = (clone $trainings())->count();

        $upcomingTrainings = $trainings()
            ->whereDate('training_date', '>=', today())
            ->count();

        $completedTrainings = $trainings()
            ->where('status', 'completed')
            ->count();

        $totalParticipants = $participants()->count();

        $totalEvidence = $evidence()->count();

        $totalLinks = $links()->count();

        $activeLinks = (clone $links())->where('status', 'active')->count();

        $brokenLinks = (clone $links())->where('status', 'broken')->count();

        $expiredLinks = (clone $links())->where('status', 'expired_archived')->count();

        $unknownLinks = (clone $links())->where('status', 'unknown')->count();

        $calendarEvents = CalendarEvent::query()
            ->whereHas('training', fn (Builder $training) => $training->visibleTo($user))
            ->count();

        $archivedSnapshots = $archives()->where('status', 'captured')->count();

        $vaultItems = $totalEvidence + $archivedSnapshots;

        $linksAtRisk = (clone $links())
            ->where('status', 'broken')
            ->whereDoesntHave('archives', fn (Builder $query) => $query->where('status', 'captured'))
            ->count();

        $recordedChanges = $this->visibleVersions($user)->count();

        $recentVersions = $this->visibleVersions($user)
            ->with('user')
            ->latest('id')
            ->take(6)
            ->get();

        $recentTrainings = $trainings()
            ->with('organization')
            ->latest('training_date')
            ->take(5)
            ->get();

        $upcomingTrainingList = $trainings()
            ->with('organization')
            ->whereDate('training_date', '>=', today())
            ->orderBy('training_date')
            ->orderBy('start_time')
            ->take(5)
            ->get();

        $recentLinks = $links()
            ->with('training')
            ->latest('last_checked_at')
            ->latest('created_at')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalTrainings',
            'upcomingTrainings',
            'completedTrainings',
            'totalParticipants',
            'totalEvidence',
            'totalLinks',
            'activeLinks',
            'brokenLinks',
            'expiredLinks',
            'unknownLinks',
            'calendarEvents',
            'archivedSnapshots',
            'vaultItems',
            'linksAtRisk',
            'recordedChanges',
            'recentVersions',
            'recentTrainings',
            'upcomingTrainingList',
            'recentLinks'
        ));
    }

    /**
     * The change trail can only expose records inside the user's scope.
     */
    protected function visibleVersions(User $user): Builder
    {
        $query = RecordVersion::query();

        if ($user->can(RolePermissions::VIEW_ALL_ORGANIZATIONS)) {
            return $query;
        }

        if ($user->isUser()) {
            return $query->whereRaw('1 = 0');
        }

        $trainingIds = Training::query()->visibleTo($user)->pluck('id')->all();
        $linkIds = ExternalLink::query()->whereIn('training_id', $trainingIds)->pluck('id')->all();
        $evidenceIds = TrainingEvidence::query()->whereIn('training_id', $trainingIds)->pluck('id')->all();

        return $query->where(function (Builder $scope) use ($trainingIds, $linkIds, $evidenceIds) {
            $scope->where(function (Builder $training) use ($trainingIds) {
                $training->where('versionable_type', Training::class)
                    ->whereIn('versionable_id', $trainingIds);
            })->orWhere(function (Builder $link) use ($linkIds) {
                $link->where('versionable_type', ExternalLink::class)
                    ->whereIn('versionable_id', $linkIds);
            })->orWhere(function (Builder $evidence) use ($evidenceIds) {
                $evidence->where('versionable_type', TrainingEvidence::class)
                    ->whereIn('versionable_id', $evidenceIds);
            });
        });
    }
}
