<?php

declare(strict_types=1);

namespace Ecourier\Enums;

enum DocumentType: string
{
    case ApplicationResponse = 'ApplicationResponse';
    case Catalogue = 'Catalogue';
    case CatalogueDeletion = 'CatalogueDeletion';
    case CatalogueItemSpecificationUpdate = 'CatalogueItemSpecificationUpdate';
    case CataloguePricingUpdate = 'CataloguePricingUpdate';
    case CatalogueRequest = 'CatalogueRequest';
    case CreditNote = 'CreditNote';
    case Invoice = 'Invoice';
    case Order = 'Order';
    case OrderCancellation = 'OrderCancellation';
    case OrderChange = 'OrderChange';
    case OrderResponse = 'OrderResponse';
    case OrderResponseSimple = 'OrderResponseSimple';
    case Reminder = 'Reminder';
    case Statement = 'Statement';
    case UtilityStatement = 'UtilityStatement';
    case Other = 'Other';
}
