<?php

namespace App\Controllers\Student;

use App\Models\Report;
use App\Support\Request;

class MyReportsController
{
    private const TABS = [
        'aktif' => "('menunggu', 'sedang_dikerjakan')",
        'selesai' => "('selesai')",
        'ditolak' => "('ditolak')",
    ];

    public function __invoke(Request $request): string
    {
        $user = $request->user();
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? $request->query('tab') : 'aktif';

        $mine = '(reports.reporter_id = ? OR reports.id IN (SELECT report_id FROM report_confirmations WHERE user_id = ?))';
        $params = [$user->id, $user->id];

        $counts = [];
        foreach (self::TABS as $key => $statuses) {
            $counts[$key] = Report::count("{$mine} AND reports.status IN {$statuses}", $params);
        }

        $reports = Report::paginate("{$mine} AND reports.status IN ".self::TABS[$tab], $params, 'is_urgent DESC, created_at DESC, id DESC', 10);

        return view('student.my-reports', [
            'tab' => $tab,
            'counts' => $counts,
            'reports' => $reports,
            'user' => $user,
            'validCount' => $user->validReportsCount(),
        ]);
    }
}
