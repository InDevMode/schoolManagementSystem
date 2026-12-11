<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDocumentModel;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserDocumentController extends Controller
{
    /** Retourne l'utilisateur ciblé s'il appartient à l'école de l'acteur (le super admin voit tout). */
    private function targetUser(string $userId): User
    {
        $actor = Auth::user();
        $q = User::where('id', $userId);
        if ($actor->user_type !== 0) {
            $q->where('school_id', $actor->school_id);
        }
        return $q->firstOrFail();
    }

    public function index(string $userId): JsonResponse
    {
        $user = $this->targetUser($userId);

        return response()->json(
            UserDocumentModel::where('user_id', $user->id)->latest()->get()
        );
    }

    public function store(Request $request, string $userId): JsonResponse
    {
        $user = $this->targetUser($userId);

        $data = $request->validate([
            'title' => 'nullable|string|max:150',
            'file'  => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,jpg,jpeg,png,webp',
        ]);

        $meta = UploadService::uploadAttachment($request->file('file'), 'user-documents/' . $user->id, 'doc');

        $doc = UserDocumentModel::create([
            'user_id'     => $user->id,
            'school_id'   => $user->school_id,
            'uploaded_by' => Auth::id(),
            'title'       => trim($data['title'] ?? '') ?: pathinfo($meta['original_name'], PATHINFO_FILENAME),
            'file_name'   => $meta['original_name'],
            'file_path'   => $meta['path'],
            'file_ext'    => $meta['ext'],
            'file_size'   => $meta['size'],
        ]);

        return response()->json($doc, 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $doc = UserDocumentModel::findOrFail($id);
        $this->targetUser($doc->user_id);

        UploadService::delete($doc->file_path);
        $doc->delete();

        return response()->json(['success' => true]);
    }
}
