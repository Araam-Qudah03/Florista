<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChangeLog;
use Illuminate\Http\JsonResponse;

/**
 * Who changed what and when, newest first. The admin only, with the admin panel unlocked.
 */
class ChangeLogController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $page = ChangeLog::latest('id')->simplePaginate(40);

        return response()->json([
            'data' => $page->getCollection()->map(fn (ChangeLog $entry): array => [
                'id' => $entry->id,
                'by' => $entry->user_name,
                'action' => $entry->action,
                'action_label' => __('admin.change.action.'.$entry->action),
                'subject' => $entry->subject_type,
                'subject_label' => __('admin.change.subject.'.$entry->subject_type),
                'name' => $entry->subject_label,
                'fields' => collect($entry->changes)->keys()->map(fn (string $field): string => __('admin.change.field.'.$field) === 'admin.change.field.'.$field ? $field : __('admin.change.field.'.$field)),
                'changes' => (object) $entry->changes,
                'source' => $entry->source,
                'at' => $entry->created_at->toIso8601String(),
            ]),
            'has_more' => $page->hasMorePages(),
        ]);
    }
}
