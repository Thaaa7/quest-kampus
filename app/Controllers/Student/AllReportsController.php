<?php

namespace App\Controllers\Student;

use App\Models\Building;
use App\Models\Report;
use App\Support\Categories;
use App\Support\Request;

class AllReportsController
{
    public function __invoke(Request $request): string
    {
        $user = $request->user();
        $building = $request->integer('gedung') ?: null;
        $category = in_array($request->query('kategori'), Categories::keys(), true) ? $request->query('kategori') : null;
        $status = in_array($request->query('status'), [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI], true)
            ? $request->query('status')
            : null;
        $priority = in_array($request->query('prioritas'), ['mendesak', 'normal'], true) ? $request->query('prioritas') : null;
        $search = trim((string) $request->query('q', ''));

        // Feed semua laporan tidak menampilkan laporan bodong/ditolak dan tidak pernah mengekspos qr_token.
        [$filter, $params] = Report::filters($building, $category, $priority, $search);
        $visible = "reports.status IN ('menunggu', 'sedang_dikerjakan', 'selesai') AND ".$filter;

        $counts = ['semua' => Report::count($visible, $params)];
        foreach ([Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI] as $s) {
            $counts[$s] = Report::count($visible.' AND reports.status = ?', [...$params, $s]);
        }

        $where = $status ? $visible.' AND reports.status = ?' : $visible;
        $reports = Report::paginate($where, $status ? [...$params, $status] : $params, 'is_urgent DESC, updated_at DESC, id DESC', 12);

        return view('student.all-reports', [
            'user' => $user,
            'reports' => $reports,
            'counts' => $counts,
            'buildings' => Building::all('name'),
            'categories' => Categories::ALL,
            'building' => $building,
            'category' => $category,
            'status' => $status,
            'priority' => $priority,
            'search' => $search,
        ]);
    }
}
