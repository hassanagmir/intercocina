<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderPayment;
use App\Enums\OrderStatusEnum;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Détails de la commande')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('code')
                            ->label('Code de commande')
                            ->copyable(),

                        TextEntry::make('type')
                            ->label('Type de commande')
                            ->placeholder('-'),

                        TextEntry::make('status')
                            ->label('Statut')
                            ->badge()
                            ->color(fn (OrderStatusEnum $state) => $state->getColor())
                            ->formatStateUsing(fn (OrderStatusEnum $state) => $state->getLabel()),

                        // TextEntry::make('payment')
                        //     ->label('Mode de paiement')
                        //     ->badge()
                        //     ->color(fn (OrderPayment $state) => $state->getColor())
                        //     ->formatStateUsing(fn (OrderPayment $state) => $state->getLabel()),

                        TextEntry::make('total_amount')
                            ->label('Montant total')
                            ->money('USD'),
                    ]),

                Section::make('Client et livraison')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user.name')
                            ->label('Client'),

                        TextEntry::make('shipping.name')
                            ->label('Mode de livraison')
                            ->placeholder('-'),

                        TextEntry::make('address.full_address')
                            ->label('Adresse de livraison')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Produits')
                    ->schema([
                        RepeatableEntry::make('products')
                            ->label('Articles commandés')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Produit'),

                                TextEntry::make('pivot.quantity')
                                    ->label('Quantité')
                                    ->numeric(),

                                TextEntry::make('pivot.price')
                                    ->label('Prix unitaire')
                                    ->money('USD'),

                                TextEntry::make('pivot.subtotal')
                                    ->label('Sous-total')
                                    ->money('USD'),
                            ]),
                    ]),

                Section::make('Dates')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Créé le')
                            ->dateTime()
                            ->placeholder('-'),

                        TextEntry::make('updated_at')
                            ->label('Modifié le')
                            ->dateTime()
                            ->placeholder('-'),
                    ]),
            ]);
    }
}
