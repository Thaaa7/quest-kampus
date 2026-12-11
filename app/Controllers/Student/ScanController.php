<?php

namespace App\Controllers\Student;

use App\Support\Request;

class ScanController
{
    public function __invoke(Request $request): string
    {
        return view('student.scan', [
            // Pola alamat QR ruangan, dipakai pemindai untuk mengenali stiker.
            'roomUrlPrefix' => url('/r').'/',
        ]);
    }
}
