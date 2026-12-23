<?php

namespace App\Enums;

/** Booking line type (FSD §10 booking_items.line_type). */
enum LineType: string
{
    case Package = 'package';
    case Service = 'service';
    case Kosha = 'kosha';
    case InventoryItem = 'inventory_item';
    case Product = 'product';
    case ExternalItem = 'external_item';
    case OtherRequest = 'other_request';
}
