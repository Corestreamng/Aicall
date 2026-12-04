<?php

namespace App\Events\Call;

use App\Models\CallTurn;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CallTurnEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public CallTurn $turn)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("call.{$this->turn->call_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.turn';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id' => $this->turn->call_id,
            'turn_number' => $this->turn->turn_number,
            'speaker' => $this->turn->speaker,
            'text' => $this->turn->text,
            'retrieved_chunk_ids' => $this->turn->retrieved_chunk_ids,
            'verification_result' => $this->turn->verification_result,
            'guardrail_events' => $this->turn->guardrail_events,
            'created_at' => $this->turn->created_at->toIso8601String(),
        ];
    }
}
