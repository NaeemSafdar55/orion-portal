<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

/**
 * The document types from Richard's review of 17 December.
 *
 * Safe to run repeatedly. A type already in the table is matched on its
 * slug or its name and updated in place, keeping its id, so existing
 * uploads are never orphaned. Nothing is deleted.
 */
class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->types() as $row) {
            $existing = DocumentType::query()
                ->where('slug', $row['slug'])
                ->orWhere('name', $row['name'])
                ->first();

            if ($existing) {
                unset($row['slug']);   // never change a slug that is already in use
                $existing->fill($row)->save();

                continue;
            }

            DocumentType::create($row);
        }
    }

    /**
     * requires_expiry  the portal insists on an expiry date
     * warning_days     how far ahead the alert starts
     * required         expected on every record of this kind
     * restricted       needs the View Sensitive Documents permission
     * allow_multiple   several files current at once, front and back
     */
    protected function types(): array
    {
        return [
            // Driver
            $this->type('Driver License', 'driver-license', 'driver', true, 60, required: true, allowMultiple: true, sort: 10),
            $this->type('Medical Card', 'medical-card', 'driver', true, 45, required: true, sort: 20),
            $this->type('Clearinghouse Receipt', 'clearinghouse-receipt', 'driver', true, 30, allowMultiple: true, sort: 30),
            $this->type('MVR', 'mvr', 'driver', false, 30, allowMultiple: true, sort: 40),
            $this->type('Medical Examiner Registry', 'medical-examiner-registry', 'driver', false, 30, allowMultiple: true, sort: 50),
            $this->type('Driver Application', 'driver-application', 'driver', false, 30, sort: 60),
            $this->type('Driver Training Certificate', 'driver-training-certificate', 'driver', false, 30, allowMultiple: true, sort: 70),
            $this->type('Drug Test', 'drug-test', 'driver', false, 30, restricted: true, allowMultiple: true, sort: 80),
            $this->type('Driver Misc', 'driver-misc', 'driver', false, 30, allowMultiple: true, sort: 90),

            // Vehicle
            $this->type('Registration', 'vehicle-registration', 'vehicle', true, 30, required: true, sort: 10),
            $this->type('Annual Inspection', 'annual-inspection', 'vehicle', true, 30, required: true, sort: 20),
            $this->type('Insurance', 'vehicle-insurance', 'vehicle', true, 30, required: true, sort: 30),
            $this->type('Cab Card', 'cab-card', 'vehicle', true, 30, sort: 40),
            $this->type('Overweight Permit', 'overweight-permit', 'vehicle', true, 30, allowMultiple: true, sort: 50),
            $this->type('Trip Permit', 'trip-permit', 'vehicle', true, 15, allowMultiple: true, sort: 60),
            $this->type('Roadside Inspection', 'roadside-inspection', 'vehicle', false, 30, allowMultiple: true, sort: 70),
            $this->type('Vehicle Misc', 'vehicle-misc', 'vehicle', false, 30, allowMultiple: true, sort: 80),

            // Company
            $this->type('MCS-150', 'mcs-150', 'company', true, 60, required: true, sort: 10),
            $this->type('UCR', 'ucr', 'company', true, 45, required: true, sort: 20),
            $this->type('MCS-90', 'mcs-90', 'company', true, 45, sort: 30),
            $this->type('Form 2290', 'form-2290', 'company', true, 45, sort: 40),
            $this->type('TXDMV', 'txdmv', 'company', true, 45, sort: 50),
            $this->type('Hazmat Registration', 'hazmat-registration', 'company', true, 45, sort: 60),
            $this->type('BOL 3', 'bol-3', 'company', false, 30, sort: 70),
            $this->type('Reasonable Suspicion Training', 'reasonable-suspicion-training', 'company', false, 30, allowMultiple: true, sort: 80),
            $this->type('Accident Register', 'accident-register', 'company', false, 30, allowMultiple: true, sort: 90),
            $this->type('Company Misc', 'company-misc', 'company', false, 30, allowMultiple: true, sort: 100),
        ];
    }

    protected function type(
        string $name,
        string $slug,
        string $appliesTo,
        bool $requiresExpiry,
        int $warningDays,
        bool $required = false,
        bool $restricted = false,
        bool $allowMultiple = false,
        int $sort = 0,
    ): array {
        return [
            'name' => $name,
            'slug' => $slug,
            'applies_to' => $appliesTo,
            'requires_expiry' => $requiresExpiry,
            'warning_days' => $warningDays,
            'required' => $required,
            'restricted' => $restricted,
            'allow_multiple' => $allowMultiple,
            'sort_order' => $sort,
            'active' => true,
        ];
    }
}
