<?php
declare(strict_types=1);

final class DashboardController
{
    public function __construct(private Dashboard $dashboard) {}

    public function index(): void
    {
        require_admin();
        $metrics = $this->dashboard->metrics();
        $daysInMonth = (int) date('t');
        $sales = array_fill(1, $daysInMonth, 0.0); $clients = array_fill(1, $daysInMonth, 0);
        foreach ($this->dashboard->salesByDay() as $row) $sales[(int) $row['day']] = (float) $row['total'];
        foreach ($this->dashboard->newClientsByDay() as $row) $clients[(int) $row['day']] = (int) $row['total'];
        $products = $this->dashboard->productsSold();
        render('admin/index', compact('metrics', 'sales', 'clients', 'products'));
    }
}
