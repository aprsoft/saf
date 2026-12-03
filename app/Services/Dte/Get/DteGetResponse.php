<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

final class DteGetResponse
{
    public function __construct(
        public readonly bool $accepted,
        public readonly array $data = [],
        public readonly ?string $message = null,
        public readonly ?int $statusCode = null,
        public readonly ?int $current_page = null,
        public readonly ?int $last_page = null,
        public readonly ?int $total = null,
    ) {}
}
