<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quest;
use App\Services\QuestService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ModerationController extends Controller
{
    public const REASONS = [
        'Foto tidak sesuai ruangan',
        'Kerusakan tidak ditemukan teknisi',
        'Laporan sengaja diduplikasi',
        'Konten tidak relevan',
    ];

    public function __construct(private QuestService $quests) {}

    public function index(Request $request)
    {
        // Tab "ditandai": laporan yang ditandai teknisi atau sistem. Tab "semua": seluruh laporan aktif,
        // supaya admin juga bisa menolak spam yang belum ditandai siapa pun.
        $tab = $request->query('tab') === 'semua' ? 'semua' : 'ditandai';
        $counts = [
            'ditandai' => Quest::open()->whereNotNull('flagged_at')->count(),
            'semua' => Quest::open()->count(),
        ];

        $queue = Quest::open()
            ->when($tab === 'ditandai', fn ($q) => $q->whereNotNull('flagged_at')->oldest('flagged_at'))
            ->when($tab === 'semua', fn ($q) => $q->latest())
            ->with('room.building', 'reporter')
            ->withCount('confirmations')
            ->get();

        $selected = $queue->firstWhere('number', $request->query('pilih')) ?? $queue->first();
        $history = null;
        if ($selected) {
            $reporter = $selected->reporter;
            $history = [
                'valid' => $reporter->reportedQuests()->where('status', Quest::RESOLVED)->count(),
                'rejected' => $reporter->reportedQuests()->where('status', Quest::REJECTED)->count(),
            ];
        }

        return view('admin.moderation', [
            'tab' => $tab,
            'counts' => $counts,
            'queue' => $queue,
            'selected' => $selected,
            'history' => $history,
            'reasons' => self::REASONS,
        ]);
    }

    public function approve(Request $request, Quest $quest)
    {
        $this->quests->approve($request->user(), $quest);

        return redirect()->route('admin.moderation', $this->tab($request))->with('status', "Laporan {$quest->number} diloloskan. Tiketnya tetap di antrean teknisi.");
    }

    public function reject(Request $request, Quest $quest)
    {
        $data = $request->validateWithBag('reject', [
            'reason' => ['required', Rule::in(self::REASONS)],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'Pilih alasan penolakan.']);

        try {
            $this->quests->reject($request->user(), $quest, $data['reason'], $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.moderation', $this->tab($request))->with('error', $e->getMessage());
        }

        return redirect()->route('admin.moderation', $this->tab($request))->with('status', "Laporan {$quest->number} ditolak. ".abs(config('kampusquest.xp.penalty'))." XP dikurangi dari {$quest->reporter->name}.");
    }

    /** Tetap di tab yang sama setelah meloloskan atau menolak. */
    private function tab(Request $request): array
    {
        return $request->input('tab') === 'semua' ? ['tab' => 'semua'] : [];
    }
}
