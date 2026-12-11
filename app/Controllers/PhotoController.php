<?php

namespace App\Controllers;

use App\Models\Report;
use App\Support\PhotoStore;
use App\Support\Request;

class PhotoController
{
    public function __invoke(Request $request, Report $report, string $which): never
    {
        PhotoStore::send(match ($which) {
            'after' => $report->photo_after,
            'rejection' => $report->photo_rejection,
            default => $report->photo_before,
        });
    }
}
