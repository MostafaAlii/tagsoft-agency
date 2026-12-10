<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication & Authorization Messages
    |--------------------------------------------------------------------------
    */

    'token_expired' => 'انتهت صلاحية الرمز',
    'token_invalid' => 'الرمز غير صالح',
    'token_not_provided' => 'لم يتم تقديم الرمز',
    'validation_failed' => 'فشل التحقق من البيانات',
    'unauthenticated_access' => 'وصول غير مُصادق عليه',
    'action_unauthorized' => 'هذا الإجراء غير مصرح به',
    'resource_not_found' => 'المورد غير موجود',
    'internal_server_error' => 'خطأ داخلي في الخادم',
    'method_not_allowed' => 'طريقة الطلب غير مسموح بها',
    'too_many_requests' => 'عدد كبير من المحاولات، برجاء المحاولة لاحقاً',
    /*
    |--------------------------------------------------------------------------
    | JWT Guard Middleware Messages
    |--------------------------------------------------------------------------
    */

    'unauthorized_no_token' => 'غير مصرح - لم يتم تقديم رمز',
    'unauthorized_wrong_guard' => 'غير مصرح - الرمز صادر لـ :tokenGuard وليس لـ :guard',
    'unauthorized_user_not_found' => 'غير مصرح - المستخدم غير موجود',
    'unauthorized_token_expired' => 'غير مصرح - انتهت صلاحية الرمز',
    'unauthorized_token_invalid' => 'غير مصرح - الرمز غير صالح',
    'unauthorized_generic' => 'غير مصرح - :message',
    'unauthorized_account_inactive' => 'غير مصرح - الحساب غير نشط',

];