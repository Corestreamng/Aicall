<?php

namespace App\Services\Campaign;

use App\Models\Contact;
use App\Models\DncList;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class ContactImportService
{
    /**
     * Import contacts from a CSV string or array of rows.
     *
     * @param Tenant $tenant
     * @param string|array<array<string, mixed>> $csvData
     * @param string $lawfulBasis
     * @return array{
     *   total_rows: int,
     *   imported: int,
     *   updated: int,
     *   dnc_filtered: int,
     *   invalid_phone: int,
     *   contacts: list<Contact>
     * }
     */
    public function import(Tenant $tenant, string|array $csvData, string $lawfulBasis = 'consent'): array
    {
        $rows = is_array($csvData) ? $csvData : $this->parseCsvString($csvData);

        $stats = [
            'total_rows' => count($rows),
            'imported' => 0,
            'updated' => 0,
            'dnc_filtered' => 0,
            'invalid_phone' => 0,
            'contacts' => [],
        ];

        // Fetch all blocked DNC phone numbers for this tenant in advance
        $blockedNumbers = DncList::where('tenant_id', $tenant->id)
            ->pluck('phone')
            ->flip()
            ->all();

        DB::transaction(function () use ($tenant, $rows, $lawfulBasis, &$stats, $blockedNumbers) {
            foreach ($rows as $row) {
                $rawPhone = $row['phone'] ?? $row['mobile'] ?? $row['telephone'] ?? null;
                if (!$rawPhone) {
                    $stats['invalid_phone']++;
                    continue;
                }

                $normalizedPhone = $this->normalizePhone((string) $rawPhone);
                if (!$normalizedPhone) {
                    $stats['invalid_phone']++;
                    continue;
                }

                // 1. Strict DNC filter check
                if (isset($blockedNumbers[$normalizedPhone])) {
                    $stats['dnc_filtered']++;
                    continue;
                }

                // 2. Insert or update contact
                $contact = Contact::where('tenant_id', $tenant->id)
                    ->where('phone', $normalizedPhone)
                    ->first();

                $name = $row['name'] ?? $row['full_name'] ?? null;
                $language = $row['preferred_language'] ?? $row['language'] ?? 'en';
                $lga = $row['lga'] ?? null;
                $ward = $row['ward'] ?? null;
                $state = $row['state'] ?? null;
                $source = $row['source'] ?? 'csv_import';
                $rawTags = $row['tags'] ?? null;
                $parsedTags = null;
                if (is_array($rawTags)) {
                    $parsedTags = array_values(array_unique(array_filter(array_map('trim', $rawTags))));
                } elseif (is_string($rawTags) && trim($rawTags) !== '') {
                    $parsedTags = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;|]+/', $rawTags) ?: []))));
                }

                if ($contact) {
                    // If contact was already opted out, do not re-enable without explicit new consent
                    if ($contact->consent_status === 'revoked') {
                        $stats['dnc_filtered']++;
                        continue;
                    }

                    $mergedTags = $parsedTags !== null
                        ? array_values(array_unique(array_merge($contact->tags ?? [], $parsedTags)))
                        : $contact->tags;

                    $contact->update([
                        'name' => $name ?? $contact->name,
                        'preferred_language' => $language,
                        'lga' => $lga ?? $contact->lga,
                        'ward' => $ward ?? $contact->ward,
                        'state' => $state ?? $contact->state,
                        'tags' => $mergedTags,
                    ]);
                    $stats['updated']++;
                } else {
                    $contact = Contact::create([
                        'tenant_id' => $tenant->id,
                        'name' => $name,
                        'phone' => $normalizedPhone,
                        'preferred_language' => $language,
                        'lga' => $lga,
                        'ward' => $ward,
                        'state' => $state,
                        'source' => $source,
                        'tags' => $parsedTags,
                        'lawful_basis' => $lawfulBasis,
                        'consent_status' => 'granted',
                    ]);
                    $stats['imported']++;
                }

                $stats['contacts'][] = $contact;
            }
        });

        return $stats;
    }

    /**
     * Normalize phone numbers to standard E.164 format (+234...).
     */
    public function normalizePhone(string $phone): ?string
    {
        // Strip non-digit characters except leading plus
        $clean = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';
        if (empty($clean)) {
            return null;
        }

        // Handle Nigerian 11-digit local format: 08031234567 -> +2348031234567
        if (preg_match('/^0([789][01]\d{8})$/', $clean, $matches)) {
            return '+234' . $matches[1];
        }

        // Handle 234 without plus: 2348031234567 -> +2348031234567
        if (preg_match('/^234([789][01]\d{8})$/', $clean, $matches)) {
            return '+234' . $matches[1];
        }

        // Handle international E.164 already with leading plus
        if (preg_match('/^\+[1-9]\d{7,14}$/', $clean)) {
            return $clean;
        }

        return null;
    }

    /**
     * Parse raw CSV text string into array of associative rows.
     */
    protected function parseCsvString(string $csvContent): array
    {
        $lines = array_filter(preg_split('/\r\n|\r|\n/', trim($csvContent)) ?: []);
        if (empty($lines)) {
            return [];
        }

        $header = str_getcsv(array_shift($lines));
        $header = array_map(fn($col) => strtolower(trim($col)), $header);

        $data = [];
        foreach ($lines as $line) {
            $row = str_getcsv($line);
            if (count($row) === count($header)) {
                $data[] = array_combine($header, $row);
            }
        }

        return $data;
    }
}
