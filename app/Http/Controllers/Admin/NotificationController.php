<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Notification\DismissNotificationRequest;
use App\Services\Admin\TopbarNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function dismiss(DismissNotificationRequest $request)
    {
        $data = $request->validated();

        DB::table('admin_notification_dismissals')->updateOrInsert(
            [
                'admin_id' => Auth::guard('admin')->id(),
                'notification_type' => $data['type'],
                'notification_id' => $data['id'],
            ],
            [
                'dismissed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return back();
    }

    public function markAllRead(TopbarNotificationService $notifications)
    {
        $admin = Auth::guard('admin')->user();

        $notifications->dismissAll($admin);

        return back();
    }
}
