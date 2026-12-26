<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberPhotoController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $path = $request->string('path')->value();
        $disk = Storage::disk('member_photos');

        abort_unless($path !== '' && $disk->exists($path), 404);

        return $disk->response($path, headers: ['Cache-Control' => 'private, max-age=300']);
    }
}
