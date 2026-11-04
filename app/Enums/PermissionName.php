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
    case ACCOUNTING_FOUNDATION_VIEW = 'accounting.foundation.view';
    case ACCOUNTING_FOUNDATION_MANAGE = 'accounting.foundation.manage';
    case ACCOUNTING_COA_VIEW = 'accounting.coa.view';
    case ACCOUNTING_COA_MANAGE = 'accounting.coa.manage';
    case ACCOUNTING_GL_VIEW = 'accounting.gl.view';
    case ACCOUNTING_GL_MANAGE = 'accounting.gl.manage';
    case ACCOUNTING_GL_APPROVE = 'accounting.gl.approve';
    case ACCOUNTING_GL_POST = 'accounting.gl.post';
    case ACCOUNTING_INVENTORY_VIEW = 'accounting.inventory.view';
    case ACCOUNTING_INVENTORY_MANAGE = 'accounting.inventory.manage';
    case ACCOUNTING_INVENTORY_POST = 'accounting.inventory.post';
    case ACCOUNTING_TAX_VIEW = 'accounting.tax.view';
    case ACCOUNTING_TAX_MANAGE = 'accounting.tax.manage';
    case ACCOUNTING_TAX_ISSUE = 'accounting.tax.issue';
    case ACCOUNTING_PERIOD_MANAGE = 'accounting.period.manage';

    case STAGE2_6_VIEW = 'stage2.6.view';
    case STAGE2_6_MANAGE = 'stage2.6.manage';
    case STAGE2_7_VIEW = 'stage2.7.view';
    case STAGE2_7_MANAGE = 'stage2.7.manage';
    case STAGE2_8_VIEW = 'stage2.8.view';
    case STAGE2_8_MANAGE = 'stage2.8.manage';
    case STAGE2_9_VIEW = 'stage2.9.view';
    case STAGE2_9_MANAGE = 'stage2.9.manage';
    case STAGE2_10_VIEW = 'stage2.10.view';
    case STAGE2_10_MANAGE = 'stage2.10.manage';
    case STAGE2_11_VIEW = 'stage2.11.view';
    case STAGE2_11_MANAGE = 'stage2.11.manage';
    case STAGE2_12_VIEW = 'stage2.12.view';
    case STAGE2_12_MANAGE = 'stage2.12.manage';
    case STAGE2_13_VIEW = 'stage2.13.view';
    case STAGE2_13_MANAGE = 'stage2.13.manage';
    case STAGE2_14_VIEW = 'stage2.14.view';
    case STAGE2_14_MANAGE = 'stage2.14.manage';
    case STAGE2_15_VIEW = 'stage2.15.view';
    case STAGE2_15_MANAGE = 'stage2.15.manage';
    case STAGE2_16_VIEW = 'stage2.16.view';
    case STAGE2_16_MANAGE = 'stage2.16.manage';
    case STAGE2_17_VIEW = 'stage2.17.view';
    case STAGE2_17_MANAGE = 'stage2.17.manage';
    case STAGE2_18_VIEW = 'stage2.18.view';
    case STAGE2_18_MANAGE = 'stage2.18.manage';
    case STAGE2_19_VIEW = 'stage2.19.view';
    case STAGE2_19_MANAGE = 'stage2.19.manage';
    case STAGE2_20_VIEW = 'stage2.20.view';
    case STAGE2_20_MANAGE = 'stage2.20.manage';
    case STAGE2_21_VIEW = 'stage2.21.view';
    case STAGE2_21_MANAGE = 'stage2.21.manage';
    case STAGE2_22_VIEW = 'stage2.22.view';
    case STAGE2_22_MANAGE = 'stage2.22.manage';
    case STAGE2_23_VIEW = 'stage2.23.view';
    case STAGE2_23_MANAGE = 'stage2.23.manage';
    case STAGE2_24_VIEW = 'stage2.24.view';
    case STAGE2_24_MANAGE = 'stage2.24.manage';
    case STAGE2_25_VIEW = 'stage2.25.view';
    case STAGE2_25_MANAGE = 'stage2.25.manage';
    case STAGE2_26_VIEW = 'stage2.26.view';
    case STAGE2_26_MANAGE = 'stage2.26.manage';
    case STAGE2_27_VIEW = 'stage2.27.view';
    case STAGE2_27_MANAGE = 'stage2.27.manage';
    case STAGE2_28_VIEW = 'stage2.28.view';
    case STAGE2_28_MANAGE = 'stage2.28.manage';
    case STAGE2_29_VIEW = 'stage2.29.view';
    case STAGE2_29_MANAGE = 'stage2.29.manage';
    case STAGE2_30_VIEW = 'stage2.30.view';
    case STAGE2_30_MANAGE = 'stage2.30.manage';
}
