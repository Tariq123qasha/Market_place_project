<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
        <h3 class="font-bold text-gray-800">
            <i class="fas fa-paper-plane ml-1 text-indigo-500"></i> اختبار البريد الإلكتروني
        </h3>
    </div>
    <div class="p-6">
        <form action="{{ route('admin.settings.test-email') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <div class="md:col-span-2">
                <input type="email" name="email" required
                       class="w-full px-4 py-2.5 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                       placeholder="أدخل بريد إلكتروني لاختبار الإرسال">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition">
                    <i class="fas fa-paper-plane ml-1"></i> إرسال بريد تجريبي
                </button>
            </div>
        </form>
    </div>
</div>