<?php

namespace App\Http\Controllers;

use App\Models\BotFaq;
use App\Models\BotFaqAnswerLog;
use App\Services\Bot\FaqAnswerService;
use Illuminate\Http\Request;

class BotFaqAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = BotFaq::query();

        if ($request->filled('q')) {
            $term = '%' . $request->string('q')->toString() . '%';
            $query->where(function ($q) use ($term) {
                $q->where('question', 'like', $term)
                    ->orWhere('answer', 'like', $term)
                    ->orWhere('category', 'like', $term);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->string('channel')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        $faqs = $query
            ->orderByDesc('priority')
            ->latest()
            ->paginate(25)
            ->appends($request->query());

        $categories = BotFaq::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $recentUnanswered = BotFaqAnswerLog::query()
            ->where('source', 'unanswered')
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.bot_faqs.index', compact('faqs', 'categories', 'recentUnanswered'));
    }

    public function create()
    {
        $faq = new BotFaq([
            'status' => 'published',
            'channel' => 'both',
            'priority' => 0,
        ]);

        return view('admin.bot_faqs.create', compact('faq'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['company_id'] = auth()->user()->company_id ?? null;
        $data['created_by_staff_id'] = auth()->id();
        $data['updated_by_staff_id'] = auth()->id();

        BotFaq::create($data);

        return redirect()
            ->route('admin.bot-faqs.index')
            ->with('success', 'FAQ saved.');
    }

    public function edit(BotFaq $botFaq)
    {
        $faq = $botFaq;

        return view('admin.bot_faqs.edit', compact('faq'));
    }

    public function update(Request $request, BotFaq $botFaq)
    {
        $data = $this->validatedData($request);
        $data['updated_by_staff_id'] = auth()->id();

        $botFaq->update($data);

        return redirect()
            ->route('admin.bot-faqs.index')
            ->with('success', 'FAQ updated.');
    }

    public function destroy(BotFaq $botFaq)
    {
        $botFaq->delete();

        return redirect()
            ->route('admin.bot-faqs.index')
            ->with('success', 'FAQ deleted.');
    }

    public function preview(Request $request, FaqAnswerService $faqAnswers)
    {
        $request->validate([
            'question' => ['required', 'string', 'max:1000'],
            'channel' => ['nullable', 'string', 'in:whatsapp,in_app,both'],
        ]);

        $channel = $request->input('channel', 'whatsapp');
        if ($channel === 'both') {
            $channel = 'whatsapp';
        }

        $result = $faqAnswers->answer(
            $request->input('question'),
            $channel,
            auth()->user()->company_id ?? null,
            'admin-preview',
            null,
            false,
            false
        );

        return redirect()
            ->route('admin.bot-faqs.index')
            ->withInput($request->only('question', 'channel'))
            ->with('preview_result', $result);
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:5000'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'string', 'max:2000'],
            'alternative_questions' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'string', 'in:draft,published'],
            'channel' => ['required', 'string', 'in:both,whatsapp,in_app'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'source_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $validated['tags'] = $this->splitCsv($validated['tags'] ?? null);
        $validated['alternative_questions'] = $this->splitLines($validated['alternative_questions'] ?? null);
        $validated['priority'] = (int) ($validated['priority'] ?? 0);

        return $validated;
    }

    private function splitCsv(?string $value): array
    {
        if (! $value) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn(string $item) => trim($item),
            explode(',', $value)
        )));
    }

    private function splitLines(?string $value): array
    {
        if (! $value) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn(string $item) => trim($item),
            preg_split('/\r\n|\r|\n/', $value) ?: []
        )));
    }
}
