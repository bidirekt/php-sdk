<?php

declare(strict_types=1);

namespace Acme\Admin;

use Bidirekt\PhpSdk\BidirektRestProvider;

final class AdminController
{
    /**
     * @return list<AdminUser>
     */
    #[BidirektRestProvider(method: 'GET', path: '/admin/users', responses: [200 => [AdminUser::class]])]
    public function users(): array
    {
        return [];
    }
}
