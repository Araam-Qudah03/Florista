<?php

/*
| Orders: statuses, channels, success page, "my orders" and tracking (Arabic). Status names as on Baianati Platform.
*/

return [
    'status' => [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'مؤكد',
        'processing' => 'قيد التحضير',
        'ready' => 'جاهز',
        'on_the_way' => 'في الطريق',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ],
    'channel' => [
        'delivery' => 'توصيل',
        'pickup' => 'استلام من المحل',
        'table' => 'طلب على الطاولة',
        'street' => 'طلب إلى السيارة',
    ],
    'payment_status' => [
        'unpaid' => 'الدفع عند الاستلام',
        'awaiting_review' => 'بانتظار مراجعة إيصال CliQ',
        'paid' => 'مدفوع',
        'rejected' => 'الدفعة مرفوضة',
    ],

    // after the order is completed
    'rate_h' => 'قيّم طلبك',
    'rate_l' => 'وصلك طلبك؟ كم نجمة تعطينا؟',
    'rate_pick' => 'اختر عدد النجوم أولاً.',
    'rate_text' => 'رأيك بكلمات (اختياري)',
    'rate_send' => 'إرسال التقييم',
    'rate_thanks' => 'شكراً لك! وصل تقييمك إلى المحل.',

    'closed' => 'المحل لا يستقبل طلبات الآن. حاول بعد قليل أو اتصل بنا.',
    'closed_bar' => 'المحل لا يستقبل طلبات الآن',
    'busy_bar' => 'المحل مشغول الآن — وقت التحضير يزيد :m دقيقة',

    // success screen (platform: reference code, expected prep time, "Track orders")
    'placed_title' => 'تم استلام طلبك!',
    'placed_l' => 'وصل طلبك إلى المحل، وسنبدأ تجهيزه فور تأكيده.',
    'number' => 'رقم الطلب',
    'reference' => 'رمز الطلب',
    'prep' => 'وقت التحضير المتوقع',
    'arrival' => 'الوقت المتوقع للوصول',
    'arrival_shop' => 'يحدد المحل موعد الوصول ويظهر لك هنا.',
    'arrival_today' => 'اليوم',
    'arrival_between' => 'بين :from و :to',
    'arrival_day' => ':day، :time',
    'arrival_about' => 'حوالي :time',
    'arrival_wait' => 'يبدأ الوقت من لحظة تأكيد المحل لطلبك.',
    'arrival_left' => 'باقي :m تقريباً',
    'arrival_late' => 'تأخر طلبك عن الوقت المتوقع. اتصل بالمحل إن أردت الاستفسار.',
    'track_all' => 'تتبع الطلبات',

    // my orders and tracking
    'mine' => 'طلباتي',
    'mine_l' => 'تابع حالة طلباتك من هنا.',
    'none' => 'لا توجد لديك طلبات بعد.',
    'signed_in_as' => 'طلبات :name',
    'sign_out' => 'تسجيل الخروج',
    'sign_out_sure' => 'بعد الخروج لن تظهر طلباتك على هذا الجهاز مرة أخرى. متابعة؟',
    'signin_first' => 'سجّل دخولك من السلة لترى طلباتك.',
    'order' => 'طلب',
    'placed_at' => 'وقت الطلب',
    'where' => 'طريقة الاستلام',
    'payment' => 'الدفع',
    'items' => 'المنتجات',
    'notes' => 'ملاحظات الطلب',
    'subtotal' => 'المجموع الفرعي',
    'fee' => 'تكلفة التوصيل',
    'discount' => 'الخصم',
    'total' => 'المجموع',
    'cancelled_l' => 'تم إلغاء الطلب.',
    'reason' => 'السبب',
    'auto' => 'تتحدث الصفحة تلقائياً.',
];
