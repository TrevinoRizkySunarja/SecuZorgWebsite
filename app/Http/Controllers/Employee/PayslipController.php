<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayslipController extends Controller
{
    public function index(Request $request): View
    {
        $payslips = $request->user()
            ->payslips()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('employee.payslips', [
            'byYear' => $payslips->groupBy('year'),
            'latest' => $payslips->first(),
        ]);
    }
}
