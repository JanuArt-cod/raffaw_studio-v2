<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'label',
        'value',
        'is_placeholder',
    ];

    protected function casts(): array
    {
        return [
            'is_placeholder' => 'boolean',
        ];
    }

    /**
     * @return array<string, array{group: string, label: string, value: string, is_placeholder: bool}>
     */
    public static function defaults(): array
    {
        return [
            'studio_name' => [
                'group' => 'identity',
                'label' => 'Nama Studio',
                'value' => 'Raffaw Studio',
                'is_placeholder' => false,
            ],
            'studio_tagline' => [
                'group' => 'identity',
                'label' => 'Tagline Studio',
                'value' => 'One Stop Creative & Digital Solutions',
                'is_placeholder' => false,
            ],
            'whatsapp_number' => [
                'group' => 'contact',
                'label' => 'WhatsApp Resmi Studio',
                'value' => '+62 811-0000-0000 (Placeholder)',
                'is_placeholder' => true,
            ],
            'submission_email' => [
                'group' => 'contact',
                'label' => 'Email Penerimaan Materi',
                'value' => 'halo@raffawstudio.id (Placeholder)',
                'is_placeholder' => true,
            ],
            'studio_address' => [
                'group' => 'contact',
                'label' => 'Alamat / Kota Operasional Studio',
                'value' => 'Indonesia (Alamat Resmi Belum Dikonfirmasi — Placeholder)',
                'is_placeholder' => true,
            ],
            'google_maps_embed_url' => [
                'group' => 'contact',
                'label' => 'URL Embed Google Maps',
                'value' => '',
                'is_placeholder' => false,
            ],
            'tiktok_url' => [
                'group' => 'social',
                'label' => 'URL Profil TikTok',
                'value' => '',
                'is_placeholder' => false,
            ],
            'instagram_url' => [
                'group' => 'social',
                'label' => 'URL Profil Instagram',
                'value' => '',
                'is_placeholder' => false,
            ],
            'youtube_url' => [
                'group' => 'social',
                'label' => 'URL Channel YouTube',
                'value' => '',
                'is_placeholder' => false,
            ],
            'linkedin_url' => [
                'group' => 'social',
                'label' => 'URL Profil LinkedIn',
                'value' => '',
                'is_placeholder' => false,
            ],
            'client_file_instructions' => [
                'group' => 'operations',
                'label' => 'Instruksi Pengiriman Berkas Klien (Halaman Ajukan Layanan)',
                'value' => 'Sertakan tautan Google Drive (akses lihat) atau kirim berkas ukuran besar ke email resmi dengan subjek nomor referensi.',
                'is_placeholder' => false,
            ],
            'digital_products_store_url' => [
                'group' => 'operations',
                'label' => 'Tautan Toko Produk Digital',
                'value' => 'https://lynk.id/raffawstudio',
                'is_placeholder' => false,
            ],
            'running_text_enabled' => [
                'group' => 'showcase',
                'label' => 'Aktifkan Running Text Beranda',
                'value' => '1',
                'is_placeholder' => false,
            ],
            'running_text_items' => [
                'group' => 'showcase',
                'label' => 'Teks Running Text (Pisahkan dengan |)',
                'value' => 'Percetakan Profesional | Desain Grafis | Pengelolaan Sistem | Pengembangan Website & Aplikasi',
                'is_placeholder' => false,
            ],
            'tiktok_videos_json' => [
                'group' => 'showcase',
                'label' => 'Daftar Video TikTok (JSON)',
                'value' => '[]',
                'is_placeholder' => false,
            ],
            'google_reviews_json' => [
                'group' => 'showcase',
                'label' => 'Daftar Ulasan Google (JSON)',
                'value' => '[]',
                'is_placeholder' => false,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function allAsMap(): array
    {
        $map = [];
        foreach (self::defaults() as $key => $definition) {
            $map[$key] = $definition['value'];
        }

        $stored = self::query()->pluck('value', 'key')->all();
        foreach ($stored as $key => $value) {
            $map[$key] = (string) ($value ?? '');
        }

        $map['running_text_enabled'] = filter_var(
            $map['running_text_enabled'] ?? true,
            FILTER_VALIDATE_BOOLEAN
        );

        return $map;
    }

    /**
     * @return list<array{key: string, group: string, label: string, value: string, is_placeholder: bool}>
     */
    public static function orderedItems(): array
    {
        $stored = self::query()->get()->keyBy('key');
        $items = [];

        foreach (self::defaults() as $key => $definition) {
            $record = $stored->get($key);
            $items[] = [
                'key' => $key,
                'group' => $record?->group ?? $definition['group'],
                'label' => $record?->label ?? $definition['label'],
                'value' => (string) ($record?->value ?? $definition['value']),
                'is_placeholder' => $record ? (bool) $record->is_placeholder : $definition['is_placeholder'],
            ];
        }

        return $items;
    }
}