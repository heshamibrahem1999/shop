<?php

namespace App\Application\Sellers\DTOs;

final readonly class CreateVendorData
{
    public function __construct(
        public string $name,
        public string $slug,
        public ?string $legalName = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $defaultCurrency = null,
    ) {}

    /** @param array{name:string,slug:string,legal_name?:?string,email?:?string,phone?:?string,default_currency?:?string} $data */
    public static function fromValidated(array $data): self
    {
        return new self(
            name: $data['name'],
            slug: $data['slug'],
            legalName: $data['legal_name'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            defaultCurrency: isset($data['default_currency'])
                ? strtoupper($data['default_currency'])
                : null,
        );
    }
}
