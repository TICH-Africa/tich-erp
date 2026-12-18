<?php

namespace App\Services\Logistics;

use App\Models\LogisticsTripRequest;
use App\Models\User;
use App\Services\PlatformNotificationService;
use App\Services\RBACService;
use Illuminate\Support\Collection;

class LogisticsNotificationService
{
    public function __construct(
        protected PlatformNotificationService $notifications,
        protected RBACService $rbac,
    ) {}

    public function tripSubmitted(LogisticsTripRequest $trip): void
    {
        $trip->loadMissing(['requester.staff']);
        $label = $trip->request_number;
        $requester = $trip->requester?->staff?->fullName() ?? $trip->requester?->name ?? 'A colleague';

        $title = 'Vehicle trip request '.$label;
        $body = "{$requester} requested a vehicle from {$trip->origin} to {$trip->destination}.";

        foreach ($this->adminRecipients() as $user) {
            $this->notify($user->id, $title, $body, 'logistics_trip_request', (string) $trip->id, route('administration.logistics.trip-requests.show', $trip));
        }

        foreach ($this->logisticsDeskRecipients() as $user) {
            $this->notify($user->id, $title, $body, 'logistics_trip_request', (string) $trip->id, route('logistics.trip-requests.show', $trip));
        }
    }

    public function tripAdminApproved(LogisticsTripRequest $trip): void
    {
        $this->notifyRequester($trip, 'Admin approved your trip', 'Your vehicle request was approved by administration. The driver will confirm next.');

        $driverUserId = $trip->driver_staff_id
            ? User::query()->where('staff_id', $trip->driver_staff_id)->value('id')
            : null;
        if ($driverUserId) {
            $this->notify(
                (int) $driverUserId,
                'Trip awaiting your approval',
                "Trip {$trip->request_number} needs your confirmation before departure.",
                'logistics_trip_request',
                (string) $trip->id,
                route('logistics.trip-requests.show', $trip),
            );
        }
    }

    public function tripAdminRejected(LogisticsTripRequest $trip): void
    {
        $this->notifyRequester($trip, 'Trip request declined', 'Administration declined your vehicle request. '.($trip->admin_rejection_reason ?? ''));
    }

    public function tripDriverApproved(LogisticsTripRequest $trip): void
    {
        $this->notifyRequester($trip, 'Trip started', 'Your driver approved the trip. The vehicle is now on the road.');
    }

    public function tripDriverRejected(LogisticsTripRequest $trip): void
    {
        $this->notifyRequester($trip, 'Driver declined trip', 'The assigned driver could not take this trip. '.($trip->driver_rejection_reason ?? ''));
    }

    public function tripCompleted(LogisticsTripRequest $trip): void
    {
        $this->notifyRequester($trip, 'Trip completed', 'The driver marked trip '.$trip->request_number.' as complete. The vehicle is available again.');
    }

    protected function notifyRequester(LogisticsTripRequest $trip, string $title, string $body): void
    {
        $this->notify(
            (int) $trip->requested_by_user_id,
            $title,
            $body,
            'logistics_trip_request',
            (string) $trip->id,
            route('employee.logistics.trip-requests.show', $trip),
        );
    }

    protected function notify(int $userId, string $title, string $body, string $entityType, string $entityId, string $url): void
    {
        $this->notifications->notifyUser($userId, $title, $body, $entityType, $entityId, 'normal', $url, true);
    }

    /**
     * @return Collection<int, User>
     */
    protected function adminRecipients(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $this->rbac->hasPermission($user, 'administration.read'))
            ->take(40)
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    protected function logisticsDeskRecipients(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $this->rbac->hasPermission($user, 'logistics.read'))
            ->take(40)
            ->values();
    }
}