<?php

namespace App\Http\Controllers;

use App\Models\LoginSlideModel;
use App\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Gestion des images défilantes de la page de connexion (super admin). */
class LoginSlideController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(LoginSlideModel::orderBy('sort_order')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'     => 'nullable|string|max:80',
            'subtitle'  => 'nullable|string|max:140',
            'image'     => 'required_without:image_url|nullable|image|max:5120|mimes:jpg,jpeg,png,webp,gif',
            'image_url' => 'required_without:image|nullable|url|max:500',
        ]);

        $path = $request->hasFile('image')
            ? UploadService::upload($request->file('image'), 'login-slides', 'slide')
            : $data['image_url'];

        $slide = LoginSlideModel::create([
            'title'      => $data['title'] ?? null,
            'subtitle'   => $data['subtitle'] ?? null,
            'image_path' => $path,
            'sort_order' => (int) LoginSlideModel::max('sort_order') + 1,
        ]);
        LoginSlideModel::flush();

        return response()->json($slide, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $slide = LoginSlideModel::findOrFail($id);
        $data = $request->validate([
            'title'     => 'nullable|string|max:80',
            'subtitle'  => 'nullable|string|max:140',
            'is_active' => 'nullable|boolean',
            'image'     => 'nullable|image|max:5120|mimes:jpg,jpeg,png,webp,gif',
        ]);

        if ($request->hasFile('image')) {
            $this->deleteFile($slide);
            $slide->image_path = UploadService::upload($request->file('image'), 'login-slides', 'slide');
            $slide->is_builtin = false;
        }
        foreach (['title', 'subtitle', 'is_active'] as $k) {
            if ($request->has($k)) $slide->{$k} = $data[$k] ?? ($k === 'is_active' ? false : null);
        }
        $slide->save();
        LoginSlideModel::flush();

        return response()->json($slide);
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'string'])['ids'];
        foreach ($ids as $i => $id) {
            LoginSlideModel::where('id', $id)->update(['sort_order' => $i + 1]);
        }
        LoginSlideModel::flush();

        return response()->json(['success' => true]);
    }

    public function destroy(string $id): JsonResponse
    {
        $slide = LoginSlideModel::findOrFail($id);
        $this->deleteFile($slide);
        $slide->delete();
        LoginSlideModel::flush();

        return response()->json(['success' => true]);
    }

    /** On ne supprime que les fichiers uploadés (pas les images prédéfinies ni les URL externes). */
    private function deleteFile(LoginSlideModel $slide): void
    {
        $p = (string) $slide->image_path;
        if ($p !== '' && !str_starts_with($p, '/') && !str_starts_with($p, 'http')) {
            UploadService::delete($p);
        }
    }
}
