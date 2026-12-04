<?php

namespace App\Services\Knowledge;

use App\Models\Fact;
use App\Models\User;

class FactManagementService
{
    /**
     * Create a new fact.
     *
     * @param array<string, mixed> $data
     * @return Fact
     */
    public function createFact(array $data): Fact
    {
        return Fact::create([
            'principal_id' => $data['principal_id'],
            'key' => $data['key'],
            'value' => $data['value'],
            'category' => $data['category'],
            'source_id' => $data['source_id'] ?? null,
            'verified_by' => $data['verified_by'] ?? null,
            'verified_at' => isset($data['verified_by']) ? now() : null,
        ]);
    }

    /**
     * Verify a fact with compliance officer or admin sign-off.
     */
    public function verifyFact(Fact $fact, User $verifier): Fact
    {
        $fact->update([
            'verified_by' => $verifier->id,
            'verified_at' => now(),
        ]);

        return $fact->fresh();
    }

    /**
     * Unverify a fact (e.g. if under dispute or requiring review).
     */
    public function unverifyFact(Fact $fact): Fact
    {
        $fact->update([
            'verified_by' => null,
            'verified_at' => null,
        ]);

        return $fact->fresh();
    }
}
