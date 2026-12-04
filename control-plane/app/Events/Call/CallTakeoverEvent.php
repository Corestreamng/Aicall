<?php

namespace App\Events\Call;

use App\Models\Call;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallTakeoverEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Call $call,
        public User $operator
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("call.{$this->call->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.takeover';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->call->id,
            'operator_id' => $this->operator->id,
            'operator_name' => $this->operator->name,
            'action' => 'human_operator_takeover',
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
