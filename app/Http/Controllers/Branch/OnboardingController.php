<?php

namespace App\Http\Controllers\Branch;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Store;
use App\Services\BranchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(
        protected BranchService $branchService
    ) {}

    /**
     * عرض صفحة إعداد المتجر (لأول مرة)
     */
    public function showForm(): View|RedirectResponse
    {
        $user = auth()->user();

        // إذا كان المستخدم ليس فرعاً أو أنه أكمل الإعداد بالفعل
        if (!$user->isBranch()) {
            return redirect()->route('dashboard')
                ->with('error', 'هذه الصفحة مخصصة للفروع فقط');
        }

        // إذا كان الفرع موجوداً بالفعل ولديه متجر
        if ($user->branch && $user->branch->store) {
            return redirect()->route('branch.dashboard');
        }

        return view('branch.onboarding');
    }

    /**
     * حفظ بيانات المتجر المبدئية
     */
    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();

        if (!$user->isBranch()) {
            return redirect()->route('dashboard');
        }

        $request->validate([
            'store_name'        => ['required', 'string', 'max:150', 'unique:stores,name'],
            'store_description' => ['nullable', 'string', 'max:1000'],
            'category_id'       => ['nullable', 'exists:categories,id'],
            'phone'             => ['nullable', 'string', 'max:20'],
            'whatsapp'          => ['nullable', 'string', 'max:20'],
            'country'           => ['nullable', 'string', 'max:100'],
            'city'              => ['nullable', 'string', 'max:100'],
            'address'           => ['nullable', 'string', 'max:255'],
            'logo'              => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        DB::transaction(function () use ($user, $request) {
            // إنشاء سجل الفرع إذا لم يكن موجوداً (يُفترض أنه أنشئ عند التسجيل، لكن احتياطاً)
            $branch = Branch::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'status' => 'pending',
                    'plan'   => 'basic',
                ]
            );

            // رفع الشعار إن وجد
            $logoUrl = null;
            if ($request->hasFile('logo')) {
                $file = $request->file('logo');
                $filename = time() . '_logo_' . $file->getClientOriginalName();
                $file->move(public_path('stores'), $filename);
                $logoUrl = asset('stores/' . $filename);
            }

            // إنشاء المتجر
            Store::create([
                'branch_id'     => $branch->id,
                'name'          => $request->store_name,
                'slug'          => \Illuminate\Support\Str::slug($request->store_name) . '-' . $branch->id,
                'description'   => $request->store_description,
                'logo_url'      => $logoUrl,
                'category_id'   => $request->category_id,
                'phone'         => $request->phone,
                'whatsapp'      => $request->whatsapp,
                'country'       => $request->country,
                'city'          => $request->city,
                'address'       => $request->address,
                'status'        => 'inactive',
            ]);
        });

        return redirect()->route('branch.pending')
            ->with('success', 'تم إنشاء متجرك وهو قيد المراجعة الآن');
    }
}