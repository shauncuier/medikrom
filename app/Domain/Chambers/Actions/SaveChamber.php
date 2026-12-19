<?php

namespace App\Domain\Chambers\Actions;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Chambers\Models\Chamber;
use App\Domain\Chambers\Models\DoctorChamber;
use App\Domain\Doctors\Models\DoctorProfile;
use Illuminate\Support\Facades\DB;

/**
 * Add or edit a chamber of the practice, with the doctor's fees there. A new chamber links the
 * practice's doctor straight away (one doctor per practice).
 */
final class SaveChamber
{
    private const CHAMBER_FIELDS = ['name', 'type', 'address', 'district', 'area', 'serial_phone'];

    /**
     * @param  array{name: string, type: string, address: string, district: string, area: ?string, serial_phone: ?string, fee: int, follow_up_fee: ?int}  $data
     */
    public function create(DoctorProfile $doctor, array $data): DoctorChamber
    {
        return DB::transaction(function () use ($doctor, $data) {
            $chamber = Chamber::create(array_intersect_key($data, array_flip(self::CHAMBER_FIELDS)));

            $doctorChamber = DoctorChamber::create([
                'doctor_profile_id' => $doctor->id,
                'chamber_id' => $chamber->id,
                'fee' => $data['fee'],
                'follow_up_fee' => $data['follow_up_fee'],
            ]);

            Audit::record(AuditAction::ChamberCreated, $chamber);

            return $doctorChamber;
        });
    }

    /**
     * @param  array{name: string, type: string, address: string, district: string, area: ?string, serial_phone: ?string, fee: int, follow_up_fee: ?int}  $data
     */
    public function update(DoctorChamber $doctorChamber, array $data): DoctorChamber
    {
        return DB::transaction(function () use ($doctorChamber, $data) {
            $chamber = $doctorChamber->chamber;
            $chamber->fill(array_intersect_key($data, array_flip(self::CHAMBER_FIELDS)));
            $doctorChamber->fill(['fee' => $data['fee'], 'follow_up_fee' => $data['follow_up_fee']]);

            // Field names only: values may be names, addresses or phone numbers.
            $changed = array_fill_keys([...array_keys($chamber->getDirty()), ...array_keys($doctorChamber->getDirty())], true);

            $chamber->save();
            $doctorChamber->save();

            if ($changed !== []) {
                Audit::record(AuditAction::ChamberUpdated, $chamber, $changed);
            }

            return $doctorChamber;
        });
    }
}
