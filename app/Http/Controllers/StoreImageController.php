<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Storage;

class StoreImageController extends Controller
{
    public function store(Request $request)
    {
        $image = Image::make($request->image);
        $visitor_image_filename = str_random(40) . '.jpg';
        $image = $image->stream();
        Storage::put($visitor_image_filename, $image->__toString());
        return 'success';
    }
}
