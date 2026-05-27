<?php

namespace App\Services\TimesheetsServices;

use Carbon\Carbon;
use App\Models\Attendance;
use App\Enums\TimesheetState;

class TimesheetEngine
{
    // Lunes (1) a Jueves (4)
    private array $workingDays = [1, 2, 3, 4];

    public function resolve(Carbon $date, ?Attendance $attendance): array
    {
        // Viernes, sábado, domingo = NO laboral
        if (!in_array($date->dayOfWeekIso, $this->workingDays)) {
            return [
                'state' => TimesheetState::NON_WORKING_DAY,
                'minutes' => 0,
            ];
        }

        // Sin registro → Ausente
        if (!$attendance) {
            return [
                'state' => TimesheetState::ABSENT,
                'minutes' => 0,
            ];
        }

        // Usamos la lógica profesional del modelo
        $status = $attendance->getStatus();   // 'present', 'late', 'early_exit', etc.
        $minutes = $attendance->getWorkedMinutes();

        $state = match ($status) {
            'present'    => TimesheetState::PRESENT,
            'late'       => TimesheetState::LATE,
            'early_exit' => TimesheetState::EARLY_EXIT,
            'incomplete' => TimesheetState::INCOMPLETE,
            'absent'     => TimesheetState::ABSENT,
            'vacation'   => TimesheetState::VACATION,
            default      => TimesheetState::UNKNOWN,
        };

        return [
            'state' => $state,
            'minutes' => $minutes,
        ];
    }
}
