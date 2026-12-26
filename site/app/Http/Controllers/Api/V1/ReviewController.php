<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ReviewResource;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Customers' reviews: approve (it shows on the home page), hide, reply. There is no way to add one or to change the
 * customer's words or stars. A reply is kept with the review; the site does not show replies yet.
 */
class ReviewController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $status = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'hidden'])]])['status'] ?? null;

        return ReviewResource::collection(Review::query()
            ->with(['product', 'replier'])
            ->when($status === 'approved', fn ($query) => $query->where('approved', true))
            ->when($status === 'pending', fn ($query) => $query->where('approved', false)->whereNull('hidden_at'))
            ->when($status === 'hidden', fn ($query) => $query->where('approved', false)->whereNotNull('hidden_at'))
            ->latest('id')
            ->paginate(30));
    }

    public function approve(Review $review): ReviewResource
    {
        $review->forceFill(['approved' => true, 'hidden_at' => null])->save();

        return new ReviewResource($review);
    }

    public function hide(Review $review): ReviewResource
    {
        $review->forceFill(['approved' => false, 'hidden_at' => now()])->save();

        return new ReviewResource($review);
    }

    /** An empty reply removes it. */
    public function reply(Request $request, Review $review): ReviewResource
    {
        $reply = trim((string) $request->validate(['reply' => ['present', 'nullable', 'string', 'max:500']])['reply']);

        $review->forceFill([
            'reply' => $reply ?: null,
            'replied_at' => $reply ? now() : null,
            'replied_by' => $reply ? $request->user()->id : null,
        ])->save();

        return new ReviewResource($review->load('replier'));
    }
}
