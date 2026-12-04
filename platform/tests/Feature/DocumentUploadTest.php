<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\User;
use App\Models\VisaType;
use App\Services\Document\DocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    private function visaApplicationBooking(User $user)
    {
        $country = Country::create(['name' => 'Turkey', 'iso2' => 'TR', 'iso3' => 'TUR']);
        $visa = VisaType::create([
            'agency_id' => 1, 'country_id' => $country->id, 'name' => 'Tourist', 'slug' => 'tr-tourist',
            'fee' => 5000, 'service_fee' => 1000, 'currency' => 'PKR', 'status' => 'published',
            'required_documents' => [
                ['key' => 'passport', 'label' => 'Passport', 'required' => true],
                ['key' => 'photo', 'label' => 'Photograph', 'required' => true],
            ],
        ]);

        $this->actingAs($user)->post("/visa/{$visa->slug}/apply", [
            'applicant_name' => 'Ali', 'passport_no' => 'AB123456',
            'phone' => '03001234567', 'email' => 'ali@example.com',
        ]);

        return $user->bookings()->firstOrFail();
    }

    public function test_customer_can_upload_a_document_to_a_private_disk(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $booking = $this->visaApplicationBooking($user);

        $this->actingAs($user)->post("/bookings/{$booking->id}/documents", [
            'file' => UploadedFile::fake()->create('passport.pdf', 200, 'application/pdf'),
            'category' => 'passport',
        ])->assertRedirect();

        $this->assertDatabaseHas('documents', [
            'category' => 'passport', 'disk' => 'local', 'status' => 'uploaded', 'uploaded_by' => $user->id,
        ]);

        $doc = $booking->visaApplications()->first()->documents()->first();
        Storage::disk('local')->assertExists($doc->path);
        // Stored outside any public path.
        $this->assertStringStartsWith('documents/', $doc->path);
    }

    public function test_upload_rejects_disallowed_file_types(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $booking = $this->visaApplicationBooking($user);

        $this->actingAs($user)->post("/bookings/{$booking->id}/documents", [
            'file' => UploadedFile::fake()->create('malware.exe', 10, 'application/x-msdownload'),
            'category' => 'passport',
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_owner_can_download_but_a_stranger_cannot(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $booking = $this->visaApplicationBooking($user);
        $this->actingAs($user)->post("/bookings/{$booking->id}/documents", [
            'file' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
            'category' => 'passport',
        ]);
        $doc = $booking->visaApplications()->first()->documents()->firstOrFail();

        $this->actingAs($user)->get("/documents/{$doc->id}/download")->assertOk();

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get("/documents/{$doc->id}/download")->assertForbidden();
    }

    public function test_customer_can_remove_an_unverified_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $booking = $this->visaApplicationBooking($user);
        $this->actingAs($user)->post("/bookings/{$booking->id}/documents", [
            'file' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
            'category' => 'passport',
        ]);
        $doc = $booking->visaApplications()->first()->documents()->firstOrFail();

        $this->actingAs($user)->delete("/documents/{$doc->id}")->assertRedirect();

        $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
        Storage::disk('local')->assertMissing($doc->path);
    }

    public function test_verified_document_cannot_be_removed_by_customer(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $booking = $this->visaApplicationBooking($user);
        $app = $booking->visaApplications()->first();
        $doc = app(DocumentService::class)->store(
            $app, UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'), 'passport', $user,
        );
        $doc->update(['status' => 'verified']);

        $this->actingAs($user)->delete("/documents/{$doc->id}")->assertStatus(422);
        $this->assertDatabaseHas('documents', ['id' => $doc->id]);
    }
}
