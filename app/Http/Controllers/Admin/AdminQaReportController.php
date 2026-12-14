<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\QaReportService;
use Illuminate\View\View;

class AdminQaReportController extends Controller
{
    public function index(QaReportService $qaReportService): View
    {
        $report = $qaReportService->buildReport();

        return view('Admin.qa_report.index', compact('report'));
    }
}
