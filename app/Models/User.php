<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'role',
        'is_active',
        'email',
        'password',
        'foto_profil',
        'tanda_tangan',
    ];

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->foto_profil ? asset('storage/' . $this->foto_profil) : null;
    }

    public function getSignatureUrlAttribute(): ?string
    {
        return $this->tanda_tangan ? asset('storage/' . $this->tanda_tangan) : null;
    }

    /**
     * Dapatkan path fisik file tanda tangan digital di server lokal.
     */
    public function getSignaturePathAttribute(): ?string
    {
        if (empty($this->tanda_tangan)) {
            return null;
        }

        $clean = trim($this->tanda_tangan);
        $clean = ltrim($clean, '/\\');

        if (Storage::disk('public')->exists($clean)) {
            return Storage::disk('public')->path($clean);
        }

        if (str_starts_with($clean, 'storage/')) {
            $sub = substr($clean, 8);
            if (Storage::disk('public')->exists($sub)) {
                return Storage::disk('public')->path($sub);
            }
        }

        $pub = public_path('storage/' . $clean);
        if (file_exists($pub)) {
            return $pub;
        }

        $appPub = storage_path('app/public/' . $clean);
        if (file_exists($appPub)) {
            return $appPub;
        }

        if (file_exists($clean)) {
            return $clean;
        }

        return null;
    }

    /**
     * Cek apakah user memiliki tanda tangan digital yang valid dan file fisiknya ada.
     */
    public function hasSignature(): bool
    {
        return !empty($this->signature_path);
    }

    /**
     * Dapatkan representasi Base64 Data URI untuk embedding cepat & andal dalam print / PDF report.
     */
    public function getSignatureDataUriAttribute(): ?string
    {
        $path = $this->signature_path;
        if (!$path || !file_exists($path)) {
            return null;
        }

        $data = @file_get_contents($path);
        if ($data === false || strlen($data) === 0) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'         => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp'        => 'image/webp',
            'svg'         => 'image/svg+xml',
            default       => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin'], true);
    }

    public function isSupervisor(): bool
    {
        return in_array($this->role, ['eng_spv', 'supervisor', 'spv'], true);
    }

    public function canManageTenants(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor();
    }

    public function canModifyBillingData(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor();
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin', 'eng_admin'], true);
    }

    public function isGm(): bool
    {
        return in_array($this->role, ['gm', 'general_manager'], true);
    }

    /**
     * Role SPV ke atas (Engineering Supervisor, General Manager, Super Admin)
     * yang berwenang penuh melihat, menginput, mengedit, dan menghapus Master Equipment Data.
     */
    public function canManageEquipment(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor() || $this->isGm();
    }

    /**
     * Role yang diizinkan membuka & melihat Master Equipment Data (SPV ke atas dan Teknisi).
     */
    public function canViewEquipment(): bool
    {
        return $this->canManageEquipment() || $this->role === 'teknisi';
    }

    /**
     * Role yang diizinkan menginput data equipment baru (SPV ke atas dan Teknisi).
     */
    public function canInputEquipment(): bool
    {
        return $this->canManageEquipment() || $this->role === 'teknisi';
    }

    /**
     * Call Back Report dapat dilihat oleh seluruh role yang terautentikasi.
     */
    public function canViewCallbackReport(): bool
    {
        return true;
    }

    /**
     * Role yang boleh menginput Call Back Report: SPV, Super Admin, dan Teknisi.
     */
    public function canInputCallbackReport(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor() || $this->role === 'teknisi';
    }

    /**
     * Role yang berwenang mengedit & menghapus Call Back Report: HANYA SPV dan Super Admin.
     */
    public function canManageCallbackReport(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor();
    }

    /**
     * Semua role terautentikasi dapat membuka & melihat menu kWh Meter PA.
     */
    public function canViewKwhPa(): bool
    {
        return true;
    }

    /**
     * Role yang boleh menginput data baru kWh Meter PA hari ini: Teknisi, SPV, dan Super Admin.
     * Role GM dan role non-operasional lainnya hanya melihat (view-only).
     */
    public function canInputKwhPa(): bool
    {
        return $this->role === 'teknisi' || $this->isSuperAdmin() || $this->isSupervisor();
    }

    /**
     * Role yang boleh mengedit & melakukan input tanggal terlewat (backdate) kWh Meter PA:
     * SPV dan Super Admin.
     */
    public function canManageKwhPa(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor();
    }

    /**
     * Role yang boleh mengekspor laporan Excel kWh Meter PA (selain teknisi, karena teknisi hanya input).
     */
    public function canExportKwhPa(): bool
    {
        return $this->isSuperAdmin() || $this->isSupervisor() || $this->isAdmin() || $this->isGm();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
