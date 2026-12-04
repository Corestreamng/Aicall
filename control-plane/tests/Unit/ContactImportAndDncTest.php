<?php

namespace Tests\Unit;

use App\Models\Contact;
use App\Models\DncList;
use App\Models\Tenant;
use App\Services\Campaign\ContactImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactImportAndDncTest extends TestCase
{
    use RefreshDatabase;

    public function test_normalizes_nigerian_and_international_phone_numbers_to_e164(): void
    {
        $service = new ContactImportService();

        // 11-digit local format
        $this->assertEquals('+2348031234567', $service->normalizePhone('08031234567'));
        $this->assertEquals('+2348129876543', $service->normalizePhone('0812 987 6543'));
        $this->assertEquals('+2347055554444', $service->normalizePhone('0705-555-4444'));

        // 234 without plus
        $this->assertEquals('+2348031234567', $service->normalizePhone('2348031234567'));

        // Standard international
        $this->assertEquals('+14155552671', $service->normalizePhone('+1 (415) 555-2671'));
        $this->assertEquals('+447911123456', $service->normalizePhone('+44 7911 123456'));

        // Invalid numbers
        $this->assertNull($service->normalizePhone('1234'));
        $this->assertNull($service->normalizePhone('not_a_phone'));
    }

    public function test_csv_import_filters_dnc_numbers_and_deduplicates(): void
    {
        $tenant = Tenant::create(['name' => 'Demo Tenant', 'slug' => 'import-tenant']);

        // Register one number on DNC list
        DncList::create([
            'tenant_id' => $tenant->id,
            'phone' => '+2348099999999',
            'reason' => 'user_requested_dnc',
            'added_at' => now(),
        ]);

        $csvContent = <<<CSV
name,phone,preferred_language,state
Adeola Johnson,08031112222,en,Lagos
Chidi Okafor,08099999999,en,Enugu
Ibrahim Musa,08031112222,ha,Kano
Invalid Person,99999,en,Ogun
CSV;

        $service = new ContactImportService();
        $report = $service->import($tenant, $csvContent);

        $this->assertEquals(4, $report['total_rows']);
        $this->assertEquals(1, $report['imported']); // Adeola
        $this->assertEquals(1, $report['updated']);  // Ibrahim updated existing Adeola's phone record
        $this->assertEquals(1, $report['dnc_filtered']); // Chidi was in DNC
        $this->assertEquals(1, $report['invalid_phone']); // Invalid number

        // Confirm database state
        $this->assertDatabaseHas('contacts', ['phone' => '+2348031112222']);
        $this->assertDatabaseMissing('contacts', ['phone' => '+2348099999999']);
    }
}
