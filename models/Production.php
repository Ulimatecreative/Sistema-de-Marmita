<?php
declare(strict_types=1);

final class Production
{
    public function __construct(private PDO $db) {}
    public function quantities(): array
    {
        $stmt=$this->db->prepare("SELECT oi.quantity,p.name,oi.specifications AS item_specifications,p.specifications AS product_specifications FROM order_items oi INNER JOIN orders o ON o.id=oi.order_id INNER JOIN products p ON p.id=oi.product_id WHERE o.status IN ('open','preparing','ready','out_for_delivery') ORDER BY p.name");$stmt->execute();$totals=['Grande'=>0,'Média'=>0,'Pequena'=>0];$other=[];
        foreach($stmt->fetchAll() as $item){$size=null;$specs=json_decode((string)($item['item_specifications']??'[]'),true)?:[];if(!$specs)$specs=json_decode((string)($item['product_specifications']??'[]'),true)?:[];foreach($specs as $spec){$key=mb_strtolower(trim((string)($spec['key']??'')));$value=trim((string)($spec['value']??''));if(in_array($key,['tamanho','size','tamanhos'],true)){$size=$value;break;}}if(!$size){$name=mb_strtolower((string)$item['name']);if(str_contains($name,'grande'))$size='Grande';elseif(str_contains($name,'média')||str_contains($name,'media'))$size='Média';elseif(str_contains($name,'pequena'))$size='Pequena';}$normalized=mb_strtolower($size??'');if(str_contains($normalized,'grand'))$totals['Grande']+=(float)$item['quantity'];elseif(str_contains($normalized,'méd')||str_contains($normalized,'med'))$totals['Média']+=(float)$item['quantity'];elseif(str_contains($normalized,'pequen'))$totals['Pequena']+=(float)$item['quantity'];else{$other[$item['name']]=($other[$item['name']]??0)+(float)$item['quantity'];}}
        return ['sizes'=>$totals,'other'=>$other];
    }
}
