<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ContactMessageResource;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Messages from the contact page, for the admin and the accounts the admin allows; only the admin deletes. A reply is kept here with who wrote it and when; the app then
 * opens WhatsApp or email with it, so the admin sends it from there. The site itself sends nothing.
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['new', 'replied'])]])['status'] ?? null;

        return ContactMessageResource::collection(ContactMessage::query()
            ->with('replier')
            ->when($status === 'new', fn ($query) => $query->whereNull('read_at'))
            ->when($status === 'replied', fn ($query) => $query->whereNotNull('replied_at'))
            ->latest('id')
            ->paginate(30));
    }

    public function read(ContactMessage $message): ContactMessageResource
    {
        $message->markRead();

        return new ContactMessageResource($message->load('replier'));
    }

    public function reply(Request $request, ContactMessage $message): ContactMessageResource
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        $message->markRead();
        $message->update(['reply' => trim($data['reply']), 'replied_at' => now(), 'replied_by' => $request->user()->id]);

        return new ContactMessageResource($message->load('replier'));
    }

    public function destroy(ContactMessage $message): Response
    {
        $message->delete();

        return response()->noContent();
    }
}
