<?php
declare(strict_types=1);

final class AjaxClientController
{
    public function __construct(private Client $clients) {}
    public function search(): never { require_admin(); header('Content-Type: application/json; charset=utf-8'); $term=trim((string)($_GET['q']??'')); if(mb_strlen($term)<2){echo json_encode([]);exit;} echo json_encode($this->clients->search($term),JSON_UNESCAPED_UNICODE);exit; }
}
