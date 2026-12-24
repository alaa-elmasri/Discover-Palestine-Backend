<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * عرض حسابات المستخدمين مع إمكانية البحث.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب حسابات المستخدمين بنجاح.',
            'data' => $users,
        ]);
    }

    /**
     * عرض بيانات مستخدم محدد.
     */
    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'تم جلب بيانات المستخدم بنجاح.',
            'data' => $user,
        ]);
    }

    /**
     * تعديل بيانات حساب مستخدم.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($id),
            ],
            'role' => ['sometimes', 'required', Rule::in(['admin', 'user'])],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'اسم المستخدم مطلوب.',
            'name.max' => 'اسم المستخدم يجب ألا يتجاوز 150 حرفًا.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'role.in' => 'نوع الحساب غير صالح.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        $user = DB::transaction(function () use ($id, $validated) {
            $user = User::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                isset($validated['role']) &&
                $user->role === 'admin' &&
                $validated['role'] === 'user'
            ) {
                User::where('role', 'admin')
                    ->lockForUpdate()
                    ->get();

                $adminCount = User::where('role', 'admin')->count();

                if ($adminCount <= 1) {
                    throw ValidationException::withMessages([
                        'role' => 'لا يمكن تغيير صلاحيات آخر مدير في النظام.',
                    ]);
                }
            }

            $user->update($validated);

            return $user->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل بيانات المستخدم بنجاح.',
            'data' => $user,
        ]);
    }

    /**
     * حذف حساب مستخدم نهائيًا.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        if ((int) $request->user()->id === $id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكنك حذف حسابك الحالي.',
            ], 403);
        }

        DB::transaction(function () use ($id) {
            $user = User::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->role === 'admin') {
                User::where('role', 'admin')
                    ->lockForUpdate()
                    ->get();

                $adminCount = User::where('role', 'admin')->count();

                if ($adminCount <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'لا يمكن حذف آخر مدير في النظام.',
                    ]);
                }
            }

            // حذف جميع توكنات تسجيل الدخول الخاصة بالمستخدم.
            $user->tokens()->delete();

            // حذف الحساب وبياناته التابعة عبر قيود قاعدة البيانات.
            $user->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'تم حذف حساب المستخدم وبياناته المرتبطة بنجاح.',
        ]);
    }
}
