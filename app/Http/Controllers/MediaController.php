<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\InventoryItem;
use App\Models\Kosha;
use App\Models\Media;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WarehouseTask;
use App\Support\Photos;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens a photo of the internal system. The route needs a signed-in user (FSD §7.2);
 * which roles may see which owner's photos is added by the stories that own them.
 */
class MediaController extends Controller
{
    /** What the warehouse keeper may open: his tasks, the things they hold and the staff's own photos; never a booking's (BR-004, US-056). */
    private const WAREHOUSE = [WarehouseTask::class, InventoryItem::class, Product::class, Kosha::class, User::class, Purchase::class];

    public function __invoke(Media $media): Response
    {
        abort_if(auth()->user()?->role === Role::WH && ! in_array($media->owner_type, self::WAREHOUSE, true), 403);
        abort_unless(Storage::disk($media->disk())->exists($media->path), 404);

        return Photos::response($media->disk(), $media->path, ['Cache-Control' => 'private, max-age=86400']);
    }
}
