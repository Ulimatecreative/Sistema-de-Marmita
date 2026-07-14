<?php
declare(strict_types=1);

final class ClientController
{
    public function __construct(private Client $clients) {}

    public function index(): void
    {
        require_admin(); $search = trim((string) ($_GET['q'] ?? '')); $limit = list_limit($_GET['limit'] ?? 20); $clients = $this->clients->all($search, $limit); render('clients/index', compact('clients', 'search', 'limit'));
    }

    public function form(): void
    {
        require_admin(); $id = isset($_GET['id']) ? (int) $_GET['id'] : null; $client = $id ? $this->clients->find($id) : null;
        if ($id && !$client) { flash('error', 'Cliente não encontrado.'); redirect('clientes'); }
        render('clients/form', compact('client'));
    }

    public function history(): void
    {
        require_admin(); $id = (int) ($_GET['id'] ?? 0); $client = $this->clients->find($id);
        if (!$client) { flash('error', 'Cliente não encontrado.'); redirect('clientes'); }
        $summary = $this->clients->summary($id); if (!empty($summary['last_purchase'])) $summary['last_purchase'] = date('Y-m-d', strtotime((string) $summary['last_purchase'])); $limit = list_limit($_GET['limit'] ?? 20); $orders = $this->clients->orderHistory($id, $limit); render('clients/history', compact('client', 'summary', 'orders', 'limit'));
    }

    public function save(): void
    {
        require_admin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['_csrf'] ?? null)) { flash('error', 'Requisição inválida ou sessão expirada.'); redirect('clientes'); }
        $data = ['name' => trim((string) ($_POST['name'] ?? '')), 'phone' => trim((string) ($_POST['phone'] ?? '')), 'whatsapp' => trim((string) ($_POST['whatsapp'] ?? '')), 'cpf' => trim((string) ($_POST['cpf'] ?? '')) ?: null, 'address' => trim((string) ($_POST['address'] ?? '')), 'number' => trim((string) ($_POST['number'] ?? '')), 'complement' => trim((string) ($_POST['complement'] ?? '')), 'neighborhood' => trim((string) ($_POST['neighborhood'] ?? '')), 'city' => trim((string) ($_POST['city'] ?? '')), 'zip_code' => trim((string) ($_POST['zip_code'] ?? '')), 'notes' => trim((string) ($_POST['notes'] ?? ''))];
        if ($data['name'] === '' || $data['phone'] === '') { flash('error', 'Nome e telefone são obrigatórios.'); redirect(isset($_POST['id']) && $_POST['id'] ? 'clientes/editar?id=' . (int) $_POST['id'] : 'clientes/novo'); }
        try { $this->clients->save($data, !empty($_POST['id']) ? (int) $_POST['id'] : null); flash('success', 'Cliente salvo com sucesso.'); } catch (PDOException $e) { flash('error', $e->getCode() === '23000' ? 'Já existe um cliente com este CPF.' : 'Não foi possível salvar o cliente.'); }
        redirect('clientes');
    }

    public function deactivate(): void
    {
        require_admin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) { $this->clients->deactivate((int) ($_POST['id'] ?? 0)); flash('success', 'Cliente inativado.'); }
        else flash('error', 'Requisição inválida.');
        redirect('clientes');
    }
}
