<!DOCTYPE html>
<html dir="rtl">
<head><meta charset="utf-8"></head>
<body>
    <h2>طلب إرجاع جديد 📦</h2>
    <p>تم تقديم طلب إرجاع رقم {{ $returnRequest->return_number }}</p>
    <p>المنتج: {{ $returnRequest->product->name }}</p>
    <p>بواسطة: {{ $returnRequest->customer->user->full_name }}</p>
    <p><a href="{{ route('branch.returns.show', $returnRequest) }}">عرض الطلب</a></p>
</body>
</html>