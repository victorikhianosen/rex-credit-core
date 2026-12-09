<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BotFaq extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'category',
        'question',
        'answer',
        'alternative_questions',
        'tags',
        'status',
        'channel',
        'priority',
        'source_url',
        'created_by_staff_id',
        'updated_by_staff_id',
    ];

    protected $casts = [
        'alternative_questions' => 'array',
        'tags' => 'array',
        'priority' => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeForChannel(Builder $query, string $channel): Builder
    {
        return $query->whereIn('channel', ['both', $channel]);
    }

    public function scopeForCompany(Builder $query, ?int $companyId): Builder
    {
        return $query->where(function (Builder $q) use ($companyId) {
            $q->whereNull('company_id');

            if ($companyId !== null) {
                $q->orWhere('company_id', $companyId);
            }
        });
    }
}
