<?php

namespace App\Http\Controllers;

use App\ModenaDisable;
use App\Services\VendorMasterPreview;

class DataIntegrationsController extends Controller
{
    private const DESTINATIONS = [
        'employees' => [
            'name' => 'Employees',
            'icon' => 'id-card',
            'description' => 'Employee directory and profile information.',
            'columns' => ['external_id', 'legal_entity', 'employee_number', 'name', 'work_email', 'department', 'job_title', 'active'],
        ],
        'customers' => [
            'name' => 'Customers',
            'icon' => 'users',
            'description' => 'Customer records for complaints and customer management.',
            'columns' => ['external_id', 'legal_entity', 'customer_number', 'name', 'active'],
        ],
        'vendors' => [
            'name' => 'Vendors',
            'icon' => 'truck',
            'description' => 'Vendor records for evaluation and approval.',
            'columns' => ['external_id', 'legal_entity', 'vendor_number', 'name', 'active'],
        ],
    ];

    public function __construct()
    {
        $this->middleware(['auth:admin', 'mfa']);
    }

    public function index(VendorMasterPreview $preview)
    {
        return $this->page($preview);
    }

    public function previewVendors(VendorMasterPreview $preview)
    {
        abort_unless($preview->ready(), 409, 'The vendor master connection is not configured.');
        try {
            $rows = $preview->preview();
        } catch (\Exception $exception) {
            return $this->page($preview, null, 'Could not load the vendor feed. Check the connection and confirm the source returns up to 500 vendor records.');
        }

        return $this->page($preview, $rows);
    }

    private function page(VendorMasterPreview $preview, ?array $rows = null, ?string $error = null)
    {
        return view('admin.data-integrations', [
            'model' => ModenaDisable::first(),
            'destinations' => self::DESTINATIONS,
            'vendorPreviewReady' => $preview->ready(),
            'vendorPreviewEntity' => config('vendor_master.legal_entity'),
            'vendorPreviewRows' => $rows,
            'vendorPreviewError' => $error,
        ]);
    }

    public function template(string $destination)
    {
        abort_unless(isset(self::DESTINATIONS[$destination]), 404);

        return response(implode(',', self::DESTINATIONS[$destination]['columns'])."\r\n")
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="cgbod-'.$destination.'-planning-template.csv"');
    }
}
