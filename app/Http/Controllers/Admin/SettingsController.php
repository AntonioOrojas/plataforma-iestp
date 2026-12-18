<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Support\Tenant;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    private const ALL_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'csv', 'txt', 'mp4', 'mp3', 'html', 'zip', 'jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:admin.institucion');
    }

    public function edit()
    {
        return view('admin.settings', ['inst' => Institute::findOrFail($this->tenant->id()), 'allExt' => self::ALL_EXT]);
    }

    public function update(Request $request)
    {
        $inst = Institute::findOrFail($this->tenant->id());
        $data = $request->validate([
            'name' => 'required|string|max:255', 'modular_code' => 'nullable|string|max:20', 'address' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255', 'email' => 'nullable|email', 'phone' => 'nullable|string|max:30',
            'allowed_extensions' => 'required|array|min:1', 'allowed_extensions.*' => 'in:'.implode(',', self::ALL_EXT),
            'max_upload_mb' => 'required|integer|min:1|max:200', 'passing_grade' => 'required|numeric|min:10|max:20',
            'student_code_format' => ['required', 'string', 'max:40', 'regex:/\{SEQ\}/'], 'receipt_series' => 'required|alpha_num|max:6',
            'max_absence_percent' => 'required|integer|min:1|max:100',
        ]);
        $settings = collect($data)->only(array_keys(Institute::DEFAULT_SETTINGS))->all();
        // Conserva claves que no gestiona esta pantalla (p. ej. 'brand', definida por el superadmin).
        $inst->update([...collect($data)->only(['name', 'modular_code', 'address', 'website', 'email', 'phone'])->all(), 'settings' => [...($inst->settings ?? []), ...$settings]]);

        return back()->with('ok', 'Configuración guardada.');
    }
}
