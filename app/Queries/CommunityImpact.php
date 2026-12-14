<?php

namespace App\Queries;

use App\Enums\ItemStatus;
use App\Models\Faculty;
use App\Models\Item;
use App\Models\PointEntry;
use App\Models\RemadePost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CommunityImpact
{
    public function campus(): array
    {
        return [
            'materials_saved' => $this->originalItems()->sum('items.estimated_weight'),
            'handovers' => $this->verifiedItems()->count(),
            'projects' => RemadePost::count(),
        ];
    }

    public function forStudent(User $student): array
    {
        $contribution = $this->students()->whereKey($student->id)->firstOrFail();

        return [
            'materials_saved' => $contribution->materials_saved,
            'eco_points' => $contribution->eco_points,
            'handovers' => $this->verifiedItems()->where(fn ($items) => $items
                ->whereBelongsTo($student, 'owner')->orWhereBelongsTo($student, 'receiver'))->count(),
            'projects' => RemadePost::whereBelongsTo($student, 'author')->count(),
        ];
    }

    public function students(): Builder
    {
        $studentWeights = $this->originalItems()->select('items.owner_id')
            ->selectRaw('SUM(items.estimated_weight) AS materials_saved')
            ->groupBy('items.owner_id');
        $studentPoints = PointEntry::query()->select('user_id')->selectRaw('SUM(points) AS eco_points')
            ->groupBy('user_id');

        return User::query()->select('users.id', 'users.name', 'users.faculty_id')
            ->leftJoinSub($studentWeights, 'student_weights', 'student_weights.owner_id', '=', 'users.id')
            ->leftJoinSub($studentPoints, 'student_points', 'student_points.user_id', '=', 'users.id')
            ->selectRaw('COALESCE(student_weights.materials_saved, 0) AS materials_saved')
            ->selectRaw('COALESCE(student_points.eco_points, 0) AS eco_points');
    }

    public function faculties(): Builder
    {
        return Faculty::query()->select('faculties.id', 'faculties.name')
            ->leftJoinSub($this->students(), 'contributions', 'contributions.faculty_id', '=', 'faculties.id')
            ->selectRaw('COALESCE(SUM(contributions.materials_saved), 0) AS materials_saved')
            ->selectRaw('COALESCE(SUM(contributions.eco_points), 0) AS eco_points')
            ->groupBy('faculties.id', 'faculties.name');
    }

    private function verifiedItems(): Builder
    {
        return Item::visible()->where('items.status', ItemStatus::Given)
            ->whereNotNull('items.given_at')->whereNotNull('items.receiver_id');
    }

    private function originalItems(): Builder
    {
        return $this->verifiedItems()->whereNull('items.source_item_id');
    }
}
