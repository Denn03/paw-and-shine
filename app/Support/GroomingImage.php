<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class GroomingImage
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=5000,max_height=5000'];

    public static function save(Request $request, array $data, Model $model, string $directory): Model
    {
        $values = Arr::except($data, 'image');
        $disk = Storage::disk('local');
        $newPath = null;
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store($directory, 'local');
            if (! $newPath) {
                throw ValidationException::withMessages(['image' => 'The image could not be saved. Please try again.']);
            }
            $values['image_path'] = $newPath;
        }

        try {
            [$saved, $oldPath] = DB::transaction(function () use ($model, $values) {
                $saved = $model->exists ? $model->newQuery()->lockForUpdate()->findOrFail($model->getKey()) : $model;
                $oldPath = $saved->image_path;
                $saved->fill($values)->save();

                return [$saved, $oldPath];
            }, 5);
        } catch (Throwable $error) {
            if ($newPath) {
                $disk->delete($newPath);
            }
            throw $error;
        }

        if ($newPath && $oldPath) {
            $disk->delete($oldPath);
        }

        return $saved;
    }

    public static function response(?string $path)
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
