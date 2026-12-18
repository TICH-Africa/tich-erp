<?php

namespace App\View\Composers;

use App\Services\Logistics\LogisticsSidebarNotificationService;
use Illuminate\View\View;

class LogisticsSidebarComposer
{
    public function __construct(
        protected LogisticsSidebarNotificationService $notifications,
    ) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        $counts = $user ? $this->notifications->countsFor($user) : [];

        $view->with([
            'sidebarCounts' => $counts,
            'sidebarLabels' => $this->notifications->formattedCounts($counts),
            'sidebarMenuLabels' => LogisticsSidebarNotificationService::MENU_KEYS,
            'sidebarId' => 'logistics-admin-sidebar',
            'sidebarPollUrl' => route('logistics.sidebar-notifications'),
            'sidebarBroadcastEnabled' => false,
        ]);
    }
}