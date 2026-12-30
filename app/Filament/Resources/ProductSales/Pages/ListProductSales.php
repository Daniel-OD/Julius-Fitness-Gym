<?php

namespace App\Filament\Resources\ProductSales\Pages;

use App\Filament\Resources\ProductSales\ProductSaleResource;
use Filament\Resources\Pages\ListRecords;

class ListProductSales extends ListRecords
{
    protected static string $resource = ProductSaleResource::class;
}
