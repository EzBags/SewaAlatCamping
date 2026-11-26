<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Catatan tindakan staff & admin (khusus admin). */
class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $actorId = (int) $request->query('oleh');

        return view('admin.logs.index', [
            'logs' => ActivityLog::with('user')
                ->when($actorId, fn ($q) => $q->where('user_id', $actorId))
                ->latest('created_at')->latest('id')
                ->paginate(25)->withQueryString(),
            'actors' => User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])->orderBy('name')->get(),
            'actorId' => $actorId,
        ]);
    }
}
