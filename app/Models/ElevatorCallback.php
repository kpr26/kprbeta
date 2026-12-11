<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ElevatorCallback extends Model
{
    use HasFactory;

    protected $table = 'elevator_callbacks';

    protected $fillable = [
        'user_id',
        'updated_by',
        'brand',
        'category',
        'no_ticket',
        'date_of_breakdown',
        'elevator_unit',
        'description_of_malfunction',
        'indicator_at_panel',
        'error_code',
        'time_out_of_service',
        'time_of_return_to_service',
        'date_of_repair_completion',
        'type_of_corrective_action',
        'pic_kpr',
        'pic_bsl',
        'picture_1',
        'picture_2',
        'picture_3',
        'division',
        'dept',
        'is_manual_backdate',
    ];

    protected $casts = [
        'date_of_breakdown'         => 'date',
        'date_of_repair_completion' => 'date',
        'is_manual_backdate'        => 'boolean',
    ];

    /**
     * Daftar sub-grup Call Back Report: Schindler & Hyundai.
     */
    public static function brands(): array
    {
        return [
            'schindler' => [
                'key'           => 'schindler',
                'label'         => 'Schindler',
                'full_label'    => 'Elevator Schindler',
                'color'         => '#dc2626',
                'works_title'   => 'WORKS : ELEVATOR SCHINDLER KEMPINSKI RESIDENCE',
                'vendor_pic'       => 'PIC BSL (Berca Schindler)',
                'pic_column_label' => 'PIC BSL',
                'default_units'    => ['BRS', 'BRP-A', 'BRP-B', 'BRP-D', 'BRP-E', 'BRP-F'],
            ],
            'hyundai' => [
                'key'              => 'hyundai',
                'label'            => 'Hyundai',
                'full_label'       => 'Elevator Hyundai',
                'color'            => '#2563eb',
                'works_title'      => 'WORKS : ELEVATOR HYUNDAI KEMPINSKI RESIDENCE',
                'vendor_pic'       => 'PIC Hyundai',
                'pic_column_label' => 'PIC Hyundai',
                'default_units'    => ['BRP 01', 'BRP 02', 'BRP 03'],
            ],
        ];
    }

    /**
     * Daftar 4 kategori section persis sesuai template Excel Corrective Maintenance Log.
     */
    public static function categories(): array
    {
        return [
            'BREAKDOWNS' => [
                'key'   => 'BREAKDOWNS',
                'label' => 'BREAKDOWNS',
                'desc'  => 'Unit mati total / stuck / kegagalan operasional utama',
                'color' => '#ef4444',
            ],
            'INCONVENIENCES' => [
                'key'   => 'INCONVENIENCES',
                'label' => 'INCONVENIENCES',
                'desc'  => 'Gangguan kenyamanan (noise, shaking, display, tombol)',
                'color' => '#f59e0b',
            ],
            'ENTRAPMENTS' => [
                'key'   => 'ENTRAPMENTS',
                'label' => 'ENTRAPMENTS',
                'desc'  => 'Kejadian penumpang terjebak di dalam kabin lift',
                'color' => '#c084fc',
            ],
            'Internal Problem' => [
                'key'   => 'Internal Problem',
                'label' => 'Internal Problem',
                'desc'  => 'Permasalahan eksternal unit (power PLN, akses, pengguna)',
                'color' => '#38bdf8',
            ],
        ];
    }

    public static function resolveBrandKey(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $norm = Str::slug(trim($raw));
        $aliases = [
            'schindler'         => 'schindler',
            'berca'             => 'schindler',
            'bsl'               => 'schindler',
            'hyundai'           => 'hyundai',
            'hyundai-elevator'  => 'hyundai',
        ];

        $resolved = $aliases[$norm] ?? $norm;

        return array_key_exists($resolved, static::brands()) ? $resolved : null;
    }

    /**
     * Daftar unit resmi per sub-grup merk (Schindler & Hyundai).
     */
    public static function allowedUnits(?string $brand = null): array
    {
        $brands = static::brands();
        if ($brand && isset($brands[$brand])) {
            return $brands[$brand]['default_units'];
        }

        return collect($brands)
            ->flatMap(fn ($meta) => $meta['default_units'])
            ->values()
            ->all();
    }

    /**
     * Normalisasi variasi spasi/penulisan nama unit lift agar cocok dengan daftar resmi.
     */
    public static function normalizeUnit(?string $brand, ?string $raw): string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return '';
        }

        $compact = strtoupper(preg_replace('/[\s\-_]+/', '', $trimmed));
        $map = [
            'schindler' => [
                'BRS'  => 'BRS',
                'BRPA' => 'BRP-A',
                'BRPB' => 'BRP-B',
                'BRPD' => 'BRP-D',
                'BRPE' => 'BRP-E',
                'BRPF' => 'BRP-F',
            ],
            'hyundai' => [
                'BRP01' => 'BRP 01',
                'BRP1'  => 'BRP 01',
                'BRP02' => 'BRP 02',
                'BRP2'  => 'BRP 02',
                'BRP03' => 'BRP 03',
                'BRP3'  => 'BRP 03',
            ],
        ];

        if ($brand && isset($map[$brand][$compact])) {
            return $map[$brand][$compact];
        }

        return $trimmed;
    }

    public static function resolveCategory(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }

        $clean = strtoupper(preg_replace('/\s+/', ' ', trim($raw)));
        if (str_contains($clean, 'BREAKDOWN')) {
            return 'BREAKDOWNS';
        }
        if (str_contains($clean, 'INCONVENIENCE')) {
            return 'INCONVENIENCES';
        }
        if (str_contains($clean, 'ENTRAPMENT')) {
            return 'ENTRAPMENTS';
        }
        if (str_contains($clean, 'INTERNAL')) {
            return 'Internal Problem';
        }

        return null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getBrandMetaAttribute(): array
    {
        $brands = static::brands();

        return $brands[$this->brand] ?? $brands['schindler'];
    }

    public function getBrandLabelAttribute(): string
    {
        return $this->brand_meta['label'] ?? ucfirst((string) $this->brand);
    }

    public function getCategoryMetaAttribute(): array
    {
        $cats = static::categories();

        return $cats[$this->category] ?? $cats['BREAKDOWNS'];
    }

    public function getPicture1UrlAttribute(): ?string
    {
        return $this->picture_1 ? asset('storage/' . $this->picture_1) : null;
    }

    public function getPicture2UrlAttribute(): ?string
    {
        return $this->picture_2 ? asset('storage/' . $this->picture_2) : null;
    }

    public function getPicture3UrlAttribute(): ?string
    {
        return $this->picture_3 ? asset('storage/' . $this->picture_3) : null;
    }

    /**
     * Ambil Data URI base64 foto untuk keperluan PDF print preview agar gambar selalu tercetak tajam.
     */
    public function pictureDataUri(int $index): ?string
    {
        $field = 'picture_' . $index;
        $rel = $this->$field ?? null;
        if (! $rel) {
            return null;
        }

        $path = Storage::disk('public')->exists($rel)
            ? Storage::disk('public')->path($rel)
            : public_path('storage/' . ltrim($rel, '/\\'));

        if (! $path || ! file_exists($path)) {
            return $this->{$field . '_url'};
        }

        $bytes = @file_get_contents($path);
        if ($bytes === false || strlen($bytes) === 0) {
            return $this->{$field . '_url'};
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            default => 'image/jpeg',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    /**
     * Hitung durasi downtime (Time Out of Service -> Time of Return to Service / Completion Date).
     */
    public function getDurationMinutesAttribute(): ?int
    {
        if (! $this->date_of_breakdown || ! $this->time_out_of_service || ! $this->time_of_return_to_service) {
            return null;
        }

        try {
            $start = Carbon::parse($this->date_of_breakdown->toDateString() . ' ' . str_replace('.', ':', $this->time_out_of_service));
            $endDate = $this->date_of_repair_completion?->toDateString() ?? $this->date_of_breakdown->toDateString();
            $end = Carbon::parse($endDate . ' ' . str_replace('.', ':', $this->time_of_return_to_service));

            // Jika hari sama tapi jam return < jam out (lewat tengah malam), tambahkan 1 hari
            if ($end->lt($start) && $endDate === $this->date_of_breakdown->toDateString()) {
                $end->addDay();
            }

            return $end->gte($start) ? (int) $start->diffInMinutes($end) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getDurationLabelAttribute(): string
    {
        $mins = $this->duration_minutes;
        if ($mins === null) {
            return '—';
        }

        $hours = intdiv($mins, 60);
        $remMins = $mins % 60;

        if ($hours > 0 && $remMins > 0) {
            return "{$hours}j {$remMins}m";
        }
        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$remMins} mnt";
    }

    public function scopeFilter($query, array $filters)
    {
        if (! empty($filters['brand']) && $filters['brand'] !== 'all') {
            $resolvedBrand = static::resolveBrandKey((string) $filters['brand']);
            if ($resolvedBrand) {
                $query->where('brand', $resolvedBrand);
            }
        }

        if (! empty($filters['category']) && $filters['category'] !== 'all') {
            $resolvedCat = static::resolveCategory((string) $filters['category']);
            if ($resolvedCat) {
                $query->where('category', $resolvedCat);
            }
        }

        if (! empty($filters['periode']) && $filters['periode'] !== 'all' && preg_match('/^\d{4}-\d{2}$/', (string) $filters['periode'])) {
            [$y, $m] = array_map('intval', explode('-', (string) $filters['periode']));
            $query->whereYear('date_of_breakdown', $y)->whereMonth('date_of_breakdown', $m);
        }

        if (! empty($filters['elevator_unit']) && $filters['elevator_unit'] !== 'all') {
            $query->where('elevator_unit', 'like', '%' . trim((string) $filters['elevator_unit']) . '%');
        }

        if (! empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('no_ticket', 'like', "%{$s}%")
                    ->orWhere('elevator_unit', 'like', "%{$s}%")
                    ->orWhere('description_of_malfunction', 'like', "%{$s}%")
                    ->orWhere('indicator_at_panel', 'like', "%{$s}%")
                    ->orWhere('error_code', 'like', "%{$s}%")
                    ->orWhere('type_of_corrective_action', 'like', "%{$s}%")
                    ->orWhere('pic_kpr', 'like', "%{$s}%")
                    ->orWhere('pic_bsl', 'like', "%{$s}%");
            });
        }

        return $query;
    }
}
