<?php

namespace App\Events\Call;

use App\Models\Call;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallStartedEvent implements ShouldBroadcast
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
        return 'call.started';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->call->id,
            'principal_id' => $this->call->principal_id,
            'principal_name' => $this->call->principal->name,
            'direction' => $this->call->direction,
            'caller_phone' => $this->call->caller_phone,
            'callee_phone' => $this->call->callee_phone,
            'status' => $this->call->status,
            'started_at' => $this->call->started_at?->toIso8601String(),
        ];
    }
}
