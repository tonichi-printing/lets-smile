<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;

class StoreImageController extends Controller
{
    public function store(Request $request)
    {
        $image = Image::make($request->image)->save(public_path('storage/sfds.jpg'));
        $image = $image->stream();
        Storage::put(config('filesystems.disks.s3.folder') . '/sfds.jpg', $image->__toString());
        return $request->image;
    }
}
