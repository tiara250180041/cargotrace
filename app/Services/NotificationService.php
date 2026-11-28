<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\ShipmentNotificationMail;
use App\Models\Shipment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Creates in-app notifications and, when EMAIL_NOTIFICATIONS=true, also emails them.
 * An email failure never breaks the business action: it is only reported to the log.
 */
class NotificationService
{
    public function notifyCustomer(Shipment $shipment, string $type, string $title, string $message): void
    {
        $customer = User::find($shipment->customer_id);

        if ($customer) {
            $this->send($customer, $shipment, $type, $title, $message);
        }
    }

    /** Notify all active admins and operators. */
    public function notifyStaff(Shipment $shipment, string $type, string $title, string $message): void
    {
        User::query()
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::OPERATOR->value])
            ->where('is_active', true)
            ->get()
            ->each(fn (User $user) => $this->send($user, $shipment, $type, $title, $message));
    }

    private function send(User $user, Shipment $shipment, string $type, string $title, string $message): void
    {
        UserNotification::create([
            'user_id' => $user->id,
            'shipment_id' => $shipment->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);

        if (! config('cargotrace.email_notifications')) {
            return;
        }

        try {
            Mail::to($user->email)->send(new ShipmentNotificationMail($title, $message));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
