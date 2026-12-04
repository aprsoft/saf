<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use Illuminate\Contracts\Support\Arrayable;

final class DteResponse implements Arrayable
{
    public function __construct(
        public readonly bool $accepted,
        public readonly ?string $message = null,
        public readonly ?int $statusCode = null,
        public readonly array $data = [],
        public readonly array $errors = [],
        public readonly ?int $current_page = null,
        public readonly ?int $last_page = null,
        public readonly ?int $total = null,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
