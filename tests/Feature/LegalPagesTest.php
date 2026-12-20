<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_privacy_page_is_public_and_lists_location_usage(): void
    {
        $response = $this->get('/privacy');

        $response->assertOk()
            ->assertSee('Maggadit Attendance')
            ->assertSee('سياسة الخصوصية')
            ->assertSee('الموقع الجغرافي')
            ->assertSee('Privacy Policy');
    }

    public function test_support_page_is_public_and_shows_contact(): void
    {
        $response = $this->get('/support');

        $response->assertOk()
            ->assertSee('الدعم والمساعدة')
            ->assertSee(config('hr.brand.legal_email'))
            ->assertSee('Support');
    }

    public function test_legal_pages_use_the_configured_application_name(): void
    {
        config(['app.name' => 'Maggadit Attendance']);

        $this->get('/privacy')->assertSee('Maggadit Attendance');
        $this->get('/support')->assertSee('Maggadit Attendance');
    }
}
