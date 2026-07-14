<?php
declare(strict_types=1);

final class OrderController
{
    public function __construct(private Order $orders) {}
    public function index(): void { require_admin();$filters=['search'=>trim((string)($_GET['search']??'')),'status'=>(string)($_GET['status']??''),'from'=>trim((string)($_GET['from']??'')),'to'=>trim((string)($_GET['to']??'')),'limit'=>list_limit($_GET['limit']??20)];$orders=$this->orders->all($filters);render('orders/index',compact('orders','filters')); }
    public function deliveries(): void { require_admin();$limit=list_limit($_GET['limit']??20);$deliveries=$this->orders->deliveryList($limit);render('deliveries/index',compact('deliveries','limit')); }
    public function updateDelivery(): void { require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('entregas');}try{$this->orders->updateDelivery((int)($_POST['id']??0),(string)($_POST['status']??''),trim((string)($_POST['delivery_person']??'')),trim((string)($_POST['delivery_notes']??'')),(int)admin_user()['id']);flash('success','Entrega atualizada com sucesso.');}catch(Throwable $e){flash('error',$e instanceof InvalidArgumentException?$e->getMessage():'Não foi possível atualizar a entrega.');}redirect('entregas');}
    public function create(): void { require_admin(); render('orders/create'); }
    public function edit(): void { require_admin();$order=$this->orders->findForPdf((int)($_GET['id']??0));if(!$order){flash('error','Pedido não encontrado.');redirect('pedidos');}render('orders/edit',compact('order')); }
    public function save(): void
    {
        require_admin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['_csrf'] ?? null)) { flash('error','Requisição inválida ou sessão expirada.'); redirect('pedidos/novo'); }
        try { $items=json_decode((string)($_POST['items_payload']??''),true,512,JSON_THROW_ON_ERROR);$id=$this->orders->create((int)($_POST['client_id']??0),(string)($_POST['status']??''),(string)($_POST['payment_method']??''),trim((string)($_POST['notes']??'')),is_array($items)?$items:[]);flash('success','Pedido salvo com sucesso.');redirect('pedidos/detalhes?id='.$id); } catch(InvalidArgumentException|JsonException $exception){flash('error',$exception->getMessage());redirect('pedidos/novo');} catch(Throwable $exception){flash('error','Não foi possível salvar o pedido.');redirect('pedidos/novo');}
    }
    public function detail(): void { require_admin();$order=$this->orders->findForPdf((int)($_GET['id']??0));if(!$order){http_response_code(404);echo 'Pedido não encontrado.';return;}$history=$this->orders->statusHistory((int)$order['id']);render('orders/detail',compact('order','history')); }
    public function update(): void { require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('pedidos');}try{$id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'');$items=json_decode((string)($_POST['items_payload']??''),true,512,JSON_THROW_ON_ERROR);$this->orders->changeStatus($id,$status,admin_user()['id'],'Edição do pedido');$this->orders->updateHeader($id,$status,(string)($_POST['payment_method']??''),trim((string)($_POST['notes']??'')));$this->orders->updateItems($id,is_array($items)?$items:[]);flash('success','Pedido atualizado com sucesso.');redirect('pedidos/detalhes?id='.$id);}catch(Throwable $e){flash('error',$e instanceof InvalidArgumentException?$e->getMessage():'Não foi possível atualizar o pedido.');redirect('pedidos/editar?id='.(int)($_POST['id']??0));}}
    public function status(): void { require_admin();if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf($_POST['_csrf']??null)){flash('error','Requisição inválida ou sessão expirada.');redirect('pedidos');}try{$id=(int)($_POST['id']??0);$this->orders->changeStatus($id,(string)($_POST['status']??''),admin_user()['id'],trim((string)($_POST['reason']??'')));flash('success','Status do pedido atualizado.');redirect('pedidos');}catch(Throwable $e){flash('error',$e instanceof InvalidArgumentException?$e->getMessage():'Não foi possível atualizar o status.');redirect('pedidos');}}
    public function cancel(): void { $_POST['status']='cancelled';$this->status(); }
}
