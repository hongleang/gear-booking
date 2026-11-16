<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Http\Resources\InspectionPhotoResource;
use App\Models\Inspection;
use App\Models\InspectionPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\BuildsInspections;
use Tests\TestCase;

class InspectionPhotoAccessTest extends TestCase
{
    use BuildsInspections;
    use RefreshDatabase;

    private InspectionPhoto $photo;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(InspectionPhoto::DISK);

        $path = UploadedFile::fake()->image('front.jpg')->store('inspections', InspectionPhoto::DISK);
        $this->photo = InspectionPhoto::factory()->create(['path' => $path]);
    }

    private function signedUrl(int $minutes = InspectionPhotoResource::URL_LIFETIME_MINUTES): string
    {
        return URL::temporarySignedRoute('inspection-photos.show', now()->addMinutes($minutes), ['photo' => $this->photo->id]);
    }

    public function testASignedInUserCanViewAPhotoThroughASignedUrl(): void
    {
        $response = $this->actingAs(User::factory()->staff()->create())->get($this->signedUrl());

        $response->assertOk();
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function testALoggedOutRequestIsRefusedEvenWithAValidSignature(): void
    {
        $this->get($this->signedUrl())->assertRedirect(route('login'));
    }

    public function testPhotoUrlsExpire(): void
    {
        $url = $this->signedUrl();
        $user = User::factory()->create();

        $this->travel(InspectionPhotoResource::URL_LIFETIME_MINUTES + 1)->minutes();

        $response = $this->actingAs($user)->get($url);

        $response->assertRedirect(route('dashboard'));
        $this->assertFalse($response->headers->has('Content-Disposition'));
    }

    public function testATamperedOrMissingSignatureIsRefused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get($this->signedUrl().'0')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('inspection-photos.show', $this->photo))
            ->assertRedirect(route('dashboard'));
    }

    public function testTheDetailPageGivesExpiringSignedPhotoUrls(): void
    {
        $booking = $this->bookingWithItems(BookingStatus::CheckedOut, 1);
        $inspection = Inspection::factory()->create(['booking_item_id' => $booking->items[0]->id]);
        $this->photo->update(['inspection_id' => $inspection->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('bookings.show', $booking))
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.data.items.0.inspections.0.photos.0.id', $this->photo->id)
                ->where('booking.data.items.0.inspections.0.photos.0.url', fn (string $url) => str_contains($url, 'signature=')
                    && str_contains($url, 'expires=')));
    }
}
