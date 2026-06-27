<?php

namespace App\Http\Controllers;

use App\Models\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogController extends Controller
{
    public function index(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) abort(403);

        $query = Log::with(['user.profile', 'user.usertype'])->orderByDesc('created_at');

        if ($request->filled('search')) {
            $s = substr($request->search, 0, 150);
            $query->where('action', 'like', '%' . $s . '%');
        }

        if ($request->filled('module') && $request->module !== 'all') {
            $query->where('action', 'like', '[' . strtoupper($request->module) . ']%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs  = $query->paginate(50)->withQueryString();
        $user  = Auth::user()->load(['profile', 'usertype']);
        $total = Log::count();

        return view('logs', compact('user', 'logs', 'total'));
    }
}
