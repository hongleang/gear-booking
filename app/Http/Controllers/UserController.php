<?php

namespace App\Http\Controllers;

use App\Data\UserIndexFilters;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = UserIndexFilters::validateAndCreate($request);

        $users = User::query()
            ->when($filters->search !== '', function ($query) use ($filters): void {
                $term = '%'.addcslashes($filters->search, '%_\\').'%';

                $query->where(function ($query) use ($term): void {
                    $query->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy($filters->sort, $filters->direction->value)
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        return Inertia::render('users/Index', [
            'users' => UserResource::collection($users),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('users/Create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create([
            ...$request->validated(),
            'password' => Str::password(32),
        ]);

        Password::sendResetLink(['email' => $user->email]);

        return to_route('users.show', $user)
            ->with('success', 'User created. A password reset link has been sent.');
    }

    public function show(User $user): Response
    {
        Gate::authorize('view', $user);

        return Inertia::render('users/Show', [
            'user' => new UserResource($user),
        ]);
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        return Inertia::render('users/Edit', [
            'user' => new UserResource($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->validated());

        return to_route('users.show', $user)->with('success', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return to_route('users.index')->with('success', 'User deleted.');
    }
}
