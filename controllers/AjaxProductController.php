<?php
declare(strict_types=1);

final class AjaxProductController
{
    public function __construct(private Product $products) {}
    public function index(): never { require_admin(); header('Content-Type: application/json; charset=utf-8'); echo json_encode($this->products->active(),JSON_UNESCAPED_UNICODE); exit; }
}
