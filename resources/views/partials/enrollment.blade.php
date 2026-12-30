<details class="edit"><summary>خصم أو تعديل</summary>
    <form method="post" action="{{ route('enrollments.update', $e) }}">@csrf @method('PUT')
        <label><span>السعر المتفق عليه</span><input type="number" step="any" name="price" value="{{ $e->price }}" required></label>
        <label><span>خصم (بالسالب) أو إضافة</span><input type="number" step="any" name="adjustment" value="{{ $e->adjustment }}"></label>
        <label><span>سبب التعديل</span><input name="adjustment_note" value="{{ $e->adjustment_note }}"></label>
        <label><span>تاريخ التسجيل</span><input type="date" name="joined_on" value="{{ $e->joined_on }}" required></label>
        <label><span>موعد أول دفعة</span><input type="date" name="due_on" value="{{ $e->due_on }}"></label>
        <label><span>تاريخ الخروج</span><input type="date" name="left_on" value="{{ $e->left_on }}"></label>
        <p class="mut">يُعاد حساب المستحق عن كامل مدة التسجيل بالسعر الجديد. إذا تُرك موعد أول دفعة فارغاً، يكون يوم التسجيل، ثم اليوم نفسه من كل شهر في الاشتراك الشهري.</p><button class="btn main">حفظ</button></form>
    <form method="post" action="{{ route('enrollments.destroy', $e) }}" data-confirm="حذف التسجيل؟">@csrf @method('DELETE')<button class="btn danger">حذف التسجيل</button></form></details>
