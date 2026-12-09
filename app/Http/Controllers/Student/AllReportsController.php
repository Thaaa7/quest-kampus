<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Report;
use App\Support\Categories;
use Illuminate\Http\Request;

class AllReportsController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $building = $request->integer('gedung') ?: null;
        $category = in_array($request->query('kategori'), Categories::keys(), true) ? $request->query('kategori') : null;
        $status = in_array($request->query('status'), [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI], true)
            ? $request->query('status')
            : null;
        $priority = in_array($request->query('prioritas'), ['mendesak', 'normal'], true)
            ? $request->query('prioritas')
            : null;
        $search = trim((string) $request->query('q', ''));

        // Feed semua laporan tidak menampilkan laporan bodong/ditolak dan tidak pernah mengekspos qr_token.
        $visible = fn () => Report::query()
            ->whereIn('status', [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI])
            ->when($building, fn ($q) => $q->whereHas('room', fn ($r) => $r->where('building_id', $building)))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($priority === 'mendesak', fn ($q) => $q->where('is_urgent', true))
            ->when($priority === 'normal', fn ($q) => $q->where('is_urgent', false))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('number', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('room', fn ($r) => $r->where('code', 'like', $like)->orWhere('name', 'like', $like)));
            });

        $counts = [
            'semua' => $visible()->count(),
            Report::MENUNGGU => $visible()->where('status', Report::MENUNGGU)->count(),
            Report::SEDANG_DIKERJAKAN => $visible()->where('status', Report::SEDANG_DIKERJAKAN)->count(),
            Report::SELESAI => $visible()->where('status', Report::SELESAI)->count(),
        ];

        $reports = $visible()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->with(['room.building', 'technician'])
            ->withCount('confirmations')
            ->orderByDesc('is_urgent')
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('student.all-reports', [
            'user' => $user,
            'reports' => $reports,
            'counts' => $counts,
            'buildings' => Building::orderBy('name')->get(),
            'categories' => Categories::ALL,
            'building' => $building,
            'category' => $category,
            'status' => $status,
            'priority' => $priority,
            'search' => $search,
        ]);
    }
}
