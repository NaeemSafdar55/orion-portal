<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Turns a record's active status on or off.
 *
 * One controller for all three record types so that the existing
 * Company, Driver and Vehicle controllers are left untouched.
 */
class RecordStatusController extends Controller
{
    public function company(Request $request, Company $company): RedirectResponse
    {
        return $this->toggle($request, $company, 'Company');
    }

    public function driver(Request $request, Driver $driver): RedirectResponse
    {
        return $this->toggle($request, $driver, 'Driver');
    }

    public function vehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        return $this->toggle($request, $vehicle, 'Vehicle');
    }

    protected function toggle(Request $request, Model $record, string $label): RedirectResponse
    {
        if ($record->isActive()) {
            $record->deactivate($request->user()->id);

            $message = $label.' marked inactive. The record and its history are kept.';
        } else {
            $record->activate();

            $message = $label.' marked active again.';
        }

        return back()->with('success', $message);
    }
}
