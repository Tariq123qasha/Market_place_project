@props([
    'icon' => 'fa-inbox',
    'title' => 'لا توجد بيانات',
    'description' => null,
    'action' => null,
    'actionText' => null,
    'actionUrl' => null,
])

<div class="flex flex-col items-center justify-center py-16 px-4 text-center">
    <div class="w-24 h-24 bg-gray-100 rounded-3xl flex items-center justify-center mb-6">
        <i class="fas {{ $icon }} text-4xl text-gray-400"></i>
    </div>
    <h3 class="text-lg font-bold text-gray-800 mb-2">{{ $title }}</h3>
    @if($description)
        <p class="text-gray-500 max-w-md mb-6">{{ $description }}</p>
    @endif
    @if($action)
        <a href="{{ $actionUrl }}" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-medium hover:bg-indigo-700 transition-colors">
            <i class="fas fa-plus ml-1"></i>
            {{ $actionText }}
        </a>
    @endif
</div>