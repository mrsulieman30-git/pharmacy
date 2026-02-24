<?php

namespace App\Console\Commands;

use App\Services\AiAssistant;
use App\Models\Admission;
use App\Models\LabOrder;
use Illuminate\Console\Command;

class GenerateShiftReport extends Command
{
    protected $signature = 'ai:generate-shift-report';
    protected $description = 'Generate anonymous AI summary of shift activity';

    public function handle(AiAssistant $ai)
    {
        $stats = [
            'admissions_count' => Admission::whereDate('created_at', today())->count(),
            'lab_orders_count' => LabOrder::whereDate('created_at', today())->count(),
            'critical_labs' => 0 // Add logic to count critical flags
        ];

        $summary = $ai->generateShiftSummary($stats);

        $this->info("Shift Report Generated:\n" . $summary);

        // Could save this to a ShiftReport model or email admins
    }
}
