<?php

namespace App\Filament\Resources;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Client;
use App\Models\Discount;
use App\Models\Family;
use App\Models\Tariff;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

abstract class QuotationCatalogueResource extends Resource
{
    public static function form(Schema $schema): Schema
    {
        $title = fn () => TextInput::make('title')->required()->maxLength(150);
        $reference = fn () => TextInput::make('reference')->required()->maxLength(50)->unique(ignoreRecord: true);
        $price = fn () => TextInput::make('price')->numeric()->minValue(0)->maxValue(9999999999.99)->default(0)->required();
        $fields = match (static::$model) {
            Family::class => [$title(), TextInput::make('code')->required()->maxLength(30)->unique(ignoreRecord: true)],
            ArticleCategory::class => [$title(), Select::make('parent_id')->relationship('parent', 'title', modifyQueryUsing: fn (Builder $query, ?ArticleCategory $record) => $query->when($record, fn ($query) => $query->whereKeyNot($record->id)))->searchable()->preload()],
            Article::class => [
                Section::make('Identity')->schema([$reference(), TextInput::make('designation')->required()->maxLength(255), TextInput::make('name')->maxLength(150), $price(), TextInput::make('color')->maxLength(255), Textarea::make('description')])->columns(2),
                Section::make('Dimensions')->schema([
                    ...array_map(fn ($dimension) => TextInput::make($dimension)->numeric()->minValue(0)->maxValue(99999999.99), ['height', 'width', 'depth', 'thickness']),
                    TextInput::make('edge_banding')->maxLength(100),
                ])->columns(3),
                Section::make('Classification')->schema([
                    Select::make('family_id')->relationship('family', 'title')->required()->searchable()->preload(),
                    Select::make('category_id')->relationship('category', 'title')->searchable()->preload(),
                ])->columns(2),
            ],
            Tariff::class => [
                $title(),
                Select::make('reference')->label('Reference')->relationship('article', 'reference')
                    ->getOptionLabelFromRecordUsing(fn (Article $record) => $record->reference.' - '.$record->designation)
                    ->searchable(['reference', 'designation'])->required()->unique(ignoreRecord: true)
                    ->helperText('Select the article reference. This tariff will appear automatically on its quote lines.'),
                TextInput::make('type')->required()->maxLength(50), TextInput::make('designation')->required()->maxLength(255), $price(), Textarea::make('description'),
            ],
            Client::class => [
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('code')->maxLength(255),
                TextInput::make('first_name')->maxLength(255), TextInput::make('last_name')->maxLength(255),
                TextInput::make('phone')->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')->password()->minLength(8)->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))->afterStateHydrated(fn ($component) => $component->state(null)),
            ],
            Discount::class => self::discountFields(),
        };

        return $schema->components($fields)->columns(1);
    }

    public static function discountFields(bool $withClient = true): array
    {
        return [
            ...($withClient ? [Select::make('client_id')->label('Client (user)')->relationship('client', 'name')
                ->getOptionLabelFromRecordUsing(fn (Client $record) => $record->getFilamentName().' — '.$record->email)
                ->required()->searchable(['name', 'first_name', 'last_name', 'email', 'code'])->preload()] : []),
            Select::make('family_id')->relationship('family', 'title')->required()->searchable()->preload()
                ->rules(fn ($get, $record, $livewire) => [Rule::unique('discounts', 'family_id')->where('client_id', $get('client_id') ?? (method_exists($livewire, 'getOwnerRecord') ? $livewire->getOwnerRecord()->id : null))->ignore($record?->id)]),
            TextInput::make('percentage')->required()->numeric()->minValue(0)->maxValue(100)->step(0.01),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->when(static::$model === Discount::class, fn ($query) => $query->whereNotNull('client_id'));
    }

    public static function table(Table $table): Table
    {
        $fields = match (static::$model) {
            Family::class => ['code', 'title'], ArticleCategory::class => ['title', 'parent.title'],
            Article::class => ['reference', 'designation', 'family.title', 'category.title', 'price'],
            Tariff::class => ['reference', 'title', 'type', 'price'], Client::class => ['code', 'name', 'email'],
            Discount::class => ['client.name', 'family.title', 'percentage'],
        };
        $filters = match (static::$model) {
            Article::class => [SelectFilter::make('family')->relationship('family', 'title'), SelectFilter::make('category')->relationship('category', 'title')],
            ArticleCategory::class => [SelectFilter::make('parent')->relationship('parent', 'title')],
            Discount::class => [
                SelectFilter::make('client')->relationship('client', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Client $record) => $record->getFilamentName().' — '.$record->email)
                    ->searchable(['name', 'first_name', 'last_name', 'email', 'code'])->preload(),
                SelectFilter::make('family')->relationship('family', 'title'),
            ],
            Tariff::class => [SelectFilter::make('type')->options(fn () => Tariff::query()->distinct()->pluck('type', 'type')->all())],
            default => [],
        };

        return $table->columns(array_map(fn ($field) => $field === 'price' ? TextColumn::make($field)->money('MAD')->sortable() : TextColumn::make($field)->searchable()->sortable(), $fields))
            ->filters($filters)->defaultSort('id', 'desc')->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
