<?php

namespace App\Services;

use App\Models\Kandidat;
use App\Models\Predmet;
use App\Models\PredmetProgram;
use App\Models\ProfesorPredmet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SubjectTeachingAccess
{
    public function subjectsFor(User $user): Collection
    {
        $subjectIds = $this->subjectIdsFor($user);
        $query = Predmet::query()->orderBy('naziv');

        if ($subjectIds !== null) {
            $query->whereIn('id', $subjectIds);
        }

        return $query->get();
    }

    public function subjectIdsFor(User $user): ?array
    {
        if ($this->canManageAllSubjects($user)) {
            return null;
        }

        return PredmetProgram::query()
            ->whereIn('id', $this->assignedOfferingIds($user))
            ->whereNotNull('predmet_id')
            ->distinct()
            ->pluck('predmet_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    public function canAccessSubject(User $user, int $subjectId): bool
    {
        if ($this->canManageAllSubjects($user)) {
            return true;
        }

        return PredmetProgram::query()
            ->whereIn('id', $this->assignedOfferingIds($user))
            ->where('predmet_id', $subjectId)
            ->exists();
    }

    public function eligibleStudents(User $user, int $subjectId, ?int $schoolYearId = null): Builder
    {
        $assignedOfferingIds = $this->canManageAllSubjects($user)
            ? null
            : $this->assignedOfferingIds($user);

        return Kandidat::query()
            ->where('statusUpisa_id', 3)
            ->whereExists(function ($query) use ($subjectId, $schoolYearId, $assignedOfferingIds): void {
                $query->selectRaw('1')
                    ->from('predmet_program')
                    ->whereColumn('predmet_program.studijskiProgram_id', 'kandidat.studijskiProgram_id')
                    ->whereColumn('predmet_program.godinaStudija_id', 'kandidat.godinaStudija_id')
                    ->whereColumn('predmet_program.tipStudija_id', 'kandidat.tipStudija_id')
                    ->where('predmet_program.predmet_id', $subjectId)
                    ->where('predmet_program.indikatorAktivan', 1);

                if ($assignedOfferingIds !== null) {
                    $query->whereIn('predmet_program.id', $assignedOfferingIds);
                }

                if ($schoolYearId !== null) {
                    $query->where('predmet_program.skolskaGodina_id', $schoolYearId);
                }
            });
    }

    public function hasOfferingInSchoolYear(User $user, int $subjectId, int $schoolYearId): bool
    {
        $query = PredmetProgram::query()
            ->where('predmet_id', $subjectId)
            ->where('indikatorAktivan', 1)
            ->where('skolskaGodina_id', $schoolYearId);

        if (! $this->canManageAllSubjects($user)) {
            $query->whereIn('id', $this->assignedOfferingIds($user));
        }

        return $query->exists();
    }

    private function canManageAllSubjects(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'secretary']);
    }

    private function assignedOfferingIds(User $user): array
    {
        $professorId = $user->profesor()->value('id');

        if ($professorId === null) {
            return [];
        }

        return ProfesorPredmet::query()
            ->where('profesor_id', $professorId)
            ->where('indikatorAktivan', 1)
            ->whereHas('predmet', fn (Builder $query) => $query->where('indikatorAktivan', 1))
            ->pluck('predmet_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
