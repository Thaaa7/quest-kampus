<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Support\PhotoStore;

class PhotoController extends Controller
{
    public function __invoke(Report $report, string $which)
    {
        $path = match ($which) {
            'after' => $report->photo_after,
            'rejection' => $report->photo_rejection,
            default => $report->photo_before,
        };

        abort_if(! $path, 404);

        return PhotoStore::response($path) ?? abort(404);
    }
}
