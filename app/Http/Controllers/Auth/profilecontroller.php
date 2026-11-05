<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * عرض صفحة الملف الشخصي
     */
    public function edit(): View
    {
        return view('profile.edit', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * تحديث المعلومات الشخصية
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'last_name'  => ['required', 'string', 'max:50'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email,' . auth()->id()],
            'phone'      => ['nullable', 'string', 'max:20', 'unique:users,phone,' . auth()->id()],
            'avatar'     => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $user = auth()->user();

        // رفع الصورة الشخصية (إن وجدت)
        if ($request->hasFile('avatar')) {
            $this->deleteOldAvatar($user);

            $file = $request->file('avatar');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('avatars'), $filename);
            $user->avatar_url = asset('avatars/' . $filename);
        }

        $user->update($request->only('first_name', 'last_name', 'email', 'phone'));

        return redirect()->route('profile.edit')
            ->with('success', 'تم تحديث الملف الشخصي بنجاح');
    }

    /**
     * تحديث الصورة الشخصية فقط (AJAX)
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $user = auth()->user();

        $this->deleteOldAvatar($user);

        $file = $request->file('avatar');
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('avatars'), $filename);
        $avatarUrl = asset('avatars/' . $filename);

        $user->update(['avatar_url' => $avatarUrl]);

        return response()->json([
            'success'    => true,
            'avatar_url' => $avatarUrl,
            'message'    => 'تم تحديث الصورة الشخصية بنجاح',
        ]);
    }

    /**
     * تحديث كلمة المرور
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة',
        ]);

        auth()->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('profile.edit')
            ->with('success', 'تم تغيير كلمة المرور بنجاح');
    }

    /**
     * حذف الحساب
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = auth()->user();
        auth()->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'تم حذف الحساب بنجاح');
    }

    /**
     * حذف الصورة القديمة من المجلد العام إذا كانت موجودة
     */
    private function deleteOldAvatar($user): void
    {
        if ($user->avatar_url && !str_contains($user->avatar_url, 'ui-avatars.com')) {
            $oldPath = public_path(parse_url($user->avatar_url, PHP_URL_PATH));
            if (file_exists($oldPath)) {
                unlink($oldPath);
            }
        }
    }
}