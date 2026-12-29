<?php

namespace App\Support\Search;

use App\Models\Kosha;
use App\Models\Package;
use App\Models\Service;

/** «الخدمات والكوشات والباقات» (FSD GEN-01, prototype): services, koshas, then packages, by name. A row shows the name and opens its form. */
final class CatalogueGroup extends NamedGroup
{
    protected const KINDS = [Service::class => 'cat02', Kosha::class => 'cat04', Package::class => 'cat06'];

    public function key(): string
    {
        return 'catalogue';
    }

    public function title(): string
    {
        return 'الخدمات والكوشات والباقات';
    }

    public function listScreen(): string
    {
        return 'CAT-01';
    }
}
