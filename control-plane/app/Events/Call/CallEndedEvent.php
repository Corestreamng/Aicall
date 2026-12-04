<?php

namespace App\Events\Call;

use App\Models\Call;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallEndedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Call $call)
    {
    }

    public function broadcastOn(): array
    {
        $tenantId = $this->call->principal->tenant_id;
        return [
            new Channel("tenant.{$tenantId}.calls"),
            new Channel("call.{$this->call->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.ended';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->call->id,
            'duration' => $this->call->duration,
            'status' => $this->call->status,
            'outcome' => $this->call->outcome,
            'sentiment' => $this->call->sentiment,
            'ended_at' => $this->call->ended_at?->toIso8601String(),
        ];
    }
}
