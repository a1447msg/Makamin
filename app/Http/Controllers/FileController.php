<?php

namespace App\Http\Controllers;

use App\Models\PrivateFile;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class FileController extends Controller
{
    private const MIME_BY_EXT = [
        'pdf' => ['application/pdf'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'txt' => ['text/plain'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:'.config('makamin.uploads.max_kb'),
            'purpose' => 'required|in:task_evidence,imported_result,attachment',
        ]);
        $f = $request->file('file');
        $ext = strtolower($f->getClientOriginalExtension());
        abort_unless(in_array($ext, config('makamin.uploads.mimes'), true), 422, 'نوع الملف غير مسموح.');
        // نتحقق من النوع الفعلي للمحتوى وليس الامتداد فقط
        $real = $f->getMimeType();
        abort_unless(in_array($real, self::MIME_BY_EXT[$ext] ?? [], true), 422, 'محتوى الملف لا يطابق امتداده.');
        $path = Storage::disk('local')->putFileAs('uploads/'.$request->user()->id, $f, Str::random(40).'.'.$ext);
        $file = PrivateFile::create([
            'owner_id' => $request->user()->id, 'club_id' => \App\Support\Access::currentClubId($request->user()),
            'purpose' => $request->purpose, 'path' => $path, 'original_name' => Str::limit(basename($f->getClientOriginalName()), 120, ''), 'mime' => $real, 'size' => $f->getSize(),
        ]);

        return response()->json(['id' => $file->id, 'name' => $file->original_name, 'size' => $file->size]);
    }

    /** رابط مؤقت موقع لمن يحق له فقط. */
    public static function tempUrl(PrivateFile $f): string
    {
        return URL::temporarySignedRoute('files.show', now()->addMinutes(10), ['file' => $f->id]);
    }

    public function show(Request $request, PrivateFile $file)
    {
        $viewer = $request->user();
        $owner = $file->owner;
        abort_unless($viewer->id === $owner->id || Access::canViewRaw($viewer, $owner), 403);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name, ['Content-Type' => $file->mime, 'X-Content-Type-Options' => 'nosniff']);
    }
}
