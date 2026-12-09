<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContentController extends Controller
{
    use ApiResponse;

    public function show(Request $request, string $slug)
    {
        $slug = strtolower($slug);
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            return $this->error('Invalid content slug.', 422);
        }

        $companyId = (int) ($request->attributes->get('company_id') ?? $request->query('company_id'));
        if (!$companyId) {
            return $this->error('Company ID not provided.', 400);
        }

        $path = "content/{$companyId}__{$slug}.html";
        $disk = Storage::disk('local');

        if (!$disk->exists($path)) {
            return $this->error('Content not found.', 404);
        }

        $content = $disk->get($path);
        $updatedAt = Carbon::createFromTimestamp($disk->lastModified($path), config('app.timezone'))->toDateTimeString();
        $title = Str::title(str_replace(['_', '-'], ' ', $slug));

        return $this->success([
            'slug' => $slug,
            'title' => $title,
            'content_html' => $content,
            'updated_at' => $updatedAt,
        ], 'Content retrieved successfully');
    }
}
