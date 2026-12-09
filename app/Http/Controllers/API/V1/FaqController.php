<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\BotFaq;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    use ApiResponse;

    /**
     * List published FAQs for in-app channel.
     *
     * Supports optional ?category= filter and ?search= keyword filter.
     * Returns grouped-by-category structure for easy rendering in mobile.
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);
        $category  = $request->query('category');
        $search    = $request->query('search');

        $query = BotFaq::published()
            ->forChannel('in_app')
            ->forCompany($companyId ?: null)
            ->orderBy('priority', 'desc')
            ->orderBy('id');

        if ($category) {
            $query->where('category', $category);
        }

        if ($search) {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('question', 'like', $term)
                  ->orWhere('answer', 'like', $term);
            });
        }

        $faqs = $query->select(['id', 'category', 'question', 'answer', 'tags', 'priority'])
            ->get()
            ->map(fn(BotFaq $faq) => [
                'id'       => $faq->id,
                'category' => $faq->category,
                'question' => $faq->question,
                'answer'   => $faq->answer,
                'tags'     => $faq->tags ?? [],
            ]);

        // Group by category for mobile rendering
        $grouped = $faqs
            ->groupBy('category')
            ->map(fn($items, $cat) => [
                'category' => $cat ?? 'General',
                'faqs'     => $items->values(),
            ])
            ->values();

        $categories = BotFaq::published()
            ->forChannel('in_app')
            ->forCompany($companyId ?: null)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return $this->success([
            'categories' => $categories,
            'grouped'    => $grouped,
            'total'      => $faqs->count(),
        ]);
    }

    /**
     * Get a single FAQ by ID.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $companyId = (int) ($request->attributes->get('company_id') ?? 0);

        $faq = BotFaq::published()
            ->forChannel('in_app')
            ->forCompany($companyId ?: null)
            ->select(['id', 'category', 'question', 'answer', 'tags'])
            ->find($id);

        if (! $faq) {
            return $this->error('FAQ not found.', 404);
        }

        return $this->success([
            'id'       => $faq->id,
            'category' => $faq->category,
            'question' => $faq->question,
            'answer'   => $faq->answer,
            'tags'     => $faq->tags ?? [],
        ]);
    }
}
