<?php
declare(strict_types=1);

final class Order
{
    public function __construct(private PDO $db) {}

    public function all(array $filters = []): array
    {
        $sql='SELECT o.*,c.name AS client_name FROM orders o LEFT JOIN clients c ON c.id=o.client_id WHERE 1=1';$params=[];
        if(!empty($filters['search'])){$sql.=' AND (c.name LIKE :search_client OR CAST(o.id AS CHAR) LIKE :search_id)';$term='%'.trim((string)$filters['search']).'%';$params['search_client']=$term;$params['search_id']=$term;}
        if(!empty($filters['status'])&&in_array($filters['status'],['open','preparing','out_for_delivery','delivered','cancelled'],true)){$sql.=' AND o.status=:status';$params['status']=$filters['status'];}
        if(!empty($filters['from'])){$sql.=' AND o.created_at>=:date_from';$params['date_from']=$filters['from'].' 00:00:00';}
        if(!empty($filters['to'])){$sql.=' AND o.created_at<DATE_ADD(:date_to,INTERVAL 1 DAY)';$params['date_to']=$filters['to'];}
        $sql.=' ORDER BY o.created_at DESC,o.id DESC LIMIT '.list_limit($filters['limit']??20);$stmt=$this->db->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }

    public function updateHeader(int $id,string $status,string $paymentMethod,string $notes): void
    {
        if(!in_array($status,['open','preparing','out_for_delivery','delivered','cancelled'],true)||!in_array($paymentMethod,['pix','cash','credit_card','debit_card','meal_voucher','on_account'],true))throw new InvalidArgumentException('Status ou forma de pagamento inválidos.');
        $stmt=$this->db->prepare('UPDATE orders SET status=:status,payment_method=:payment_method,notes=:notes,delivered_at=CASE WHEN :status_delivered="delivered" THEN COALESCE(delivered_at,NOW()) ELSE delivered_at END,cancelled_at=CASE WHEN :status_cancelled="cancelled" THEN COALESCE(cancelled_at,NOW()) ELSE cancelled_at END,updated_at=NOW() WHERE id=:id');$stmt->execute(['status'=>$status,'payment_method'=>$paymentMethod,'notes'=>$notes,'status_delivered'=>$status,'status_cancelled'=>$status,'id'=>$id]);
    }

