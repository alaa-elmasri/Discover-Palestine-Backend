<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Public Comments
    |--------------------------------------------------------------------------
    */

    /**
     * عرض التعليقات المعتمدة لمحتوى معين.
     */
    public function index(int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $comments = Comment::where('content_id', $content->id)
            ->where('status', 'approved')
            ->with('user:id,name')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب التعليقات بنجاح.',
            'data' => $comments,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | User Comments
    |--------------------------------------------------------------------------
    */

    /**
     * إضافة تعليق جديد.
     */
    public function store(Request $request, int $contentId): JsonResponse
    {
        $content = Content::where('status', 'published')
            ->findOrFail($contentId);

        $validated = $request->validate([
            'comment' => [
                'required',
                'string',
                'max:5000',
            ],
        ], [
            'comment.required' => 'نص التعليق مطلوب.',
            'comment.string' => 'صيغة التعليق غير صحيحة.',
            'comment.max' => 'التعليق يجب ألا يتجاوز 5000 حرف.',
        ]);

        $comment = Comment::create([
            'user_id' => $request->user()->id,
            'content_id' => $content->id,
            'comment' => trim($validated['comment']),
            'status' => 'pending',
        ]);

        $comment->load('user:id,name');

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال تعليقك، وهو بانتظار موافقة الإدارة.',
            'data' => $comment,
        ], 201);
    }

    /**
     * تعديل تعليق المستخدم الحالي.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $comment = Comment::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'comment' => [
                'required',
                'string',
                'max:5000',
            ],
        ], [
            'comment.required' => 'نص التعليق مطلوب.',
            'comment.string' => 'صيغة التعليق غير صحيحة.',
            'comment.max' => 'التعليق يجب ألا يتجاوز 5000 حرف.',
        ]);

        $comment->update([
            'comment' => trim($validated['comment']),
            'status' => 'pending',
        ]);

        $comment->load('user:id,name');

        return response()->json([
            'success' => true,
            'message' => 'تم تعديل التعليق، وهو بانتظار موافقة الإدارة مجددًا.',
            'data' => $comment,
        ]);
    }

    /**
     * حذف تعليق المستخدم الحالي.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $comment = Comment::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم حذف التعليق بنجاح.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Admin Comments Management
    |--------------------------------------------------------------------------
    */

    /**
     * عرض جميع التعليقات للمدير.
     */
    public function adminIndex(): JsonResponse
    {
        $comments = Comment::with([
            'user:id,name,email',
            'content:id,title_ar,title_en,type',
        ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'تم جلب جميع التعليقات بنجاح.',
            'data' => $comments,
        ]);
    }

    /**
     * تغيير حالة التعليق بواسطة المدير.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in(['pending', 'approved', 'hidden']),
            ],
        ], [
            'status.required' => 'حالة التعليق مطلوبة.',
            'status.in' => 'حالة التعليق غير صحيحة.',
        ]);

        $comment = Comment::findOrFail($id);

        $comment->update([
            'status' => $validated['status'],
        ]);

        $comment->load([
            'user:id,name',
            'content:id,title_ar,title_en,type',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث حالة التعليق بنجاح.',
            'data' => $comment,
        ]);
    }
}
