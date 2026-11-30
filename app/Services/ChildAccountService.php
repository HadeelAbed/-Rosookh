<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\ParentChild;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ChildAccountService
{
    /**
     * Create a child account and link it to the given parent.
     *
     * @param  array{nickname:string,birth_year:int,email?:string,password?:string,avatar_id?:string,relationship?:string,gender?:string}  $data
     */
    public function create(User $parent, array $data): User
    {
        $child = User::create([
            'name' => $data['nickname'],
            'email' => $data['email'] ?? $this->generateEmail($parent),
            'password' => Hash::make($data['password'] ?? Str::random(20)),
            'type' => User::TYPE_CHILD,
            'is_active' => true,
        ]);

        $child->assignRole('child');

        Profile::create([
            'user_id' => $child->id,
            // يحدّد صيغة المخاطبة والصوت في واجهة الطفل (male/female)
            'gender' => in_array($data['gender'] ?? null, ['male', 'female'], true) ? $data['gender'] : null,
        ]);

        ChildProfile::create([
            'user_id' => $child->id,
            'nickname' => $data['nickname'],
            'birth_year' => $data['birth_year'],
            'avatar_id' => $data['avatar_id'] ?? 'avatar_1',
        ]);

        ParentChild::create([
            'parent_id' => $parent->id,
            'child_id' => $child->id,
            'status' => 'active',
            'approved_at' => now(),
            'relationship' => $data['relationship'] ?? 'parent',
        ]);

        return $child;
    }

    private function generateEmail(User $parent): string
    {
        return "child_{$parent->id}_".uniqid().'@rosookh.local';
    }
}
