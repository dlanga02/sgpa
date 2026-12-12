<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $items = Complaint::with(['customer:id,customer_code,full_name', 'assignee:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assigned_to', $request->user()->id))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($w) use ($request) {
                    $w->where('protocol', 'like', '%' . $request->q . '%')
                        ->orWhereHas('customer', fn ($c) => $c->search($request->q));
                });
            })
            ->orderByRaw("CASE WHEN status IN ('aberta','em_analise') THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('complaints.index', ['items' => $items]);
    }

    public function create(Request $request)
    {
        $customer = ($id = $request->old('customer_id') ?? $request->query('customer')) ? Customer::find($id) : null;

        return view('complaints.form', [
            'selected' => $customer ? [
                'id'       => $customer->id,
                'title'    => $customer->customer_code . ' · ' . $customer->full_name,
                'subtitle' => $customer->neighborhood ?: '',
            ] : null,
            'types'    => Complaint::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'   => ['required', 'exists:customers,id'],
            'connection_id' => ['nullable', 'exists:water_connections,id'],
            'type'          => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'description'   => ['required', 'string', 'max:3000'],
            'attachment'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ], [
            'customer_id.required' => 'Escolha o consumidor.',
            'description.required' => 'Descreva a reclamação.',
            'attachment.mimes'     => 'O anexo deve ser uma imagem (JPG ou PNG) ou um PDF.',
            'attachment.max'       => 'O anexo não pode ter mais de 4 MB.',
        ]);

        $complaint = Complaint::create([
            'protocol'        => 'TMP-' . bin2hex(random_bytes(8)),
            'customer_id'     => $data['customer_id'],
            'connection_id'   => $data['connection_id'] ?? null,
            'type'            => $data['type'],
            'description'     => $data['description'],
            'status'          => 'aberta',
            'source'          => 'interna',
            'created_by'      => $request->user()->id,
            'attachment_path' => $request->file('attachment')?->store('complaints', 'public'),
        ]);

        $complaint->update(['protocol' => 'REC-' . now()->format('Y') . '-' . str_pad((string) $complaint->id, 6, '0', STR_PAD_LEFT)]);

        AuditService::log('reclamacao.criada', $complaint, [], $complaint->only(['protocol', 'customer_id', 'type']));

        NotificationService::notify($complaint->customer_id, 'reclamacao_registada', 'Reclamação registada ' . $complaint->protocol,
            'A sua reclamação foi registada com o protocolo ' . $complaint->protocol . '. Será analisada em breve.', ['complaint_id' => $complaint->id]);

        return redirect()->route('complaints.show', $complaint)->with('status', "Reclamação registada com o protocolo {$complaint->protocol}.");
    }

    public function show(Complaint $complaint)
    {
        $complaint->load(['customer', 'connection', 'assignee', 'creator']);

        return view('complaints.show', [
            'item'     => $complaint,
            'staff'    => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => Complaint::STATUSES,
        ]);
    }

    public function update(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'status'      => ['required', Rule::in(array_keys(Complaint::STATUSES))],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'resolution'  => ['nullable', 'string', 'max:3000'],
        ]);

        if (in_array($data['status'], Complaint::CLOSING, true) && trim((string) ($data['resolution'] ?? '')) === '') {
            return back()->withInput()->with('error', 'Para fechar a reclamação, escreva a resolução ou o motivo.');
        }

        $old = $complaint->only(['status', 'assigned_to', 'resolution']);

        $complaint->update([
            'status'      => $data['status'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'resolution'  => $data['resolution'] ?? null,
            'closed_at'   => in_array($data['status'], Complaint::CLOSING, true) ? ($complaint->closed_at ?? now()) : null,
        ]);

        AuditService::log('reclamacao.actualizada', $complaint, $old, $complaint->only(['status', 'assigned_to', 'resolution']));

        if ($old['status'] !== $data['status']) {
            NotificationService::notify($complaint->customer_id, 'reclamacao_actualizada', 'Reclamação ' . $complaint->protocol,
                'A sua reclamação passou a: ' . Complaint::STATUSES[$data['status']] . '.' . (! empty($data['resolution']) ? ' ' . $data['resolution'] : ''),
                ['complaint_id' => $complaint->id]);
        }

        return back()->with('status', 'Reclamação actualizada.');
    }

    public function attachment(Complaint $complaint)
    {
        abort_unless($complaint->attachment_path && Storage::disk('public')->exists($complaint->attachment_path), 404);

        return Storage::disk('public')->response($complaint->attachment_path);
    }
}
