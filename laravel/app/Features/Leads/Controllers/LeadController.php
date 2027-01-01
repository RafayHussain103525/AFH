<?php

namespace App\Features\Leads\Controllers;

use App\Features\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'string', 'email', 'max:160'],
            'department' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:2000'],
            'source' => ['nullable', 'string', 'max:16'],
            'session_id' => ['nullable', 'string', 'max:64'],
        ]);

        if (empty($data['phone']) && empty($data['email'])) {
            return response()->json(['detail' => 'Please add a phone number or email so we can reach you.'], 422);
        }

        $lead = new Lead();
        $lead->id = (string) Str::uuid();
        $lead->fill([
            'name' => trim(strip_tags($data['name'])),
            'email' => isset($data['email']) ? trim($data['email']) : null,
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'company' => isset($data['department']) ? strip_tags($data['department']) : null,
            'message' => isset($data['message']) ? strip_tags($data['message']) : null,
            'source' => $data['source'] ?? 'form',
            'session_id' => $data['session_id'] ?? null,
            'status' => 'new',
        ]);
        $lead->save();

        return response()->json(['status' => 'ok', 'message' => 'Received — our team will contact you shortly.'], 201);
    }
}
