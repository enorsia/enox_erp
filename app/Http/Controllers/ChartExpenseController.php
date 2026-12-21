<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChartExpenseController extends Controller
{
    public function index(): View
    {
        Gate::authorize('accounting.expenses.index');

        return view('accounting.expenses.index');
    }
}
