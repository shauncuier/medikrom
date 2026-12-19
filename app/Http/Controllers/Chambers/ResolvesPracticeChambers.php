<?php

namespace App\Http\Controllers\Chambers;

use App\Domain\Chambers\Models\ChamberSchedule;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Workspaces\ActionRefused;
use App\Http\Controllers\Workspaces\ResolvesCurrentPractice;
use Illuminate\Validation\ValidationException;

/**
 * Chambers in V1 belong to practice workspaces (organization workspaces get 404). Ids are resolved
 * here, after the tenant middleware, so the tenant scope turns another workspace's ids into 404.
 */
trait ResolvesPracticeChambers
{
    use ResolvesCurrentPractice;

    protected function doctorChamber(string $chamberId): DoctorChamber
    {
        return DoctorChamber::query()
            ->with('chamber')
            ->where('doctor_profile_id', $this->currentPractice()->id)
            ->where('chamber_id', $chamberId)
            ->firstOrFail();
    }

    protected function schedule(string $scheduleId): ChamberSchedule
    {
        $practice = $this->currentPractice();

        return ChamberSchedule::query()
            ->with('doctorChamber.chamber')
            ->whereHas('doctorChamber', fn ($query) => $query->where('doctor_profile_id', $practice->id))
            ->findOrFail($scheduleId);
    }

    /** @throws ValidationException */
    protected function refusedAs(string $key, ActionRefused $refusal): never
    {
        throw ValidationException::withMessages([$key => $refusal->translated()]);
    }
}
