<?php

namespace App\Events\Call;

use App\Models\Call;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallFlaggedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Call $call,
        public string $reason,
        public array $flags = []
    ) {
    }

    public function broadcastOn(): array
    {
        $tenantId = $this->call->principal->tenant_id;
        return [
            new Channel("tenant.{$tenantId}.alerts"),
            new Channel("call.{$this->call->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.flagged';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->call->id,
            'principal_id' => $this->call->principal_id,
            'reason' => $this->reason,
            'flags' => $this->flags,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
