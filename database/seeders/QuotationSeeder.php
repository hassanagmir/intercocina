<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Client;
use App\Models\Discount;
use App\Models\Family;
use App\Models\Quote;
use App\Models\Tariff;
use App\Services\QuoteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class QuotationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            Permission::findOrCreate('manage_quotes', 'web');
            $root = ArticleCategory::firstOrCreate(['title' => 'Kitchen components', 'parent_id' => null]);
            $category = ArticleCategory::firstOrCreate(['title' => 'Cabinet fronts', 'parent_id' => $root->id]);
            $family = Family::firstOrCreate(['code' => 'Q-FRONT'], ['title' => 'Cabinet fronts']);
            Family::firstOrCreate(['code' => 'Q-PANEL'], ['title' => 'Decorative panels']);
            $article = Article::firstOrCreate(['reference' => 'Q-FRONT-WH-720'], [
                'designation' => 'White cabinet front 720 x 600 mm', 'name' => 'Classic white',
                'price' => 150, 'color' => 'White', 'height' => 720, 'width' => 600, 'depth' => 18,
                'thickness' => 18, 'edge_banding' => 'ABS 1 mm', 'family_id' => $family->id,
                'category_id' => $category->id, 'description' => 'Durable cabinet front with a satin finish.',
            ]);
            $oak = Article::firstOrCreate(['reference' => 'Q-FRONT-OAK-720'], ['designation' => 'Oak cabinet front 720 x 600 mm', 'price' => 195, 'family_id' => $family->id, 'category_id' => $category->id]);
            $tariff = Tariff::firstOrCreate(['reference' => $article->reference], ['title' => 'Installation', 'type' => 'service', 'designation' => 'Cabinet installation per hour', 'price' => 80]);
            $oakTariff = Tariff::firstOrCreate(['reference' => $oak->reference], ['title' => 'Local delivery', 'type' => 'delivery', 'designation' => 'Local delivery service', 'price' => 120]);
            $client = Client::firstOrCreate(['email' => 'atlas-quotation@example.invalid'], ['code' => 'Q-CLIENT-001', 'name' => 'Atlas Kitchen Studio', 'password' => Str::random(48)]);
            Client::firstOrCreate(['email' => 'coastal-quotation@example.invalid'], ['code' => 'Q-CLIENT-002', 'name' => 'Coastal Interiors', 'password' => Str::random(48)]);
            Discount::firstOrCreate(['client_id' => $client->id, 'family_id' => $family->id], ['percentage' => 10]);
            if (! Quote::withTrashed()->where('notes', 'Quotation sample data')->exists()) {
                app(QuoteService::class)->save(['client_id' => $client->id, 'quote_date' => today()->toDateString(), 'valid_until' => today()->addDays(30)->toDateString(), 'notes' => 'Quotation sample data', 'lines' => [
                    ['article_id' => $article->id, 'tariff_id' => $tariff->id, 'quantity' => 4], ['article_id' => $oak->id, 'tariff_id' => $oakTariff->id, 'quantity' => 2],
                ]]);
            }
        });
    }
}
