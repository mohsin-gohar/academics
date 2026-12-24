<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $payrollItems = \App\Models\PayrollItem::where('school_id', $user->school_id)
            ->with(['user' => fn ($q) => $q->where('school_id', $user->school_id)])->latest('id')->paginate(50);
        $totalNet = \App\Models\PayrollItem::where('school_id', $user->school_id)->where('status', 'paid')->sum('net_salary');
        return view('hr.payroll', compact('user', 'payrollItems', 'totalNet'));
    }
}
