<?php

return [
    'required' => 'حقل :attribute مطلوب.', 'required_if' => 'حقل :attribute مطلوب.', 'required_without' => 'حقل :attribute مطلوب.',
    'string' => 'حقل :attribute يجب أن يكون نصاً.', 'numeric' => 'حقل :attribute يجب أن يكون رقماً.', 'integer' => 'حقل :attribute يجب أن يكون عدداً صحيحاً.',
    'array' => 'اختيار :attribute غير صحيح.', 'boolean' => 'اختيار :attribute غير صحيح.', 'in' => 'اختيار :attribute غير صحيح.', 'exists' => 'اختيار :attribute غير موجود.',
    'email' => 'أدخل بريداً إلكترونياً صحيحاً.', 'unique' => ':attribute مستخدم من قبل.', 'confirmed' => 'تأكيد :attribute غير مطابق.',
    'current_password' => 'كلمة المرور الحالية غير صحيحة.', 'date_format' => 'صيغة :attribute غير صحيحة.',
    'after' => ':attribute يجب أن يكون بعد :date.', 'after_or_equal' => ':attribute يجب ألا يسبق :date.', 'before_or_equal' => ':attribute لا يكون في المستقبل.',
    'min' => ['numeric' => 'أقل قيمة لحقل :attribute هي :min.', 'string' => ':attribute يجب ألا يقل عن :min أحرف.', 'array' => 'اختر :min على الأقل.'],
    'max' => ['numeric' => 'أكبر قيمة لحقل :attribute هي :max.', 'string' => ':attribute يجب ألا يزيد على :max حرفاً.', 'array' => 'اختر :max على الأكثر.'],
    'between' => ['numeric' => ':attribute يجب أن يكون بين :min و:max.'],
    'attributes' => [
        'name' => 'الاسم', 'email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور', 'current_password' => 'كلمة المرور الحالية', 'capacity' => 'السعة',
        'course_id' => 'الدورة', 'room_id' => 'القاعة', 'teacher_id' => 'المدرس', 'student_id' => 'الطالب', 'enrollment_id' => 'الطالب والدورة', 'type' => 'النوع',
        'date' => 'التاريخ', 'starts_at' => 'وقت البداية', 'ends_at' => 'وقت النهاية', 'until' => 'تاريخ نهاية التكرار', 'days' => 'أيام التكرار',
        'billing' => 'نظام الرسوم', 'price' => 'السعر', 'package_size' => 'عدد حصص الباقة', 'teacher_pay' => 'نظام أجر المدرس', 'teacher_pay_value' => 'أجر المدرس أو نسبته',
        'starts_on' => 'تاريخ البداية', 'ends_on' => 'تاريخ النهاية', 'joined_on' => 'تاريخ التسجيل', 'left_on' => 'تاريخ الخروج', 'adjustment' => 'التعديل',
        'amount' => 'المبلغ', 'method' => 'طريقة الدفع', 'paid_on' => 'تاريخ الدفع', 'spent_on' => 'التاريخ', 'title' => 'البيان', 'category' => 'التصنيف', 'month' => 'الشهر',
        'monthly_salary' => 'الراتب الشهري', 'phone' => 'رقم التواصل', 'birth_date' => 'تاريخ الميلاد', 'address' => 'مكان السكن', 'gender' => 'الجنس', 'guardian_phone' => 'رقم ولي الأمر', 'payer_account' => 'اسم الحساب', 'due_on' => 'موعد أول دفعة', 'guardian_job' => 'مهنة ولي الأمر', 'grade' => 'الصف', 'guardian' => 'ولي الأمر', 'notes' => 'الملاحظات', 'note' => 'الملاحظة',
        'center_name' => 'اسم المركز', 'currency' => 'العملة', 'opens_at' => 'بداية الدوام', 'closes_at' => 'نهاية الدوام', 'permissions' => 'الصلاحيات',
    ],
];
