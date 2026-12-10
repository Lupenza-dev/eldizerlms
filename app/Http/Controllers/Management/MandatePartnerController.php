<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\Management\MandatePartner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MandatePartnerController extends Controller
{
    private const LOGO_DIR = 'mandate-partners';

    public function index()
    {
        $partners = MandatePartner::latest()->get();

        return view('managements.mandate_partners.list', compact('partners'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $logo = null;

        try {
            if ($request->hasFile('logo')) {
                $logo = $this->storeLogo($request->file('logo'));
            }

            MandatePartner::create($data + ['logo' => $logo, 'created_by' => Auth::id()]);

            return response()->json([
                'success' => true,
                'message' => 'Mandate partner created successfully',
            ], 201);
        } catch (\Throwable $e) {
            if ($logo) {
                Storage::disk('public')->delete($logo);
            }
            Log::error('Mandate partner store failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create mandate partner.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function update(Request $request, MandatePartner $mandatePartner)
    {
        $data    = $this->validated($request, $mandatePartner);
        $oldLogo = $mandatePartner->logo;
        $newLogo = null;

        try {
            if ($request->hasFile('logo')) {
                $newLogo = $this->storeLogo($request->file('logo'));
                $data['logo'] = $newLogo;
            } elseif ($request->boolean('remove_logo')) {
                $data['logo'] = null;
            }

            $mandatePartner->update($data);

            if (array_key_exists('logo', $data) && $oldLogo && $oldLogo !== $data['logo']) {
                Storage::disk('public')->delete($oldLogo);
            }

            return response()->json([
                'success' => true,
                'message' => 'Mandate partner updated successfully',
            ], 200);
        } catch (\Throwable $e) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }
            Log::error('Mandate partner update failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update mandate partner.',
                'debug'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function toggleStatus(MandatePartner $mandatePartner)
    {
        $mandatePartner->update(['status' => ! $mandatePartner->status]);

        return response()->json([
            'success' => true,
            'message' => 'Mandate partner ' . ($mandatePartner->status ? 'activated' : 'deactivated'),
        ], 200);
    }

    public function destroy(MandatePartner $mandatePartner)
    {
        try {
            $logo = $mandatePartner->logo;
            $mandatePartner->delete();

            if ($logo) {
                Storage::disk('public')->delete($logo);
            }

            return response()->json([
                'success' => true,
                'message' => 'Mandate partner deleted successfully',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Mandate partner destroy failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete mandate partner',
            ], 500);
        }
    }

    private function validated(Request $request, ?MandatePartner $partner = null): array
    {
        $request->merge(['abbreviation' => Str::upper(trim((string) $request->input('abbreviation')))]);

        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('mandate_partners', 'name')->ignore($partner?->id)->whereNull('deleted_at'),
            ],
            'abbreviation' => [
                'required', 'string', 'max:20', 'alpha_dash',
                Rule::unique('mandate_partners', 'abbreviation')->ignore($partner?->id)->whereNull('deleted_at'),
            ],
            'student_max_cash_loan_amount' => 'required|numeric|min:0',
            'intern_max_cash_loan_amount'  => 'required|numeric|min:0',
            'status'                       => 'nullable|boolean',
            'logo'                         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_logo'                  => 'nullable|boolean',
        ]);

        $data['status'] = $request->boolean('status');
        unset($data['logo'], $data['remove_logo']);

        return $data;
    }

    private function storeLogo($file): string
    {
        $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            . '.' . $file->getClientOriginalExtension();

        return Storage::disk('public')->putFileAs(self::LOGO_DIR, $file, $filename);
    }
}
