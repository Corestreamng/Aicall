<?php

namespace Tests\Unit;

use App\Models\Contact;
use App\Models\DncList;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DncAndContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_opt_out_updates_status_and_adds_to_global_dnc_list(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'dnc-tenant']);

        $contact = Contact::create([
            'tenant_id' => $tenant->id,
            'name' => 'Emeka Obi',
            'phone' => '+2348012345678',
            'lawful_basis' => 'consent',
            'consent_status' => 'granted',
        ]);

        $this->assertFalse($contact->isOptedOut());
        $this->assertFalse(DncList::isBlocked($tenant->id, '+2348012345678'));

        // Caller says "stop" during call -> triggers optOut()
        $contact->optOut('caller_said_stop');

        $this->assertTrue($contact->fresh()->isOptedOut());
        $this->assertEquals('revoked', $contact->fresh()->consent_status);
        $this->assertNotNull($contact->fresh()->opted_out_at);
        $this->assertTrue(DncList::isBlocked($tenant->id, '+2348012345678'));
    }
}
