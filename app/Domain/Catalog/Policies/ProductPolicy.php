<?php

namespace App\Domain\Catalog\Policies;

use App\Domain\Catalog\Models\Product;
use App\Domain\Sellers\Models\Vendor;
use App\Domain\Sellers\Policies\VendorPolicy;
use App\Models\User;

final class ProductPolicy
{
    public function __construct(
        private readonly VendorPolicy $vendorPolicy,
    ) {}

    public function viewAny(User $user, Vendor $vendor): bool
    {
        return $this->vendorPolicy->manageCatalog($user, $vendor);
    }

    public function create(User $user, Vendor $vendor): bool
    {
        return $this->vendorPolicy->manageCatalog($user, $vendor);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->vendorPolicy->manageCatalog($user, $product->vendor);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->vendorPolicy->manageCatalog($user, $product->vendor);
    }
}
