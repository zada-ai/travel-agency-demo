<?php

namespace App\Services\Document;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Secure document storage for customer uploads (passport, photo, payment proof…).
 *
 * Files land on the PRIVATE `local` disk — never the public disk — so they are
 * reachable only by streaming through DocumentController with an authorization
 * check. Paths are namespaced per documentable so one applicant's files can
 * never collide with or leak into another's.
 */
class DocumentService
{
    /** Disk that is not web-accessible. */
    public const DISK = 'local';

    /**
     * Store an uploaded file against a documentable (VisaApplication,
     * PackageRegistration, …) and record a Document row.
     */
    public function store(Model $documentable, UploadedFile $file, string $category, ?User $uploader = null): Document
    {
        $folder = sprintf(
            'documents/%s/%d',
            Str::of(class_basename($documentable))->snake()->plural(),
            $documentable->getKey(),
        );

        // Random stored name keeps the original filename out of the path while we
        // preserve it in the DB column for display.
        $stored = Str::random(40) . '.' . strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs($folder, $stored, ['disk' => self::DISK]);

        return $documentable->documents()->create([
            'agency_id' => $documentable->agency_id ?? 1,
            'category' => $category,
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $uploader?->id,
            'status' => 'uploaded',
        ]);
    }

    /** Delete the stored file and its record. */
    public function delete(Document $document): void
    {
        Storage::disk($document->disk)->delete($document->path);
        $document->delete();
    }
}
