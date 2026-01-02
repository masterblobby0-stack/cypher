<?php

namespace App\Events;

use App\Models\UserSession;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SessionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $userId;
    public array $session;

    public function __construct(int $userId, UserSession $session)
    {
        $this->userId = $userId;
        $this->session = [
            'id' => $session->id,
            'device_type' => $session->device_type,
            'device_name' => $session->device_name,
            'device_icon' => $session->device_icon,
            'browser' => $session->browser,
            'platform' => $session->platform,
            'ip_address' => $session->ip_address,
            'location' => $session->location,
            'is_online' => $session->is_online,
            'is_current' => $session->isCurrentSession(),
            'last_activity' => $session->formatted_last_activity,
            'login_at' => $session->login_at?->format('M d, Y H:i'),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->userId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'session.updated';
    }
}
