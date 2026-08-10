<?php

namespace App\Enums;

enum PermissionName: string
{
    case PRODUCTS_VIEW = 'products.view'; //Open for all roles even without auth
    case PRODUCTS_CREATE = 'products.create';
    case PRODUCTS_UPDATE = 'products.update';
    case PRODUCTS_DELETE = 'products.delete';

    case PRODUCTS_CATEGORY_VIEW = 'products.category.view';   //Open for all roles even without auth
    case PRODUCTS_CATEGORY_CREATE = 'products.category.create';
    case PRODUCTS_CATEGORY_UPDATE = 'products.category.update';
    case PRODUCTS_CATEGORY_DELETE = 'products.category.delete';
}
