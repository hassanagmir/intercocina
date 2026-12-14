<?php

namespace App\Filament\Resources\Quotes;

use App\Enums\QuoteStatus;
use App\Models\Article;
use App\Models\Client;
use App\Models\Quote;
use App\Models\Tariff;
use App\Services\QuotePricingService;
use App\Services\QuoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use UnitEnum;

class QuoteResource extends Resource
{
    protected static ?string $modelLabel = 'Devis';

    protected static ?string $pluralModelLabel = 'Devis';

    protected static ?string $model = Quote::class;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes';

    protected static ?string $recordTitleAttribute = 'quote_number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('client_id')->label('Client')->relationship('client', 'name')
                ->getOptionLabelFromRecordUsing(fn (Client $record) => $record->getFilamentName().' — '.$record->email)
                ->searchable(['name', 'first_name', 'last_name', 'email', 'code'])->preload()->required()->live()
                ->afterStateUpdated(function (Get $get, Set $set) {
                    $client = Client::find($get('client_id'));
                    $lines = $get('lines') ?? [];
                    foreach ($lines as &$line) {
                        $line['discount_percent'] = $client ? app(QuotePricingService::class)->resolveDiscount($client, Article::find($line['article_id'] ?? null)) : 0;
                    }
                    $set('lines', $lines);
                }),
            DatePicker::make('quote_date')->label('Date du devis')->required()->default(today()),
            DatePicker::make('valid_until')->label('Valable jusqu’au')->afterOrEqual('quote_date'),
            Select::make('status')->label('Statut')->options(QuoteStatus::class)->default('draft')->disabled()->dehydrated(false),
            Textarea::make('notes')->label('Notes')->maxLength(10000)->columnSpanFull(),
            Repeater::make('lines')->label('Lignes du devis')->schema([
                Hidden::make('id'),
                Select::make('article_id')->label('Article')
                    ->options(fn () => Article::query()->limit(50)->get()->mapWithKeys(fn (Article $article) => [$article->id => self::articleLabel($article)]))
                    ->getSearchResultsUsing(fn (string $search) => Article::where(fn ($q) => $q->where('reference', 'like', "%{$search}%")->orWhere('designation', 'like', "%{$search}%"))->limit(50)->get()->mapWithKeys(fn (Article $article) => [$article->id => self::articleLabel($article)]))
                    ->getOptionLabelUsing(fn ($value) => ($article = Article::find($value)) ? self::articleLabel($article) : null)
                    ->searchable()->live()->required()->columnSpan(2)
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::snapshotArticle($get, $set)),
                Select::make('tariff_id')->label('Tarif')->nullable()->searchable()->live()
                    ->placeholder('Utiliser le prix de l’article')
                    ->visible(fn (Get $get) => Article::whereKey($get('article_id'))->whereHas('tariffs')->exists())
                    ->options(fn (Get $get) => Article::find($get('article_id'))?->tariffs()->get()->mapWithKeys(fn (Tariff $tariff) => [$tariff->id => $tariff->reference.' - '.$tariff->title.' ('.$tariff->price.' MAD)']) ?? [])
                    ->getOptionLabelUsing(fn ($value) => ($tariff = Tariff::find($value)) ? $tariff->reference.' - '.$tariff->title : null)
                    ->rules(fn (Get $get) => [Rule::exists('tariffs', 'id')->where('reference', Article::find($get('article_id'))?->reference)])
                    ->helperText('Facultatif. Laissez vide pour utiliser le prix de l’article ou sélectionnez un tarif pour appliquer son prix.')
                    ->afterStateUpdated(fn (Get $get, Set $set) => self::snapshotTariff($get, $set)),
                TextInput::make('reference')->label('Référence')->disabled()->dehydrated(false),
                TextInput::make('designation')->label('Désignation')->disabled()->dehydrated(false),
                TextInput::make('unit_price')->label('Prix unitaire')->numeric()->disabled()->dehydrated(false),
                ...array_map(fn ($dimension) => TextInput::make($dimension)->label(__('admin.fields.'.$dimension).' (mm)')->numeric()->minValue(0)->maxValue(99999999.99)->step(0.01), ['height', 'width', 'depth', 'thickness']),
                TextInput::make('quantity')->label('Quantité')->numeric()->minValue(0.001)->maxValue(999999999.999)->step(0.001)->default(1)->required()->live(debounce: 300),
                TextInput::make('discount_percent')->label('Remise (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->default(0)->required()->live(debounce: 300),
                TextInput::make('tax_rate')->label('TVA (%)')->numeric()->minValue(0)->maxValue(100)->step(0.01)->default(20)->required()->live(debounce: 300),
                Placeholder::make('line_total')->label('Total de la ligne HT')->content(fn (Get $get) => number_format(self::previewLine($get()), 2).' MAD'),
            ])->columns(3)->minItems(1)->maxItems(100)->defaultItems(1)->reorderable()->live()->columnSpanFull()
                ->disabled(fn (?Quote $record) => $record && $record->status !== QuoteStatus::Draft),
            Section::make('Totaux')->schema([
                Placeholder::make('total_excl_tax')->label('Total HT')->content(fn (Get $get) => self::previewTotals($get('lines') ?? [])['subtotal'].' MAD'),
                Placeholder::make('total_tax')->label('Total TVA')->content(fn (Get $get) => self::previewTotals($get('lines') ?? [])['tax'].' MAD'),
                Placeholder::make('total_incl_tax')->label('Total TTC')->content(fn (Get $get) => self::previewTotals($get('lines') ?? [])['total'].' MAD'),
            ])->columns(3)->columnSpanFull(),
        ])->columns(2);
    }

    private static function articleLabel(Article $article): string
    {
        $dimensions = $article->height !== null && $article->width !== null ? ' ('.$article->height.' x '.$article->width.' mm)' : '';

        return $article->reference.' - '.$article->designation.$dimensions;
    }

    private static function snapshotArticle(Get $get, Set $set): void
    {
        $article = Article::find($get('article_id'));
        $client = Client::find($get('../../client_id'));
        $set('id', null);
        $set('tariff_id', null);
        $set('unit_price', $article?->price);
        $set('reference', $article?->reference);
        $set('designation', $article?->designation);
        foreach (['height', 'width', 'depth', 'thickness'] as $dimension) {
            $set($dimension, $article?->$dimension);
        }
        $set('discount_percent', $client && $article ? app(QuotePricingService::class)->resolveDiscount($client, $article) : 0);
    }

    private static function snapshotTariff(Get $get, Set $set): void
    {
        $article = Article::find($get('article_id'));
        $tariff = $article?->tariffs()->find($get('tariff_id'));
        $set('id', null);
        $set('unit_price', $tariff?->price ?? $article?->price);
    }

    private static function previewLine(array $line): float
    {
        foreach (['quantity', 'unit_price', 'discount_percent'] as $key) {
            if (isset($line[$key]) && ! is_numeric($line[$key])) {
                return 0;
            }
        }

        return (float) QuotePricingService::lineTotal((string) ($line['quantity'] ?? 0), (string) ($line['unit_price'] ?? 0), (string) ($line['discount_percent'] ?? 0));
    }

    private static function previewTotals(array $lines): array
    {
        $subtotal = 0;
        $tax = 0;
        foreach ($lines as $line) {
            $amount = self::previewLine($line);
            $subtotal += $amount;
            $tax += round($amount * (is_numeric($line['tax_rate'] ?? null) ? $line['tax_rate'] : 0) / 100, 2);
        }

        return ['subtotal' => number_format($subtotal, 2), 'tax' => number_format($tax, 2), 'total' => number_format($subtotal + $tax, 2)];
    }

    public static function actions(): array
    {
        return [
            Action::make('duplicate')->label('Dupliquer')->authorize('duplicate')->requiresConfirmation()->action(function (Quote $record, $livewire) {
                $copy = app(QuoteService::class)->duplicate($record);
                $livewire->redirect(self::getUrl('edit', ['record' => $copy]));
            }),
            ...array_map(fn (QuoteStatus $status) => Action::make('mark_'.$status->value)->label('Marquer comme : '.$status->getLabel())->color($status->getColor())
                ->visible(fn (Quote $record) => Gate::allows('transition', $record) && $record->status->canTransitionTo($status))->requiresConfirmation()
                ->action(fn (Quote $record) => app(QuoteService::class)->transition($record, $status)), [QuoteStatus::Sent, QuoteStatus::Accepted, QuoteStatus::Rejected, QuoteStatus::Expired]),
            Action::make('download_pdf')->label('Télécharger le PDF')->authorize('view')->action(function (Quote $record) {
                $pdf = Pdf::loadView('quotes.pdf', ['quote' => $record->load(['client', 'lines'])]);

                return response()->streamDownload(fn () => print ($pdf->output()), $record->quote_number.'.pdf');
            }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('quote_number')->label('Numéro de devis')->searchable()->sortable(), TextColumn::make('client.name')->label('Client')->searchable()->sortable(),
            TextColumn::make('quote_date')->label('Date du devis')->date()->sortable(), TextColumn::make('status')->label('Statut')->badge()->sortable(),
            TextColumn::make('total_excl_tax')->label('Total HT')->money('MAD')->sortable(), TextColumn::make('total_tax')->label('Total TVA')->money('MAD')->sortable(), TextColumn::make('total_incl_tax')->label('Total TTC')->money('MAD')->sortable(),
        ])->filters([
            SelectFilter::make('status')->label('Statut')->options(QuoteStatus::class),
            SelectFilter::make('client')->label('Client')->relationship('client', 'name')
                ->getOptionLabelFromRecordUsing(fn (Client $record) => $record->getFilamentName().' — '.$record->email)
                ->searchable(['name', 'first_name', 'last_name', 'email', 'code']),
            Filter::make('quote_date')->label('Date du devis')->schema([DatePicker::make('from')->label('Du'), DatePicker::make('until')->label('Au')])->query(fn (Builder $query, array $data) => $query->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('quote_date', '>=', $date))->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('quote_date', '<=', $date))),
        ])->defaultSort('id', 'desc')->recordActions([ViewAction::make(), EditAction::make(), ...self::actions(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListQuotes::route('/'), 'create' => Pages\CreateQuote::route('/create'), 'view' => Pages\ViewQuote::route('/{record}'), 'edit' => Pages\EditQuote::route('/{record}/edit')];
    }
}