    public function changeStatus(int $id,string $status,?int $adminId,string $reason=''): void
    {
        if(!in_array($status,['open','preparing','out_for_delivery','delivered','cancelled'],true))throw new InvalidArgumentException('Status inválido.');$this->db->beginTransaction();try{$stmt=$this->db->prepare('SELECT status FROM orders WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$old=$stmt->fetchColumn();if($old===false)throw new InvalidArgumentException('Pedido não encontrado.');if($old===$status){$this->db->commit();return;}$this->db->prepare('UPDATE orders SET status=:status,delivered_at=CASE WHEN :delivered="delivered" THEN COALESCE(delivered_at,NOW()) ELSE delivered_at END,cancelled_at=CASE WHEN :cancelled="cancelled" THEN COALESCE(cancelled_at,NOW()) ELSE cancelled_at END,updated_at=NOW() WHERE id=:id')->execute(['status'=>$status,'delivered'=>$status,'cancelled'=>$status,'id'=>$id]);if($status==='cancelled')$this->db->prepare("UPDATE financial_entries SET status='cancelled' WHERE order_id=:order_id")->execute(['order_id'=>$id]);elseif($old==='cancelled')$this->db->prepare("UPDATE financial_entries SET status='received',paid_at=COALESCE(paid_at,NOW()) WHERE order_id=:order_id")->execute(['order_id'=>$id]);$this->db->prepare('INSERT INTO order_status_history(order_id,old_status,new_status,changed_by_admin_id,reason) VALUES(:order_id,:old_status,:new_status,:admin_id,:reason)')->execute(['order_id'=>$id,'old_status'=>$old,'new_status'=>$status,'admin_id'=>$adminId,'reason'=>$reason?:null]);$this->db->commit();}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function updateItems(int $orderId,array $items): void
    {
        if(!$items)throw new InvalidArgumentException('O pedido precisa ter pelo menos um item.');$this->db->beginTransaction();
        try{$check=$this->db->prepare('SELECT id,unit_price FROM order_items WHERE id=:id AND order_id=:order_id FOR UPDATE');$total=0.0;$seen=[];foreach($items as $item){$itemId=(int)($item['id']??0);$quantity=(float)($item['quantity']??0);if($itemId<1||$quantity<=0||$quantity>9999||isset($seen[$itemId]))throw new InvalidArgumentException('Item ou quantidade inválida.');$check->execute(['id'=>$itemId,'order_id'=>$orderId]);$row=$check->fetch();if(!$row)throw new InvalidArgumentException('Um dos itens não pertence a este pedido.');$specifications=[];foreach((array)($item['specifications']??[]) as $spec){$key=trim((string)($spec['key']??''));$value=trim((string)($spec['value']??''));if($key!==''||$value!=='')$specifications[]=['key'=>mb_substr($key,0,100),'value'=>mb_substr($value,0,255)];}if(count($specifications)>100)throw new InvalidArgumentException('O pedido possui especificações demais.');$subtotal=round((float)$row['unit_price']*$quantity,2);$this->db->prepare('UPDATE order_items SET quantity=:quantity,subtotal=:subtotal,specifications=:specifications WHERE id=:id AND order_id=:order_id')->execute(['quantity'=>$quantity,'subtotal'=>$subtotal,'specifications'=>json_encode($specifications,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'id'=>$itemId,'order_id'=>$orderId]);$total+=$subtotal;$seen[$itemId]=true;}if(count($seen)!==count($this->itemIds($orderId)))throw new InvalidArgumentException('Não é permitido remover itens do pedido nesta edição.');$this->db->prepare('UPDATE orders SET total=:total,updated_at=NOW() WHERE id=:id')->execute(['total'=>round($total,2),'id'=>$orderId]);$this->db->prepare('UPDATE financial_entries SET amount=:amount WHERE order_id=:order_id AND type="income" AND status<>"cancelled"')->execute(['amount'=>round($total,2),'order_id'=>$orderId]);$this->db->commit();}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    private function itemIds(int $orderId): array { $stmt=$this->db->prepare('SELECT id FROM order_items WHERE order_id=:order_id');$stmt->execute(['order_id'=>$orderId]);return array_map('intval',$stmt->fetchAll(PDO::FETCH_COLUMN)); }

    public function statusHistory(int $id): array { $stmt=$this->db->prepare('SELECT h.*,a.name AS admin_name FROM order_status_history h LEFT JOIN admin_users a ON a.id=h.changed_by_admin_id WHERE h.order_id=:id ORDER BY h.created_at DESC,h.id DESC');$stmt->execute(['id'=>$id]);return $stmt->fetchAll(); }

    public function deliveryList(int $limit = 20): array
    {
        $stmt=$this->db->query("SELECT o.*,c.name AS client_name,c.phone,c.whatsapp,c.address,c.number,c.complement,c.neighborhood,c.city,c.zip_code FROM orders o INNER JOIN clients c ON c.id=o.client_id WHERE o.status IN ('open','preparing','out_for_delivery') ORDER BY CASE o.status WHEN 'out_for_delivery' THEN 1 WHEN 'preparing' THEN 2 ELSE 3 END,o.created_at ASC LIMIT ".list_limit($limit));
        return $stmt->fetchAll();
    }

    public function updateDelivery(int $id,string $status,string $person,string $notes,?int $adminId): void
    {
        if(!in_array($status,['open','preparing','out_for_delivery','delivered','cancelled'],true))throw new InvalidArgumentException('Status de entrega inválido.');
        $this->db->beginTransaction();
        try{$stmt=$this->db->prepare('SELECT status FROM orders WHERE id=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$old=$stmt->fetchColumn();if($old===false)throw new InvalidArgumentException('Pedido não encontrado.');$this->db->prepare('UPDATE orders SET status=:status,delivery_person=:person,delivery_notes=:notes,delivery_started_at=CASE WHEN :status_start="out_for_delivery" THEN COALESCE(delivery_started_at,NOW()) ELSE delivery_started_at END,delivery_finished_at=CASE WHEN :status_finish="delivered" THEN COALESCE(delivery_finished_at,NOW()) ELSE delivery_finished_at END,delivered_at=CASE WHEN :status_delivered="delivered" THEN COALESCE(delivered_at,NOW()) ELSE delivered_at END,updated_at=NOW() WHERE id=:id')->execute(['status'=>$status,'person'=>$person?:null,'notes'=>$notes?:null,'status_start'=>$status,'status_finish'=>$status,'status_delivered'=>$status,'id'=>$id]);if($old!==$status){$this->db->prepare('INSERT INTO order_status_history(order_id,old_status,new_status,changed_by_admin_id,reason) VALUES(:order_id,:old_status,:new_status,:admin_id,:reason)')->execute(['order_id'=>$id,'old_status'=>$old,'new_status'=>$status,'admin_id'=>$adminId,'reason'=>'Atualização pela gestão de entregas']);}if($status==='cancelled')$this->db->prepare("UPDATE financial_entries SET status='cancelled' WHERE order_id=:order_id")->execute(['order_id'=>$id]);$this->db->commit();}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    public function create(int $clientId, string $status, string $paymentMethod, string $notes, array $items): int
    {
        $allowedStatuses = ['open', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
        $allowedPayments = ['pix', 'cash', 'credit_card', 'debit_card', 'meal_voucher', 'on_account'];
        if (!in_array($status, $allowedStatuses, true) || !in_array($paymentMethod, $allowedPayments, true)) throw new InvalidArgumentException('Status ou forma de pagamento inválidos.');
        if (!$items) throw new InvalidArgumentException('Adicione pelo menos um produto ao pedido.');
        $this->db->beginTransaction();
        try {
            $client = $this->db->prepare('SELECT id FROM clients WHERE id=:id AND active=1 LIMIT 1'); $client->execute(['id'=>$clientId]);
            if (!$client->fetch()) throw new InvalidArgumentException('Cliente inválido.');
            $insertOrder = $this->db->prepare('INSERT INTO orders (client_id,status,total,payment_method,notes) VALUES (:client_id,:status,0,:payment_method,:notes)');
            $insertOrder->execute(['client_id'=>$clientId,'status'=>$status,'payment_method'=>$paymentMethod,'notes'=>$notes]); $orderId=(int)$this->db->lastInsertId(); $total=0.0;
            foreach($items as $item){
                $productId=(int)($item['product_id']??0);$quantity=(float)($item['quantity']??0);if($productId<1||$quantity<=0||$quantity>9999)throw new InvalidArgumentException('Quantidade ou produto inválido.');
                $product=$this->db->prepare('SELECT id,price FROM products WHERE id=:id AND active=1 LIMIT 1');$product->execute(['id'=>$productId]);$product=$product->fetch();if(!$product)throw new InvalidArgumentException('Um dos produtos não está ativo.');
                $specifications=[];foreach((array)($item['specifications']??[]) as $spec){$key=trim((string)($spec['key']??''));$value=trim((string)($spec['value']??''));if($key!==''||$value!==''){$specifications[]=['key'=>mb_substr($key,0,100),'value'=>mb_substr($value,0,255)];}}if(count($specifications)>100)throw new InvalidArgumentException('O pedido possui especificações demais.');
                $unitPrice=(float)$product['price'];$subtotal=round($unitPrice*$quantity,2);$total+= $subtotal;
                $line=$this->db->prepare('INSERT INTO order_items (order_id,product_id,quantity,unit_price,subtotal,specifications) VALUES (:order_id,:product_id,:quantity,:unit_price,:subtotal,:specifications)');$line->execute(['order_id'=>$orderId,'product_id'=>$productId,'quantity'=>$quantity,'unit_price'=>$unitPrice,'subtotal'=>$subtotal,'specifications'=>json_encode($specifications,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
            }
            $this->db->prepare('UPDATE orders SET total=:total WHERE id=:id')->execute(['total'=>round($total,2),'id'=>$orderId]);
            $financialStatus=$paymentMethod==='on_account'?'pending':'received';$this->db->prepare("INSERT INTO financial_entries (type,status,amount,category,description,order_id,client_id,occurred_at,paid_at) VALUES ('income',:status,:amount,'Pedido',:description,:order_id,:client_id,NOW(),CASE WHEN :paid_status='received' THEN NOW() ELSE NULL END)")->execute(['status'=>$financialStatus,'amount'=>round($total,2),'description'=>'Pedido #'.$orderId,'order_id'=>$orderId,'client_id'=>$clientId,'paid_status'=>$financialStatus]);
            $this->db->commit();return $orderId;
        }catch(Throwable $exception){if($this->db->inTransaction())$this->db->rollBack();throw $exception;}
    }

    public function findForPdf(int $id): ?array
    {
        $stmt=$this->db->prepare('SELECT o.*,c.name AS client_name,c.phone,c.whatsapp,c.address,c.number,c.complement,c.neighborhood,c.city,c.zip_code FROM orders o LEFT JOIN clients c ON c.id=o.client_id WHERE o.id=:id LIMIT 1');$stmt->execute(['id'=>$id]);$order=$stmt->fetch();if(!$order)return null;
        $items=$this->db->prepare('SELECT oi.id AS item_id,oi.quantity,oi.unit_price,oi.subtotal,oi.specifications AS item_specifications,p.name,p.specifications FROM order_items oi INNER JOIN products p ON p.id=oi.product_id WHERE oi.order_id=:order_id ORDER BY oi.id');$items->execute(['order_id'=>$id]);$order['items']=$items->fetchAll();foreach($order['items'] as &$item){$quantity=(float)$item['quantity'];if(fmod($quantity,1.0)===0.0)$item['quantity']=(string)(int)$quantity;}unset($item);return $order;
    }
}
