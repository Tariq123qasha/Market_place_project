@extends('layouts.app')

@section('title', 'تعديل سبب إرجاع')

@section('content')
<div class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-3xl mx-auto px-4">
        <h1 class="text-2xl font-bold mb-6">تعديل سبب إرجاع</h1>
        <form action="{{ route('admin.returns.reasons.update', $reason) }}" method="POST" class="bg-white rounded-2xl p-6 border space-y-4">
            @csrf
            @method('PUT')
            @include('admin.returns.partials.reason-form')
            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-xl">تحديث</button>
        </form>
    </div>
</div>
@endsection