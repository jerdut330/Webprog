<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'github_id', 'faculty_id', 'major', 'whatsapp', 'avatar',
    ];

    protected $hidden = [
        'email', 'password', 'github_id', 'remember_token', 'whatsapp',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_blocked' => 'boolean',
        ];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function pointEntries(): HasMany
    {
        return $this->hasMany(PointEntry::class);
    }

    /**
     * Save the profile form. A new avatar is stored first; if saving the
     * row fails we delete the new file, and after success we delete the old one.
     */
    public function updateProfile(array $data, ?UploadedFile $avatar, bool $removeAvatar): void
    {
        if (isset($data['whatsapp'])) {
            $data['whatsapp'] = ltrim($data['whatsapp'], '+');
        }
        unset($data['remove_avatar'], $data['avatar']);

        if ($avatar) {
            $data['avatar'] = $avatar->store('avatars', 'public');
            if (! $data['avatar']) {
                throw ValidationException::withMessages(['avatar' => __('Unable to store your avatar. Please try again.')]);
            }
        } elseif ($removeAvatar) {
            $data['avatar'] = null;
        }

        try {
            [$student, $previous] = DB::transaction(function () use ($data) {
                $student = User::lockForUpdate()->findOrFail($this->id);
                if (array_key_exists('whatsapp', $data) && $data['whatsapp'] === null && $student->hasOutstandingItems()) {
                    throw ValidationException::withMessages([
                        'whatsapp' => __('Keep a WhatsApp number while you have available items or active requests on your items.'),
                    ]);
                }

                $previous = $student->avatar;
                $student->update($data);

                return [$student, $previous];
            });
        } catch (Throwable $exception) {
            if (isset($data['avatar'])) {
                Storage::disk('public')->delete($data['avatar']);
            }

            throw $exception;
        }

        if ($previous && $previous !== $student->avatar) {
            Storage::disk('public')->delete($previous);
        }
    }

    // True while people may still need this student's WhatsApp to pick something up.
    public function hasOutstandingItems(): bool
    {
        return Item::visible()->whereBelongsTo($this, 'owner')->where(fn ($items) => $items
            ->where('status', ItemStatus::Reserved)
            ->orWhere(fn ($available) => $available->available())
            ->orWhereHas('requests', fn ($requests) => $requests->active()))->exists();
    }
}
