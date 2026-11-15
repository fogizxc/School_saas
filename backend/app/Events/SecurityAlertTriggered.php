<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SecurityAlertTriggered
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $alertData;

    /**
     * Create a new event instance.
     *
     * @param array $alertData
     */
    public function __construct(array $alertData)
    {
        $this->alertData = $alertData;
    }
}
