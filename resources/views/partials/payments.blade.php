@if ($payments->isEmpty())<p class="blank">لا توجد مدفوعات هنا.</p>@else
<table class="stack"><thead><tr><th>التاريخ</th>@if (empty($hide))<th>الطالب</th>@endif<th>الدورة</th><th>المبلغ</th><th>الطريقة</th><th>الالتزام بالموعد</th><th></th></tr></thead><tbody>
@foreach ($payments as $p)<tr class="{{ $p->voided_at ? 'void' : '' }}"><td>{{ ar_date($p->paid_on) }}</td>@if (empty($hide))<td>{{ $p->student->name }}</td>@endif<td>{{ $p->course->name }}</td><td>{{ money($p->amount) }}</td><td>{{ \App\Services\Lists::name('methods', $p->method) }}@if ($p->payer_account)<small class="mut"> من حساب {{ $p->payer_account }}</small>@endif</td>
    <td>@include('partials.when', ['when' => $p->voided_at ? null : ($dates[$p->id] ?? null)])</td>
    <td>@if ($p->voided_at)<em>ملغاة</em>@else<div class="row"><a class="btn small" href="{{ route('payments.receipt', $p) }}">إيصال</a>@can('payments.manage')<form method="post" action="{{ route('payments.void', $p) }}" data-confirm="إلغاء الدفعة؟">@csrf<button class="btn small danger">إلغاء</button></form>@endcan</div>@endif</td></tr>@endforeach
</tbody></table>@endif
