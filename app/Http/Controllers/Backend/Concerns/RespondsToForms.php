<?php

namespace App\Http\Controllers\Backend\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Satu respons untuk form biasa maupun AJAX: JSON {status, message, redirect?}
 * bila diminta JSON, selain itu redirect dengan flash.
 */
trait RespondsToForms
{
    /** @param  array<string, mixed>  $extra */
    protected function done(Request $request, string $message, ?string $redirect = null, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_filter([
                'status' => 'success',
                'message' => $message,
                'redirect' => $redirect,
            ], fn ($v) => $v !== null) + $extra);
        }

        return ($redirect ? redirect()->to($redirect) : redirect()->back())->with('success', $message);
    }

    protected function failed(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $message], $status);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
