<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CampusRealtimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $channelName;
    public string $domain;
    public string $action;
    public ?int $entityId;
    public ?int $schoolId;
    public int $revision;
    public array $meta;

    /**
     * Broadcast an immediate domain mutation event across web, iOS, and Android clients.
     */
    public function __construct(
        string $channelName,
        string $domain,
        string $action,
        ?int $entityId = null,
        ?int $schoolId = null,
        int $revision = 1,
        array $meta = []
    ) {
        $this->channelName = $channelName;
        $this->domain = $domain;
        $this->action = $action;
        $this->entityId = $entityId;
        $this->schoolId = $schoolId;
        $this->revision = $revision;
        $this->meta = $meta;
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->channelName)];
    }

    public function broadcastAs(): string
    {
        return 'campus.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'domain'       => $this->domain,
            'action'       => $this->action,
            'entity_id'    => $this->entityId,
            'school_id'    => $this->schoolId,
            'revision'     => $this->revision,
            'timestamp_ms' => (int) round(microtime(true) * 1000),
            'meta'         => $this->meta,
        ];
    }
}
