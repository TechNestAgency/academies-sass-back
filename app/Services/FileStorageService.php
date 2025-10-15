<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileStorageService
{
    /**
     * Store an uploaded file and return the file path
     */
    public function storeFile(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): string
    {
        // Ensure directory exists
        $fullDirectory = Storage::disk($disk)->path($directory);
        if (!is_dir($fullDirectory)) {
            Storage::disk($disk)->makeDirectory($directory);
        }
        
        // Generate a unique filename
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        
        // Store the file
        $path = $file->storeAs($directory, $filename, $disk);
        
        return $path;
    }

    /**
     * Store an uploaded image and return the file path
     */
    public function storeImage(UploadedFile $file, string $directory = 'images', string $disk = 'public'): string
    {
        // Validate that it's an image
        if (!$file->isValid() || !str_starts_with($file->getMimeType(), 'image/')) {
            throw new \InvalidArgumentException('File must be a valid image');
        }

        // Check file size (max 2MB)
        if ($file->getSize() > 2 * 1024 * 1024) {
            throw new \InvalidArgumentException('Image size must be less than 2MB');
        }

        return $this->storeFile($file, $directory, $disk);
    }

    /**
     * Delete a file from storage
     */
    public function deleteFile(string $path, string $disk = 'public'): bool
    {
        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->delete($path);
        }
        
        return false;
    }

    /**
     * Get the full URL for a stored file
     */
    public function getFileUrl(string $path, string $disk = 'public'): string
    {
        return Storage::disk($disk)->url($path);
    }

    /**
     * Store academy logo
     */
    public function storeAcademyLogo(UploadedFile $file): string
    {
        return $this->storeImage($file, 'academies/logos');
    }

    /**
     * Store user avatar
     */
    public function storeUserAvatar(UploadedFile $file): string
    {
        return $this->storeImage($file, 'users/avatars');
    }
}
