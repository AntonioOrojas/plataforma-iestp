<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alta personalizada de instituciones por el superadmin (marca propia + administrador inicial). */
class InstituteManagementTest extends TestCase
{
    private const SA = 'superadmin@plataforma-iestp.pe';

    private function payload(array $over = []): array
    {
        return [
            'code' => 'nuevo1', 'name' => 'IESTP Nuevo Horizonte', 'province' => 'Lima', 'district' => 'Ate', 'active' => '1',
            'brand_primary' => '#AA2233', 'brand_secondary' => '#112233', 'brand_welcome' => 'Bienvenidos al campus virtual',
            'admin_name' => 'Ana Directora', 'admin_email' => 'Ana.Admin@nuevo.edu.pe', ...$over,
        ];
    }

    public function test_superadmin_creates_branded_institute_with_initial_admin(): void
    {
        Storage::fake('public');
        $res = $this->as(self::SA)->post(route('institutes.store'), $this->payload(['logo' => UploadedFile::fake()->image('logo.png', 300, 120)]));
        $res->assertRedirect(route('institutes.index'))->assertSessionHas('warn');

        $inst = Institute::where('code', 'NUEVO1')->firstOrFail();
        $this->assertSame('#aa2233', $inst->brandPrimary());
        $this->assertSame('Bienvenidos al campus virtual', $inst->brandWelcome());
        $this->assertSame(13, $inst->setting('passing_grade'));
        Storage::disk('public')->assertExists($inst->logo_path);

        $admin = User::where('email', 'ana.admin@nuevo.edu.pe')->firstOrFail();
        $this->assertSame($inst->id, $admin->institute_id);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($admin->isCrossTenant());

        // Pantalla de acceso propia con su marca
        $this->post(route('logout'));
        $this->get(route('login.institute', 'nuevo1'))->assertOk()
            ->assertSee('IESTP Nuevo Horizonte')->assertSee('Bienvenidos al campus virtual')->assertSee('--brand:#aa2233', false);
    }

    public function test_only_superadmin_manages_institutes(): void
    {
        foreach (['admin@rioja.edu.pe', 'supervisor.pp147@dre-sanmartin.gob.pe', 'secretaria@rioja.edu.pe'] as $email) {
            $this->as($email)->get(route('institutes.index'))->assertForbidden();
            $this->as($email)->post(route('institutes.store'), $this->payload())->assertForbidden();
        }
        $this->assertFalse(Institute::where('code', 'NUEVO1')->exists());
    }

    public function test_rejects_svg_logo_invalid_colors_and_duplicate_code(): void
    {
        Storage::fake('public');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->as(self::SA)->post(route('institutes.store'), $this->payload([
            'code' => 'RIOJA', 'brand_primary' => 'red;background:url(x)', 'logo' => $svg,
        ]))->assertSessionHasErrors(['code', 'brand_primary', 'logo']);
    }

    public function test_update_keeps_academic_settings_and_toggle_disables_login_page(): void
    {
        $inst = Institute::where('code', 'RIOJA')->firstOrFail();
        $this->as(self::SA)->put(route('institutes.update', $inst), [
            'code' => 'RIOJA', 'name' => $inst->name, 'active' => '1', 'brand_primary' => '#008855', 'brand_secondary' => '#003322',
        ])->assertRedirect(route('institutes.index'));
        $inst->refresh();
        $this->assertSame('#008855', $inst->brandPrimary());
        $this->assertSame(13, (int) $inst->setting('passing_grade'));

        $this->post(route('institutes.toggle', $inst))->assertRedirect();
        $this->assertFalse($inst->refresh()->active);
        $this->post(route('logout'));
        $this->get(route('login.institute', 'rioja'))->assertNotFound();
    }

    public function test_delete_requires_code_and_is_refused_when_institute_has_data(): void
    {
        $this->as(self::SA)->post(route('institutes.store'), $this->payload(['code' => 'BORRAR']));
        $new = Institute::where('code', 'BORRAR')->firstOrFail();

        $this->delete(route('institutes.destroy', $new), ['confirm_code' => 'OTRO'])->assertSessionHasErrors('confirm_code');
        $this->assertTrue(Institute::whereKey($new->id)->exists());

        $this->delete(route('institutes.destroy', $new), ['confirm_code' => 'BORRAR'])->assertRedirect(route('institutes.index'));
        $this->assertFalse(Institute::whereKey($new->id)->exists());
        $this->assertFalse(User::where('email', 'ana.admin@nuevo.edu.pe')->exists());

        $rioja = Institute::where('code', 'RIOJA')->firstOrFail();
        $this->delete(route('institutes.destroy', $rioja), ['confirm_code' => 'RIOJA'])->assertSessionHasErrors('confirm_code');
        $this->assertTrue(Institute::whereKey($rioja->id)->exists());
    }

    public function test_index_and_login_show_vendor_branding(): void
    {
        $this->as(self::SA)->get(route('institutes.index'))->assertOk()->assertSee('Nueva institución')->assertSee('Intermovil Tec');
        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertSee('Una solución de')->assertSee('https://intermoviltec.com', false);
    }
}
