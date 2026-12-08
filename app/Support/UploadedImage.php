<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class UploadedImage
{
    public const RULE = 'nullable|file|image|mimes:jpg,jpeg,png,webp,gif|max:2048';

    public static function save(Model $model, string $directory, ?UploadedFile $file): void
    {
        $previous = $model->getOriginal('image');

        if ($file === null) {
            $model->save();
            return;
        }

        $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
        $file->move(storage_path('uploads/' . $directory), $name);

        try {
            $model->image = $name;
            $model->save();
        } catch (Throwable $exception) {
            self::delete($directory, $name);
            throw $exception;
        }

        self::delete($directory, $previous);
    }

    public static function response(string $directory, string $name)
    {
        $path = self::path($directory, $name);
        if ($path === null || !is_file($path)) {
            return response()->json(['message' => 'Image not found'], 404);
        }

        return new BinaryFileResponse($path, 200, [
            'X-Content-Type-Options' => 'nosniff',
        ], false);
    }

    public static function delete(string $directory, ?string $name): void
    {
        $path = self::path($directory, $name);
        if ($path !== null && is_file($path)) {
            app('files')->delete($path);
        }
    }

    private static function path(string $directory, ?string $name): ?string
    {
        if ($name === null || !preg_match('/\A[a-f0-9]{32}\.(?:jpe?g|png|webp|gif)\z/', $name)) {
            return null;
        }

        return storage_path('uploads/' . $directory . '/' . $name);
    }
}
