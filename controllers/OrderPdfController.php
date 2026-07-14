<?php
declare(strict_types=1);
final class OrderPdfController
{
    public function __construct(private Order $orders, private CompanySettings $settings) {}
    public function show(): never
    {
        require_admin();$order=$this->orders->findForPdf((int)($_GET['id']??0));if(!$order){http_response_code(404);echo 'Pedido não encontrado.';exit;}$autoload=BASE_PATH.'/vendor/autoload.php';if(!is_file($autoload)){http_response_code(503);echo 'Instale as dependências do Composer para gerar o PDF.';exit;}require_once $autoload;
        foreach($order['items'] as &$item){$custom=json_decode((string)($item['item_specifications']??'[]'),true)?:[];$catalog=json_decode((string)($item['specifications']??'[]'),true)?:[];$item['specifications']=json_encode($custom?:$catalog,JSON_UNESCAPED_UNICODE);}
        $company=$this->settings->get();$logoData=null;if(!empty($company['logo_path'])){$file=BASE_PATH.'/'.ltrim((string)$company['logo_path'],'/');if(is_file($file)){$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);$logoData='data:'.$mime.';base64,'.base64_encode((string)file_get_contents($file));}}
        $labels=['pix'=>'PIX','cash'=>'Dinheiro','credit_card'=>'Cartão Crédito','debit_card'=>'Cartão Débito','meal_voucher'=>'Vale Refeição','on_account'=>'A prazo'];$statuses=['open'=>'Novo','preparing'=>'Preparando','out_for_delivery'=>'Saiu entrega','delivered'=>'Entregue','cancelled'=>'Cancelado'];$paymentLabel=$labels[$order['payment_method']??'']??($order['payment_method']??'—');$statusLabel=$statuses[$order['status']??'']??($order['status']??'—');ob_start();render('orders/pdf',compact('order','paymentLabel','statusLabel','company','logoData'));$html=ob_get_clean();$options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('defaultFont','DejaVu Sans');$pdf=new \Dompdf\Dompdf($options);$pdf->loadHtml($html,'UTF-8');$pdf->setPaper('A4');$pdf->render();$pdf->stream('pedido-'.$order['id'].'.pdf',['Attachment'=>false]);exit;
    }
}
