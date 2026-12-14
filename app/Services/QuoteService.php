<?php

namespace App\Services;

use App\Enums\QuoteStatus;
use App\Models\Article;
use App\Models\Client;
use App\Models\Quote;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    public function __construct(private QuotePricingService $pricing) {}

    public function save(array $data, ?Quote $quote = null): Quote
    {
        return DB::transaction(function () use ($data, $quote) {
            if ($quote) {
                $quote = Quote::lockForUpdate()->findOrFail($quote->id);
                if ($quote->status !== QuoteStatus::Draft) {
                    throw ValidationException::withMessages(['quote' => 'Only draft quotes may be edited.']);
                }
            }
            $client = Client::findOrFail($data['client_id'] ?? $quote?->client_id);
            $header = array_intersect_key($data, array_flip(['client_id', 'quote_date', 'valid_until', 'notes']));
            if ($quote) {
                $quote->update($header);
            } else {
                $quote = Quote::create([...$header, 'created_by' => auth()->id()]);
            }
            if (array_key_exists('lines', $data)) {
                $existingLines = $quote->lines()->get()->keyBy('id');
                // The quote row lock serializes replacement and status changes.
                $quote->lines()->delete();
                foreach (array_values($data['lines']) as $index => $lineData) {
                    if (empty($lineData['article_id'])) {
                        throw ValidationException::withMessages(['lines' => 'An article is required for every line.']);
                    }
                    $article = Article::findOrFail($lineData['article_id']);
                    $tariff = ! empty($lineData['tariff_id']) ? $article->tariffs()->find($lineData['tariff_id']) : null;
                    if (! empty($lineData['tariff_id']) && ! $tariff) {
                        throw ValidationException::withMessages(['lines' => 'The selected tariff is not linked to this article.']);
                    }
                    $line = $this->pricing->snapshotLine($client, $article, $tariff, $lineData);
                    if (! empty($lineData['id'])) {
                        $existing = $existingLines->get($lineData['id']);
                        if (! $existing || $existing->article_id != $line->article_id || $existing->tariff_id != $line->tariff_id) {
                            throw ValidationException::withMessages(['lines' => 'The existing line must belong to this quote and use the same source.']);
                        }
                        $line->reference = $existing->reference;
                        $line->designation = $existing->designation;
                        $line->unit_price = $existing->unit_price;
                        $line->tariff_reference = $existing->tariff_reference;
                        $line->tariff_designation = $existing->tariff_designation;
                        foreach (['height', 'width', 'depth', 'thickness'] as $dimension) {
                            if (! array_key_exists($dimension, $lineData)) {
                                $line->$dimension = $existing->$dimension;
                            }
                        }
                    }
                    $line->line_number = $index + 1;
                    $quote->lines()->save($line);
                }
            }
            $quote->recalculateTotals();

            return $quote->fresh(['client', 'lines']);
        }, 3);
    }

    public function transition(Quote $quote, QuoteStatus $status): Quote
    {
        return DB::transaction(function () use ($quote, $status) {
            $quote = Quote::lockForUpdate()->findOrFail($quote->id);
            if ($status === QuoteStatus::Sent && ! $quote->lines()->exists()) {
                throw ValidationException::withMessages(['lines' => 'A quote must have lines before sending.']);
            }
            $quote->update(['status' => $status]);

            return $quote->fresh(['client', 'lines']);
        });
    }

    public function duplicate(Quote $original): Quote
    {
        return DB::transaction(function () use ($original) {
            $original = Quote::lockForUpdate()->findOrFail($original->id);
            $quote = Quote::create(['client_id' => $original->client_id, 'quote_date' => today('Africa/Casablanca'), 'notes' => $original->notes, 'created_by' => auth()->id()]);
            foreach ($original->lines as $line) {
                $copy = $line->replicate(['quote_id']);
                $quote->lines()->save($copy);
            }
            $quote->recalculateTotals();

            return $quote->fresh(['client', 'lines']);
        });
    }
}
