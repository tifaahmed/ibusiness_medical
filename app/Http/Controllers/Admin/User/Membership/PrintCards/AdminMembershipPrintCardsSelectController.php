<?php

namespace App\Http\Controllers\Admin\User\Membership\PrintCards;

use App\Http\Controllers\Admin\User\Membership\List\AdminUserMembershipListController;

/** Step 1 of printing members' cards: the members list (same filters, same scope) in a page that lets the admin tick members. */
class AdminMembershipPrintCardsSelectController extends AdminUserMembershipListController
{
    protected string $component = 'Admin/User/Membership/PrintCards';
}
