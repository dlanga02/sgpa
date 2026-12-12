<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\DisconnectionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MeterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalAccountController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PortalProofController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProofController;
use App\Http\Controllers\ReadingController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReconnectionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SmsInboxController;
use App\Http\Controllers\SmsMessageController;
use App\Http\Controllers\TariffController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WaterConnectionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});


// Entrada dos SMS da entidade (reencaminhados pelo telemóvel). Protegida por código secreto, sem sessão nem CSRF.
Route::post('/api/sms/entrada', [SmsInboxController::class, 'store'])
    ->middleware('throttle:60,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->name('sms.inbox');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil/senha', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Consumidores (as rotas fixas vêm antes das que levam {customer})
    Route::middleware('can:customers.create')->group(function () {
        Route::get('/consumidores/novo', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('/consumidores', [CustomerController::class, 'store'])->name('customers.store');
    });
    Route::middleware('can:customers.view')->group(function () {
        Route::get('/api/consumidores/pesquisa', [CustomerController::class, 'lookup'])->name('customers.lookup');
        Route::get('/consumidores', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/consumidores/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });
    Route::middleware('can:customers.edit')->group(function () {
        Route::get('/consumidores/{customer}/editar', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('/consumidores/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });

    // Ligações de água
    Route::middleware('can:connections.create')->group(function () {
        Route::get('/ligacoes/nova', [WaterConnectionController::class, 'create'])->name('connections.create');
        Route::post('/ligacoes', [WaterConnectionController::class, 'store'])->name('connections.store');
    });
    Route::middleware('can:connections.view')->group(function () {
        Route::get('/api/ligacoes/pesquisa', [WaterConnectionController::class, 'lookup'])->name('connections.lookup');
        Route::get('/ligacoes', [WaterConnectionController::class, 'index'])->name('connections.index');
        Route::get('/ligacoes/{connection}', [WaterConnectionController::class, 'show'])->name('connections.show');
    });
    Route::middleware('can:connections.edit')->group(function () {
        Route::get('/ligacoes/{connection}/editar', [WaterConnectionController::class, 'edit'])->name('connections.edit');
        Route::put('/ligacoes/{connection}', [WaterConnectionController::class, 'update'])->name('connections.update');
    });

    // Contadores
    Route::middleware('can:meters.create')->group(function () {
        Route::get('/contadores/novo', [MeterController::class, 'create'])->name('meters.create');
        Route::post('/contadores', [MeterController::class, 'store'])->name('meters.store');
    });
    Route::middleware('can:meters.view')->group(function () {
        Route::get('/contadores', [MeterController::class, 'index'])->name('meters.index');
        Route::get('/contadores/{meter}', [MeterController::class, 'show'])->name('meters.show');
    });
    Route::middleware('can:meters.edit')->group(function () {
        Route::get('/contadores/{meter}/editar', [MeterController::class, 'edit'])->name('meters.edit');
        Route::put('/contadores/{meter}', [MeterController::class, 'update'])->name('meters.update');
        Route::post('/contadores/{meter}/retirar', [MeterController::class, 'retire'])->name('meters.retire');
        Route::patch('/contadores/{meter}/avaria', [MeterController::class, 'toggleFault'])->name('meters.fault');
    });

    // Tarifas
    Route::middleware('can:tariffs.create')->group(function () {
        Route::get('/tarifas/nova', [TariffController::class, 'create'])->name('tariffs.create');
        Route::post('/tarifas', [TariffController::class, 'store'])->name('tariffs.store');
    });
    Route::middleware('can:tariffs.view')->group(function () {
        Route::get('/tarifas', [TariffController::class, 'index'])->name('tariffs.index');
        Route::get('/tarifas/{tariff}', [TariffController::class, 'show'])->name('tariffs.show');
    });
    Route::middleware('can:tariffs.edit')->group(function () {
        Route::get('/tarifas/{tariff}/editar', [TariffController::class, 'edit'])->name('tariffs.edit');
        Route::put('/tarifas/{tariff}', [TariffController::class, 'update'])->name('tariffs.update');
    });

    // Leituras
    Route::middleware('can:readings.create')->group(function () {
        Route::get('/leituras/nova', [ReadingController::class, 'create'])->name('readings.create');
        Route::post('/leituras', [ReadingController::class, 'store'])->name('readings.store');
    });
    Route::middleware('can:readings.view')->group(function () {
        Route::get('/api/leituras/contexto', [ReadingController::class, 'context'])->name('readings.context');
        Route::get('/leituras/pendentes', [ReadingController::class, 'pending'])->name('readings.pending');
        Route::get('/leituras', [ReadingController::class, 'index'])->name('readings.index');
        Route::get('/leituras/{reading}', [ReadingController::class, 'show'])->name('readings.show');
        Route::get('/leituras/{reading}/foto', [ReadingController::class, 'photo'])->name('readings.photo');
    });
    Route::middleware('can:readings.edit')->post('/leituras/{reading}/anular', [ReadingController::class, 'void'])->name('readings.void');

    // Facturação
    Route::middleware('can:invoices.create')->group(function () {
        Route::get('/facturacao/lote', [InvoiceController::class, 'batch'])->name('invoices.batch');
        Route::post('/facturacao/lote', [InvoiceController::class, 'runBatch'])->name('invoices.batch.run');
        Route::post('/facturacao/leitura/{reading}', [InvoiceController::class, 'storeFromReading'])->name('invoices.fromReading');
    });
    Route::middleware('can:invoices.view')->group(function () {
        Route::get('/facturacao', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/facturacao/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/facturacao/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    });
    Route::middleware('can:invoices.cancel')->post('/facturacao/{invoice}/anular', [InvoiceController::class, 'cancel'])->name('invoices.cancel');

    // Pagamentos
    Route::middleware('can:payments.create')->group(function () {
        Route::get('/pagamentos/novo', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/pagamentos', [PaymentController::class, 'store'])->name('payments.store');
    });
    Route::middleware('can:payments.view')->group(function () {
        Route::get('/api/pagamentos/facturas', [PaymentController::class, 'openInvoices'])->name('payments.openInvoices');
        Route::get('/pagamentos', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/pagamentos/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    });
    Route::middleware('can:payments.reverse')->post('/pagamentos/{payment}/estornar', [PaymentController::class, 'reverse'])->name('payments.reverse');

    // Recibos
    Route::middleware('can:receipts.view')->group(function () {
        Route::get('/recibos', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/recibos/{receipt}/pdf', [ReceiptController::class, 'pdf'])->name('receipts.pdf');
    });

    // Caixa
    Route::middleware('can:cash.manage')->group(function () {
        Route::get('/caixa', [CashController::class, 'index'])->name('cash.index');
        Route::post('/caixa/abrir', [CashController::class, 'open'])->name('cash.open');
        Route::get('/caixa/{cashSession}', [CashController::class, 'show'])->name('cash.show');
        Route::post('/caixa/{cashSession}/fechar', [CashController::class, 'close'])->name('cash.close');
    });

    // Comprovativos de pagamento (leitura por IA, com revisão humana)
    Route::middleware('can:proofs.create')->group(function () {
        Route::get('/comprovativos/novo', [ProofController::class, 'create'])->name('proofs.create');
        Route::post('/comprovativos', [ProofController::class, 'store'])->name('proofs.store');
        Route::post('/comprovativos/{proof}/ler', [ProofController::class, 'retry'])->name('proofs.retry');
    });
    Route::middleware('can:proofs.view')->group(function () {
        Route::get('/comprovativos', [ProofController::class, 'index'])->name('proofs.index');
        Route::get('/comprovativos/{proof}', [ProofController::class, 'show'])->name('proofs.show');
        Route::get('/comprovativos/{proof}/ficheiro', [ProofController::class, 'file'])->name('proofs.file');
    });
    Route::middleware('can:proofs.approve')->group(function () {
        Route::put('/comprovativos/{proof}', [ProofController::class, 'update'])->name('proofs.update');
        Route::post('/comprovativos/{proof}/rejeitar', [ProofController::class, 'reject'])->name('proofs.reject');
    });

    // Envio de comprovativos pelo consumidor
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/comprovativos', [PortalProofController::class, 'index'])->name('proofs');
        Route::post('/comprovativos', [PortalProofController::class, 'store'])->middleware('throttle:6,1')->name('proofs.store');
    });

    // Registo dos SMS enviados aos consumidores
    Route::middleware('can:proofs.view')->get('/sms', [SmsMessageController::class, 'index'])->name('sms.index');

    // Dívidas e cobranças
    Route::middleware('can:debts.view')->group(function () {
        Route::get('/dividas', [DebtController::class, 'index'])->name('debts.index');
        Route::get('/dividas/consumidor/{customer}', [DebtController::class, 'show'])->name('debts.show');
    });
    Route::middleware('can:debts.manage')->post('/dividas/processar', [DebtController::class, 'process'])->name('debts.process');

    // Cortes
    Route::middleware('can:disconnections.create')->group(function () {
        Route::get('/cortes/novo', [DisconnectionController::class, 'create'])->name('disconnections.create');
        Route::post('/cortes', [DisconnectionController::class, 'store'])->name('disconnections.store');
        Route::post('/cortes/{disconnection}/executar', [DisconnectionController::class, 'execute'])->name('disconnections.execute');
        Route::post('/cortes/{disconnection}/cancelar', [DisconnectionController::class, 'cancel'])->name('disconnections.cancel');
    });
    Route::middleware('can:disconnections.view')->group(function () {
        Route::get('/cortes', [DisconnectionController::class, 'index'])->name('disconnections.index');
        Route::get('/cortes/{disconnection}', [DisconnectionController::class, 'show'])->name('disconnections.show');
        Route::get('/cortes/{disconnection}/foto', [DisconnectionController::class, 'photo'])->name('disconnections.photo');
    });

    // Restabelecimentos
    Route::middleware('can:reconnections.create')->group(function () {
        Route::get('/restabelecimentos/novo', [ReconnectionController::class, 'create'])->name('reconnections.create');
        Route::post('/restabelecimentos', [ReconnectionController::class, 'store'])->name('reconnections.store');
    });
    Route::middleware('can:reconnections.view')->group(function () {
        Route::get('/restabelecimentos', [ReconnectionController::class, 'index'])->name('reconnections.index');
        Route::get('/restabelecimentos/{reconnection}/foto', [ReconnectionController::class, 'photo'])->name('reconnections.photo');
    });

    // Reclamações
    Route::middleware('can:complaints.create')->group(function () {
        Route::get('/reclamacoes/nova', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/reclamacoes', [ComplaintController::class, 'store'])->name('complaints.store');
    });
    Route::middleware('can:complaints.view')->group(function () {
        Route::get('/reclamacoes', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/reclamacoes/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
        Route::get('/reclamacoes/{complaint}/anexo', [ComplaintController::class, 'attachment'])->name('complaints.attachment');
    });
    Route::middleware('can:complaints.edit')->put('/reclamacoes/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');

    // Relatórios
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/relatorios', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/relatorios/exportar', [ReportController::class, 'export'])->name('reports.export');
    });

    // Configurações e auditoria
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/configuracoes', [SettingController::class, 'edit'])->name('settings.index');
        Route::put('/configuracoes', [SettingController::class, 'update'])->name('settings.update');
    });
    Route::middleware('can:audit.view')->get('/auditoria', [AuditController::class, 'index'])->name('audit.index');

    // Portal do consumidor
    // A verificação de acesso está no controlador: consumidor com conta ligada, ou pessoal da entidade em pré-visualização.
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/pre-visualizar/{customer}', [PortalController::class, 'preview'])->middleware('can:customers.view')->name('preview');
        Route::get('/sair-pre-visualizacao', [PortalController::class, 'exitPreview'])->name('preview.exit');
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('/facturas', [PortalController::class, 'invoices'])->name('invoices');
        Route::get('/facturas/{invoice}', [PortalController::class, 'invoice'])->name('invoice');
        Route::get('/facturas/{invoice}/pdf', [PortalController::class, 'invoicePdf'])->name('invoice.pdf');
        Route::get('/pagamentos', [PortalController::class, 'payments'])->name('payments');
        Route::get('/recibos/{receipt}/pdf', [PortalController::class, 'receiptPdf'])->name('receipt.pdf');
        Route::get('/consumo', [PortalController::class, 'consumption'])->name('consumption');
        Route::get('/notificacoes', [PortalController::class, 'notifications'])->name('notifications');
        Route::post('/notificacoes/lidas', [PortalController::class, 'markRead'])->name('notifications.read');
        Route::get('/reclamacoes', [PortalController::class, 'complaints'])->name('complaints');
        Route::post('/reclamacoes', [PortalController::class, 'storeComplaint'])->name('complaints.store');
    });

    // Acesso ao portal criado a partir da ficha do consumidor
    Route::middleware('can:users.create')->post('/consumidores/{customer}/portal', [PortalAccountController::class, 'store'])->name('customers.portal.store');
    Route::middleware('can:users.edit')->post('/consumidores/{customer}/portal/repor', [PortalAccountController::class, 'reset'])->name('customers.portal.reset');

    // Utilizadores
    Route::middleware('can:users.view')->get('/utilizadores', [UserController::class, 'index'])->name('users.index');
    Route::middleware('can:users.create')->group(function () {
        Route::get('/utilizadores/novo', [UserController::class, 'create'])->name('users.create');
        Route::post('/utilizadores', [UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('can:users.edit')->group(function () {
        Route::get('/utilizadores/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/utilizadores/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/utilizadores/{user}/estado', [UserController::class, 'toggle'])->name('users.toggle');
    });

    // Perfis e permissões
    Route::middleware('can:roles.manage')->group(function () {
        Route::get('/perfis', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/perfis/{role}/editar', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/perfis/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
});
