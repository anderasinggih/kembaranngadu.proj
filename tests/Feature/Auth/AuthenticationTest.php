<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('login screen redirects from /login to /admin/login', function () {
    $this->get('/login')->assertRedirect('/admin/login');

    $this->get('/admin/login')
        ->assertOk()
        ->assertSeeVolt('pages.auth.login');
});

test('admin users can authenticate using the login screen', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasNoErrors()
        ->assertRedirect('/admin/dashboard');

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors()
        ->assertNoRedirect();

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user);

    $component = Volt::test('layout.navigation');

    $component->call('logout');

    $component
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
});
