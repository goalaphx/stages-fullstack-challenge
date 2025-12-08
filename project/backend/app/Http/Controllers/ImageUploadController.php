<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadController extends Controller
{
    /**
     * Handle image upload.
     */
    public function upload(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|file|max:10240', // max 10MB
        ]);

        if (!$request->hasFile('image')) {
            return response()->json(['error' => 'No image provided'], 400);
        }

        // sizes config
        $sizes = [
            'large' => 1200,
            'medium' => 800,
            'thumb' => 300,
        ];
        $quality = 80;

        $image = $request->file('image');
        $ext = strtolower($image->getClientOriginalExtension());
        $basename = Str::random(20);
        $disk = Storage::disk('public');

        $img = Image::make($image->getRealPath())->orientate();

        $urls = [];

        foreach ($sizes as $label => $maxWidth) {
            $clone = clone $img;
            // resize keeping aspect ratio
            $clone->resize($maxWidth, null, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });

            // save original-format
            $filename = "images/{$basename}_{$label}.{$ext}";
            $disk->put($filename, (string) $clone->encode($ext, $quality));
            $urls[$label] = '/storage/' . $filename;

            // save webp
            $webpFilename = "images/{$basename}_{$label}.webp";
            $disk->put($webpFilename, (string) $clone->encode('webp', $quality));
            $urls["{$label}_webp"] = '/storage/' . $webpFilename;
        }

        // also save original (if needed)
        $originalFilename = "images/{$basename}_original.{$ext}";
        $disk->putFileAs('images', $image, "{$basename}_original.{$ext}");
        $urls['original'] = '/storage/' . $originalFilename;

        return response()->json([
            'message' => 'Image uploaded and optimized',
            'paths' => $urls,
        ], 201);
    }

    /**
     * Delete an uploaded image.
     */
    public function delete(Request $request)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        $path = $request->input('path');

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
            return response()->json(['message' => 'Image deleted successfully']);
        }

        return response()->json(['error' => 'Image not found'], 404);
    }
}

