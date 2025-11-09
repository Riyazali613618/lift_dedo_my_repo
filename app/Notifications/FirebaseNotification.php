<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as NewFirebaseNotification;

class FirebaseNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $body;
    protected $deviceToken;

    /**
     * Create a new notification instance.
     */
    public function __construct($title, $body, $deviceToken)
    {
        $this->title = $title;
        $this->body = $body;
        $this->deviceToken = $deviceToken;
    }

    /**
     * Get the Firebase notification representation.
     */
    public function toFirebase()
    {
        return CloudMessage::withTarget('token', $this->deviceToken)
            ->withNotification(NewFirebaseNotification::create($this->title, $this->body));
    }
}
