<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_respuestas_web_incluyen_las_cabeceras_de_seguridad(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_no_envia_la_cabecera_obsoleta_x_xss_protection(): void
    {
        $this->get('/login')->assertHeaderMissing('X-XSS-Protection');
    }

    public function test_la_csp_restringe_scripts_y_permite_google_fonts(): void
    {
        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[^']+'(;|$)/", $csp);
        $this->assertStringNotContainsString("'unsafe-inline' 'nonce", $csp);
        $this->assertStringContainsString('https://fonts.googleapis.com', $csp);
        $this->assertStringContainsString("font-src 'self' https://fonts.gstatic.com", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_el_nonce_de_los_scripts_inline_coincide_con_la_csp_y_cambia_por_peticion(): void
    {
        $profesor = Usuario::factory()->profesor()->create();

        $primera = $this->actingAs($profesor)->get('/profesor/alumnos/create')->assertOk();
        preg_match("/'nonce-([^']+)'/", $primera->headers->get('Content-Security-Policy'), $m);
        $nonce = $m[1] ?? null;

        $this->assertNotEmpty($nonce);
        $this->assertStringContainsString('<script nonce="'.$nonce.'">', $primera->getContent());

        $segunda = $this->actingAs($profesor)->get('/profesor/alumnos/create');
        $this->assertStringNotContainsString($nonce, $segunda->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_solo_se_envia_por_https(): void
    {
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }
}
