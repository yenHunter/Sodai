<?php

namespace App\View\Composers;

use App\Services\Admin\TopbarNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TopbarNotificationComposer
{
    public function __construct(
        private TopbarNotificationService $notificationService
    ) {}

    public function compose(View $view): void
    {
        $admin = Auth::guard('admin')->user();
        $notifications = $admin
            ? $this->notificationService->forAdmin($admin)
            : ['items' => collect(), 'total' => 0];

        $view->with('topbarNotifications', $notifications);
    }
}
