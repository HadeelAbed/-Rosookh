<?php

use App\Models\Ayah;
use App\Models\ChildProfile;
use App\Models\MemorizationPlan;
use App\Models\PlanItem;
use App\Models\PlanItemFactory;
use App\Models\Session;
use App\Models\Surah;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

uses()->beforeEach(function () {
    Artisan::call('migrate:fresh --seed');
});

uses()->afterEach(function () {
    Artisan::call('migrate:fresh');
});

/*
|--------------------------------------------------------------------------
| Test Suite Configuration
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class);

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/

function actingAsAdult(): User
{
    $user = User::factory()->adult()->create();
    $user->assignRole('adult');

    return $user;
}

function actingAsChild(): User
{
    $user = User::factory()->child()->create();
    $user->assignRole('child');
    ChildProfile::factory()->create(['user_id' => $user->id]);

    return $user;
}

function actingAsParent(): User
{
    $user = User::factory()->parent()->create();
    $user->assignRole('parent');

    return $user;
}

function actingAsAdmin(): User
{
    $user = User::factory()->admin()->create();
    $user->assignRole('admin');

    return $user;
}

function createSurah(array $attributes = []): Surah
{
    return Surah::factory()->create($attributes);
}

function createAyah(Surah $surah, array $attributes = []): Ayah
{
    return Ayah::factory()->forSurah($surah)->create($attributes);
}

function createPlan(User $user, array $attributes = []): MemorizationPlan
{
    return MemorizationPlan::factory()->forUser($user)->create($attributes);
}

function createPlanItem(MemorizationPlan $plan, array $attributes = []): PlanItem
{
    return PlanItemFactory::factory()->forPlan($plan, $attributes['order_index'] ?? 1)->create($attributes);
}

function createSession(User $user, array $attributes = []): Session
{
    return Session::factory()->forUser($user)->create($attributes);
}
