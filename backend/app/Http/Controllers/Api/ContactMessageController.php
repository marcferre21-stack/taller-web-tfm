<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContactMessageController extends Controller
{
    /** POST /api/contact-messages: formulari de contacte públic. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9 +]{9,20}$/'],
            'topic' => ['required', Rule::in(array_keys(ContactMessage::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'extra' => ['nullable', 'string', 'max:2000'],
            'privacy_accepted' => ['required', 'accepted'],
        ], [
            'name.required' => 'Cal indicar el nom.',
            'email.required' => 'Cal indicar el correu electrònic.',
            'email.email' => 'El correu electrònic no és vàlid.',
            'phone.regex' => 'El telèfon no és vàlid.',
            'topic.required' => 'Cal indicar què necessites.',
            'topic.in' => 'Tria una de les opcions de la llista.',
            'message.required' => 'Explica\'ns breument què necessites.',
            'message.min' => 'Explica\'ns una mica més què necessites (mínim 10 caràcters).',
            'privacy_accepted.required' => 'Cal acceptar la política de privacitat.',
            'privacy_accepted.accepted' => 'Cal acceptar la política de privacitat.',
        ]);

        $message = ContactMessage::create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'topic' => $data['topic'],
            'message' => trim($data['message']),
            'extra' => filled($data['extra'] ?? null) ? trim($data['extra']) : null,
            'status' => ContactMessage::STATUS_NEW,
            'privacy_accepted_at' => now(),
        ]);

        return response()->json(['data' => ['id' => $message->id]], 201);
    }
}
