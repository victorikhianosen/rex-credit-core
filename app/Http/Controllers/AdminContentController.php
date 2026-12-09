<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class AdminContentController extends Controller
{
    private string $baseDir = 'content';

    public function index()
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory($this->baseDir);

        $companyId = auth()->user()->company_id ?? null;
        if (!$companyId) {
            return redirect('/admin/index')->with('error', 'No company associated with user.');
        }

        $files = $disk->files($this->baseDir);
        $items = [];
        foreach ($files as $path) {
            if (!str_ends_with($path, '.html')) {
                continue;
            }
            $filename = pathinfo($path, PATHINFO_FILENAME);
            if (!str_starts_with($filename, $companyId . '__')) {
                continue;
            }
            $slug = substr($filename, strlen($companyId . '__'));
            $items[] = [
                'slug' => $slug,
                'updated_at' => Carbon::createFromTimestamp($disk->lastModified($path), config('app.timezone'))->toDateTimeString(),
            ];
        }

        usort($items, fn ($a, $b) => strcmp($a['slug'], $b['slug']));

        return view('admin.content.index', [
            'items' => $items,
        ]);
    }

    public function edit(string $slug)
    {
        $slug = strtolower($slug);
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            return redirect('/admin/content')->with('error', 'Invalid content slug.');
        }

        $companyId = auth()->user()->company_id ?? null;
        if (!$companyId) {
            return redirect('/admin/index')->with('error', 'No company associated with user.');
        }

        $disk = Storage::disk('local');
        $disk->makeDirectory($this->baseDir);

        $path = "{$this->baseDir}/{$companyId}__{$slug}.html";
        $content = $disk->exists($path) ? $disk->get($path) : '';

        return view('admin.content.edit', [
            'slug' => $slug,
            'content' => $content,
        ]);
    }

    public function update(Request $request, string $slug)
    {
        $slug = strtolower($slug);
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            return redirect('/admin/content')->with('error', 'Invalid content slug.');
        }

        $companyId = auth()->user()->company_id ?? null;
        if (!$companyId) {
            return redirect('/admin/index')->with('error', 'No company associated with user.');
        }

        $request->validate([
            'content' => 'nullable|string',
        ]);

        $disk = Storage::disk('local');
        $disk->makeDirectory($this->baseDir);

        $path = "{$this->baseDir}/{$companyId}__{$slug}.html";
        $disk->put($path, $request->input('content', ''));

        return redirect("/admin/content/{$slug}/edit")->with('success', 'Content updated successfully.');
    }

    public function view(string $slug)
    {
        $slug = strtolower($slug);
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            abort(404);
        }

        $companyId = auth()->user()->company_id ?? null;
        if (!$companyId) {
            abort(403);
        }

        $disk = Storage::disk('local');
        $path = "{$this->baseDir}/{$companyId}__{$slug}.html";

        if (!$disk->exists($path)) {
            abort(404);
        }

        return response($disk->get($path), 200)->header('Content-Type', 'text/html');
    }

    public function create(Request $request)
    {
        $request->validate([
            'slug' => ['required', 'regex:/^[a-zA-Z0-9_-]+$/'],
        ]);

        $slug = strtolower($request->input('slug'));
        return redirect("/admin/content/{$slug}/edit");
    }
}
