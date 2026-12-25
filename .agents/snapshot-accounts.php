<?php

use App\Models\EmployeeInformation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

if (! app()->environment('snapshot')) {
    throw new RuntimeException('This resets every password, so it only runs on the restored database copy.');
}

User::query()->toBase()->update(['password' => Hash::make('password')]);

preg_match_all('/<x-login-link email="([^"]+)"/', file_get_contents(resource_path('views/auth/login.blade.php')), $links);

$signature = 'data:image/svg+xml;base64,'.base64_encode(<<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="320" height="100" viewBox="0 0 320 100"><text x="160" y="62" text-anchor="middle" font-family="cursive" font-size="36" font-style="italic" fill="#1e3a8a">Sample Signature</text></svg>
SVG);

User::whereIn('email', $links[1])->doesntHave('signature')->get()
    ->each(fn (User $user) => $user->signature()->create(['content' => $signature]));

EmployeeInformation::whereNull('contact_number')
    ->whereHas('user', fn ($query) => $query->whereIn('email', $links[1]))
    ->update(['contact_number' => '09010000000']);
