<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Criação e reposição do acesso de um consumidor ao portal, a partir da ficha do consumidor. */
class PortalAccountController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ], [
            'email.required' => 'Indique o email que o consumidor vai usar para entrar.',
            'email.email'    => 'Indique um email válido.',
            'email.unique'   => 'Já existe uma conta com este email.',
        ]);

        if (User::where('customer_id', $customer->id)->exists()) {
            return back()->with('error', 'Este consumidor já tem acesso ao portal.');
        }

        $password = Str::password(10, symbols: false);

        $user = new User();
        $user->forceFill([
            'name'        => $customer->full_name,
            'email'       => $data['email'],
            'password'    => Hash::make($password),
            'is_active'   => true,
            'customer_id' => $customer->id,
        ])->save();

        $user->syncRoles(['Consumidor']);

        AuditService::log('portal.acesso_criado', $user, [], ['customer_id' => $customer->id, 'email' => $data['email']]);

        return back()->with('status', 'Acesso ao portal criado.')
            ->with('portal_email', $data['email'])
            ->with('portal_password', $password);
    }

    public function reset(Request $request, Customer $customer)
    {
        $user = User::where('customer_id', $customer->id)->firstOrFail();

        $password = Str::password(10, symbols: false);
        $user->forceFill(['password' => Hash::make($password)])->save();

        AuditService::log('portal.senha_reposta', $user, [], ['customer_id' => $customer->id]);

        return back()->with('status', 'Palavra-passe reposta.')
            ->with('portal_email', $user->email)
            ->with('portal_password', $password);
    }
}
