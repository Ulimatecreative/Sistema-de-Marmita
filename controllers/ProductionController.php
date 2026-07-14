<?php
declare(strict_types=1);

final class ProductionController
{
    public function __construct(private Production $production) {}
    public function index(): void { require_admin(); $data=$this->production->quantities(); render('production/index',$data); }
}
