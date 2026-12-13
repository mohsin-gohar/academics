<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'parent') {
            abort(403, 'You do not have permission to access the Parent dashboard.');
        }

        // The dashboard view renders the full family summary, so reuse the
        // ParentController data builder instead of duplicating its queries.
        return app(ParentController::class)->index();
    }
}
