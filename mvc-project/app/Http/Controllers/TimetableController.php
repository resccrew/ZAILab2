<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $headers = ["PN", "WT", "ŚR", "CZ", "PT"];

        $hours = [
            "7:50-8:35",
            "8:40-9:25",
            "9:30-10:15",
            "10:20-11:05",
            "11:10-11:55",
            "12:00-12:45",
            "12:50-13:35",
            "13:40-14:25",
        ];

        $lessons = [];

        for ($h = 0; $h < count($hours); $h++) {
            $lessons[$h] = [];
            for ($d = 0; $d < count($headers); $d++) {
                // Заглушка: разные значения для демонстрации
                $lessons[$h][$d] = match ($d) {
                    0 => "Matematyka",
                    1 => "Fizyka",
                    2 => "Informatyka",
                    3 => "Jęz. Polski",
                    4 => "WF",
                    default => "",
                };
            }
        }

        $viewType = $request->get('view', 'normal');
        $layout = $request->get('layout', 'table'); // table | flex
        $showHours = filter_var($request->get('showHours', '1'), FILTER_VALIDATE_BOOLEAN);
        $showIndexes = filter_var($request->get('showIndexes', '0'), FILTER_VALIDATE_BOOLEAN);

        $now = now();
        $nowMinutes = ((int)$now->format('H')) * 60 + ((int)$now->format('i'));
        $currentHourIndex = null;
        foreach ($hours as $i => $range) {
            [$start, $end] = explode('-', $range);
            [$sh, $sm] = explode(':', $start);
            [$eh, $em] = explode(':', $end);
            $startMins = ((int)$sh) * 60 + ((int)$sm);
            $endMins = ((int)$eh) * 60 + ((int)$em);
            if ($nowMinutes >= $startMins && $nowMinutes <= $endMins) {
                $currentHourIndex = $i;
                break;
            }
        }

        $dow = (int)$now->dayOfWeek; // 0=Sun ... 6=Sat
        $currentDayIndex = match ($dow) {
            1 => 0, // Monday -> PN
            2 => 1, // Tuesday -> WT
            3 => 2, // Wednesday -> ŚR
            4 => 3, // Thursday -> CZ
            5 => 4, // Friday -> PT
            default => null,
        };

        return view('timetable', [
            'headers'           => $headers,
            'hours'             => $hours,
            'lessons'           => $lessons,
            'viewType'          => $viewType,
            'layout'            => $layout,
            'showHours'         => $showHours,
            'showIndexes'       => $showIndexes,
            'currentHourIndex'  => $currentHourIndex,
            'currentDayIndex'   => $currentDayIndex,
        ]);
    }
}
