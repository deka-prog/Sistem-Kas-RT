<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;


use App\Models\Announcement;
use Illuminate\View\View;

class ResidentAnnouncementController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->toDateString();

        return view('warga.info-rt.index', [
            'upcoming' => Announcement::query()->whereNotNull('event_date')
                ->whereDate('event_date', '>=', $today)
                ->orderBy('event_date')->get(),
            'announcements' => Announcement::query()->with('creator')
                ->orderByDesc('is_pinned')->orderByDesc('created_at')->paginate(10),
        ]);
    }
}
