<?php

namespace App\Http\Controllers;

use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    private const SEARCH_LIMIT = 10;

    /**
     * JSON search by name or email for the customer picker.
     */
    public function search(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Customer::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::SEARCH_LIMIT)
            ->get();

        return CustomerResource::collection($customers);
    }
}
