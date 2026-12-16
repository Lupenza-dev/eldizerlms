<?php

namespace App\Http\Controllers\Api\Mobile\V2;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionController extends Controller
{
    /**
     * GET /api/V2/app-version?platform=android&version=1.8.0
     *
     * Returns the version policy for the platform. When `version` is sent,
     * also returns whether that version must (force) or may (soft) update.
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform' => 'required|in:android,ios',
            'version'  => ['nullable', 'string', 'max:20', 'regex:/^\d+(\.\d+){0,3}$/'],
        ]);

        $platform = $validated['platform'];
        $policy   = config("mobile_app.{$platform}");
        $version  = $validated['version'] ?? null;

        $forceUpdate = $version !== null && version_compare($version, $policy['min_version'], '<');
        $softUpdate  = $version !== null && ! $forceUpdate && version_compare($version, $policy['latest_version'], '<');

        return response()->json([
            'success' => true,
            'message' => 'App version policy retrieved successfully',
            'data'    => [
                'platform'       => $platform,
                'min_version'    => $policy['min_version'],
                'latest_version' => $policy['latest_version'],
                'store_url'      => $policy['store_url'],
                'force_update'   => $forceUpdate,
                'soft_update'    => $softUpdate,
                'messages'       => config('mobile_app.messages'),
            ],
        ], 200);
    }
}
