<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const SUPER = 'Super Administrador';

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($request->filled('role'), fn ($q) => $q->role($request->role))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', (bool) $request->status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function create()
    {
        return view('users.form', [
            'user'  => new User(['is_active' => true]),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());

        $user = new User();
        $user->forceFill([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'password'  => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active'),
        ])->save();

        $user->syncRoles([$data['role']]);

        AuditService::log('utilizador.criado', $user, [], $user->only(['name', 'email', 'phone', 'is_active']) + ['role' => $data['role']]);

        return redirect()->route('users.index')->with('status', "Utilizador {$user->name} criado.");
    }

    public function edit(User $user)
    {
        $this->guardSuperAdmin($user);

        return view('users.form', [
            'user'  => $user,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->guardSuperAdmin($user);

        $data = $request->validate($this->rules($user), $this->messages());
        $old  = $user->only(['name', 'email', 'phone', 'is_active']) + ['role' => $user->getRoleNames()->first()];

        $isSelf = $user->is($request->user());

        $user->forceFill([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'] ?? null,
            'is_active' => $isSelf ? true : $request->boolean('is_active'),
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        // Ninguém altera o próprio perfil, para não perder o acesso por engano.
        if (! $isSelf) {
            $user->syncRoles([$data['role']]);
        }

        AuditService::log('utilizador.actualizado', $user, $old, $user->only(['name', 'email', 'phone', 'is_active']) + ['role' => $user->getRoleNames()->first()]);

        return redirect()->route('users.index')->with('status', 'Dados do utilizador guardados.');
    }

    public function toggle(Request $request, User $user)
    {
        $this->guardSuperAdmin($user);

        if ($user->is($request->user())) {
            return back()->with('error', 'Não pode desactivar a sua própria conta.');
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        AuditService::log($user->is_active ? 'utilizador.activado' : 'utilizador.desactivado', $user);

        return back()->with('status', $user->is_active
            ? "Conta de {$user->name} activada."
            : "Conta de {$user->name} desactivada.");
    }

    private function rules(?User $user = null): array
    {
        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone'     => ['nullable', 'string', 'max:30'],
            'role'      => [$user && $user->is(auth()->user()) ? 'nullable' : 'required', Rule::in($this->assignableRoles())],
            'password'  => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'role.in' => 'Escolha um perfil válido.',
        ];
    }

    /** Perfis que o utilizador autenticado pode atribuir. */
    private function assignableRoles(): array
    {
        $roles = Role::orderBy('id')->pluck('name')->all();

        return auth()->user()->hasRole(self::SUPER)
            ? $roles
            : array_values(array_diff($roles, [self::SUPER]));
    }

    private function guardSuperAdmin(User $target): void
    {
        if ($target->hasRole(self::SUPER) && ! auth()->user()->hasRole(self::SUPER)) {
            abort(403, 'Só um Super Administrador pode gerir esta conta.');
        }
    }
}
