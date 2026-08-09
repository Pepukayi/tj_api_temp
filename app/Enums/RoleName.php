<?php

namespace App\Enums;

enum RoleName: string
{
    case SALES_AGENT = 'Sales Agent';
    case ADMIN = 'Admin';
    case WAREHOUSE_OP = 'Warehouse OP';
    case WAREHOUSE_SUPERVISOR = 'Warehouse Supervisor';
    case SALES_MANAGER = 'Sales Manager';
    case OPS_MANAGER = 'OPS Manager';
    case FINANCE = 'Finance';
    case SYSTEM_ADMIN = 'System Admin';
}
