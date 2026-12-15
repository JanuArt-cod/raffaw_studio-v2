<?php

namespace App\Http\Controllers\Admin\System;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminSiteSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/Settings', [
            'settings' => SiteSetting::allAsMap(),
            'settingItems' => SiteSetting::orderedItems(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'studio_name' => ['required', 'string', 'max:120'],
            'studio_tagline' => ['required', 'string', 'max:200'],
            'whatsapp_number' => ['required', 'string', 'max:80'],
            'submission_email' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $raw = trim((string) $value);
                    $normalized = preg_replace('/\s*\(placeholder\)\s*$/i', '', $raw) ?? $raw;
                    if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
                        $fail('Format email penerimaan materi tidak valid.');
                    }
                },
            ],
            'studio_address' => ['nullable', 'string', 'max:255'],
            'client_file_instructions' => ['required', 'string', 'max:1000'],
            'digital_products_store_url' => ['required', 'url:http,https', 'max:255'],
        ], [
            'studio_name.required' => 'Nama studio wajib diisi.',
            'studio_tagline.required' => 'Tagline studio wajib diisi.',
            'whatsapp_number.required' => 'Nomor WhatsApp resmi studio wajib diisi.',
            'submission_email.required' => 'Email penerimaan materi wajib diisi.',
            'client_file_instructions.required' => 'Instruksi pengiriman berkas klien wajib diisi.',
            'digital_products_store_url.required' => 'Tautan toko produk digital wajib diisi.',
            'digital_products_store_url.url' => 'Tautan toko produk digital harus berupa URL HTTP/HTTPS yang valid.',
        ]);

        $defaults = SiteSetting::defaults();

        DB::transaction(function () use ($validated, $defaults): void {
            foreach ($defaults as $key => $definition) {
                $newValue = trim((string) ($validated[$key] ?? ''));
                $isPlaceholder = stripos($newValue, 'placeholder') !== false;

                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    [
                        'group' => $definition['group'],
                        'label' => $definition['label'],
                        'value' => $newValue,
                        'is_placeholder' => $isPlaceholder,
                    ]
                );
            }
        });

        return back()->with('status', 'Pengaturan identitas studio dan operasional berhasil disimpan.');
    }
}