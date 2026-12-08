<?php

namespace App\Services;

use App\Models\Article;
use App\Models\QuoteLine;
use App\Models\Tariff;
use App\Models\User;

class QuotePricingService
{
    public function resolveDiscount(User $client, ?Article $article): string
    {
        return $article ? (string) ($client->discounts()->where('family_id', $article->family_id)->value('percentage') ?? '0.00') : '0.00';
    }

    public function snapshotLine(User $client, Article $article, ?Tariff $tariff = null, array $data = []): QuoteLine
    {
        return new QuoteLine([
            'article_id' => $article->id,
            'tariff_id' => $tariff?->id,
            'reference' => $article->reference,
            'designation' => $article->designation,
            'tariff_reference' => $tariff?->reference,
            'tariff_designation' => $tariff?->designation,
            'unit_price' => $tariff?->price ?? $article->price,
            ...collect(['height', 'width', 'depth', 'thickness'])->mapWithKeys(fn ($field) => [$field => array_key_exists($field, $data) ? $data[$field] : $article->$field])->all(),
            'quantity' => $data['quantity'] ?? 1,
            'discount_percent' => $data['discount_percent'] ?? $this->resolveDiscount($client, $article),
            'tax_rate' => $data['tax_rate'] ?? 20,
        ]);
    }

    public static function roundMoney(string $amount): string
    {
        return bcadd($amount, bccomp($amount, '0', 6) >= 0 ? '0.005' : '-0.005', 2);
    }

    public static function lineTotal(string $quantity, string $price, string $discount): string
    {
        return self::roundMoney(bcmul(bcmul($quantity, $price, 8), bcsub('1', bcdiv($discount, '100', 8), 8), 8));
    }
}
