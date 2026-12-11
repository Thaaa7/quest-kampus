<?php

namespace App\Models;

class ReportConfirmation extends Model
{
    protected const TABLE = 'report_confirmations';

    protected const FILLABLE = ['report_id', 'user_id'];

    public function user(): ?User
    {
        return User::find($this->user_id);
    }

    public function report(): ?Report
    {
        return Report::find($this->report_id);
    }
}
