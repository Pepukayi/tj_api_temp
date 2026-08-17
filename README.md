## TJ Trading Backend

Backend application for TJ Trading. Built using Laravel. 

 - PHP 8.2
 - Postgres 15

## Components

- Authentication.
- Products Categories.
- Products.

## Adding modules and functionality to 
add permission name in App\Enums\PermissionName.php
run database/seeders/RbacSeeder.php


## Purchase Orders
Mail/PurchaseOrderApproved is queable
therefore run php artisan queue:work --tries=3 --sleep=3 for the email to the supplier to be sent


