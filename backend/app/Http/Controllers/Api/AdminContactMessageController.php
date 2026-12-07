<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Formularis de contacte rebuts: els llegeix i els gestiona el personal del taller. */
class AdminContactMessageController extends Controller
{
    private function present(ContactMessage $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'phone' => $m->phone,
            'topic' => $m->topic,
            'topic_label' => ContactMessage::TOPICS[$m->topic] ?? $m->topic,
            'message' => $m->message,
            'extra' => $m->extra,
            'status' => $m->status,
            'received_at' => $m->created_at->toIso8601String(),
            'handled_by' => $m->handler?->name,
        ];
    }

    /** GET /api/admin/contact-messages?status=: els més recents primer. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(ContactMessage::STATUSES)],
        ]);

        $query = ContactMessage::with('handler')->orderByDesc('created_at')->orderByDesc('id');
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return response()->json([
            'data' => $query->limit(300)->get()->map(fn ($m) => $this->present($m)),
            'new_count' => ContactMessage::where('status', ContactMessage::STATUS_NEW)->count(),
        ]);
    }

    /** PATCH /api/admin/contact-messages/{message}: canvia l'estat (nou, llegit, gestionat). */
    public function update(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        $data = $request->validate(
            ['status' => ['required', Rule::in(ContactMessage::STATUSES)]],
            ['status.in' => "L'estat no és vàlid.", 'status.required' => "Cal indicar l'estat."],
        );

        $contactMessage->update(['status' => $data['status'], 'handled_by' => $request->user()->id]);

        return response()->json(['data' => $this->present($contactMessage->load('handler'))]);
    }

    /** DELETE /api/admin/contact-messages/{message}: només l'administrador (dret de supressió). */
    public function destroy(ContactMessage $contactMessage): JsonResponse
    {
        $contactMessage->delete();

        return response()->json(['data' => ['ok' => true]]);
    }
}
