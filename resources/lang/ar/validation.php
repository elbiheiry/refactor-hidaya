<?php

return [

    /*
      |--------------------------------------------------------------------------
      | سطور لغة التحقق
      |--------------------------------------------------------------------------
      |
      | السطور التالية تحتوي على رسائل الخطأ الافتراضية التي يستخدمها
      | صنف المدقق. بعض هذه القواعد لها نسخ متعددة مثل قواعد الحجم.
      | يمكنك تعديل هذه الرسائل بما يناسب متطلبات تطبيقك.
      |
     */

    'accepted' => 'يجب قبول :attribute.',
    'active_url' => ':attribute ليس رابطًا صالحًا.',
    'after' => 'يجب أن يكون :attribute تاريخًا بعد :date.',
    'after_or_equal' => 'يجب أن يكون :attribute تاريخًا بعد أو يساوي :date.',
    'alpha' => 'قد يحتوي :attribute على حروف فقط.',
    'alpha_dash' => 'قد يحتوي :attribute على حروف وأرقام وشرطات.',
    'alpha_num' => 'قد يحتوي :attribute على حروف وأرقام فقط.',
    'array' => 'يجب أن يكون :attribute مصفوفة.',
    'before' => 'يجب أن يكون :attribute تاريخًا قبل :date.',
    'before_or_equal' => 'يجب أن يكون :attribute تاريخًا قبل أو يساوي :date.',
    'between' => [
        'numeric' => 'يجب أن يكون :attribute بين :min و :max.',
        'file' => 'يجب أن يكون حجم الملف :attribute بين :min و :max كيلوبايت.',
        'string' => 'يجب أن يكون طول النص :attribute بين :min و :max حرفًا.',
        'array' => 'يجب أن يحتوي :attribute بين :min و :max عنصرًا.',
    ],
    'boolean' => 'يجب أن تكون قيمة :attribute صحيحة أو خاطئة.',
    'confirmed' => 'تأكيد :attribute غير متطابق.',
    'date' => ':attribute ليس تاريخًا صالحًا.',
    'date_format' => ':attribute لا يتطابق مع الصيغة :format.',
    'different' => 'يجب أن يكون :attribute و :other مختلفين.',
    'digits' => 'يجب أن يحتوي :attribute على :digits رقمًا.',
    'digits_between' => 'يجب أن يكون :attribute بين :min و :max رقمًا.',
    'dimensions' => ':attribute يحتوي على أبعاد صورة غير صالحة.',
    'distinct' => 'حقل :attribute يحتوي على قيمة مكررة.',
    'email' => 'يجب أن يكون :attribute بريدًا إلكترونيًا صالحًا.',
    'exists' => ':attribute المحدد غير صالح.',
    'file' => 'يجب أن يكون :attribute ملفًا.',
    'filled' => 'حقل :attribute مطلوب.',
    'image' => 'يجب أن يكون :attribute صورة.',
    'in' => ':attribute المحدد غير صالح.',
    'in_array' => 'حقل :attribute غير موجود في :other.',
    'integer' => 'يجب أن يكون :attribute عددًا صحيحًا.',
    'ip' => 'يجب أن يكون :attribute عنوان IP صالحًا.',
    'ipv4' => 'يجب أن يكون :attribute عنوان IPv4 صالحًا.',
    'ipv6' => 'يجب أن يكون :attribute عنوان IPv6 صالحًا.',
    'json' => 'يجب أن يكون :attribute نص JSON صالحًا.',
    'max' => [
        'numeric' => 'قد لا يكون :attribute أكبر من :max.',
        'file' => 'قد لا يكون حجم الملف :attribute أكبر من :max كيلوبايت.',
        'string' => 'قد لا يزيد طول النص :attribute عن :max حرفًا.',
        'array' => 'قد لا يحتوي :attribute على أكثر من :max عنصر.',
    ],
    'mimes' => 'يجب أن يكون :attribute ملفًا من النوع: :values.',
    'mimetypes' => 'يجب أن يكون :attribute ملفًا من النوع: :values.',
    'min' => [
        'numeric' => 'يجب أن يكون :attribute على الأقل :min.',
        'file' => 'يجب أن يكون حجم الملف :attribute على الأقل :min كيلوبايت.',
        'string' => 'يجب أن يكون طول النص :attribute على الأقل :min حرفًا.',
        'array' => 'يجب أن يحتوي :attribute على الأقل :min عنصرًا.',
    ],
    'not_in' => ':attribute المحدد غير صالح.',
    'numeric' => 'يجب أن يكون :attribute رقمًا.',
    'present' => 'يجب أن يكون حقل :attribute موجودًا.',
    'regex' => ':attribute يجب أن يحتوي على رقم واحد على الأقل وحرف خاص، بالإضافة إلى أحرف كبيرة وصغيرة.',
    'required' => 'حقل :attribute مطلوب.',
    'required_if' => 'حقل :attribute مطلوب عندما يكون :other هو :value.',
    'required_unless' => 'حقل :attribute مطلوب إلا إذا كان :other ضمن :values.',
    'required_with' => 'حقل :attribute مطلوب عندما يكون :values موجودًا.',
    'required_with_all' => 'حقل :attribute مطلوب عندما تكون :values موجودة.',
    'required_without' => 'حقل :attribute مطلوب عندما لا تكون :values موجودة.',
    'required_without_all' => 'حقل :attribute مطلوب عندما لا تكون أي من :values موجودة.',
    'same' => 'يجب أن يتطابق :attribute و :other.',
    'size' => [
        'numeric' => 'يجب أن يكون :attribute بحجم :size.',
        'file' => 'يجب أن يكون حجم الملف :attribute :size كيلوبايت.',
        'string' => 'يجب أن يكون طول النص :attribute :size حرفًا.',
        'array' => 'يجب أن يحتوي :attribute على :size عنصرًا.',
    ],
    'string' => 'يجب أن يكون :attribute نصًا.',
    'timezone' => 'يجب أن يكون :attribute منطقة زمنية صالحة.',
    'unique' => 'تم استخدام :attribute بالفعل.',
    'uploaded' => 'فشل تحميل :attribute.',
    'url' => 'صيغة :attribute غير صالحة.',

    // Custom
    'recaptcha' => 'حقل :attribute غير صحيح.',

    /*
      |--------------------------------------------------------------------------
      | رسائل التحقق المخصصة
      |--------------------------------------------------------------------------
      |
      | هنا يمكنك تحديد رسائل التحقق المخصصة للسمات باستخدام
      | القاعدة "attribute.rule" لتسمية السطور. هذا يجعل من السهل
      | تحديد رسالة مخصصة لقاعدة معينة.
      |
     */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'رسالة مخصصة.',
        ],
    ],

    /*
      |--------------------------------------------------------------------------
      | أسماء السمات المخصصة
      |--------------------------------------------------------------------------
      |
      | السطور التالية تُستخدم لتبديل أسماء السمات بمكان الحقول
      | مع شيء أكثر وضوحًا للقارئ مثل عنوان البريد الإلكتروني بدلاً
      | من "email". هذا يساعدنا على جعل الرسائل أكثر وضوحًا.
      |
     */

    'attributes' => [
        'lang.en' => "العنوان بالإنجليزية",
        'title.en' => "العنوان بالإنجليزية",
        'description.en' => "الوصف بالإنجليزية",
    ],
];
