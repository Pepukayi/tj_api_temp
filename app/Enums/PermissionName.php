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

    case CREDIT_VIEW =
        'credit.view';

    case CREDIT_APPLICATION_CREATE =
        'credit.application.create';

    case CREDIT_APPLICATION_UPDATE =
        'credit.application.update';

    case CREDIT_APPLICATION_SUBMIT =
        'credit.application.submit';

    case CREDIT_APPLICATION_APPROVE =
        'credit.application.approve';

    case CREDIT_APPLICATION_REJECT =
        'credit.application.reject';

    case CREDIT_LIMIT_MANAGE =
        'credit.limit.manage';

    case CREDIT_TERMS_MANAGE =
        'credit.terms.manage';

    case TRADE_DISCOUNT_MANAGE =
        'credit.trade_discount.manage';
}
