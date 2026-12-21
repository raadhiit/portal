<?php

namespace Tests\Feature;

use App\Models\Employee;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    public function test_public_directory_only_returns_matching_names_and_emails(): void
    {
        $contact = ['nama' => 'Dina Putri', 'email' => 'staff@example.com'];
        Employee::create($contact);
        Employee::create(['nama' => 'Ayu', 'email' => 'other@example.com']);
        $this->get('/direktori')->assertOk()->assertSee('Direktori Karyawan')->assertDontSee($contact['email']);
        foreach (['Putri', 'staff'] as $query) {
            $this->getJson('/direktori/cari?q='.$query)->assertOk()->assertJsonPath('data', [$contact]);
        }
        foreach (['Di', '  Di ', '___', '%%%'] as $query) {
            $this->getJson('/direktori/cari?q='.urlencode($query))->assertOk()->assertJsonPath('data', []);
        }
    }

    public function test_default_and_filtered_lists_are_paginated(): void
    {
        foreach (range(1, 11) as $i) {
            Employee::create(['nama' => "Dina $i", 'email' => "staff$i@example.com"]);
        }
        Employee::create(['nama' => 'Zaki', 'email' => 'other@example.com']);
        $this->getJson('/direktori/cari')->assertJsonCount(10, 'data')
            ->assertJson(['page' => 1, 'last' => 2, 'total' => 12]);
        $this->getJson('/direktori/cari?q=&page=2')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.nama', 'Zaki');
        $this->getJson('/direktori/cari?q=Dina&page=2')->assertJsonCount(1, 'data')
            ->assertJson(['page' => 2, 'last' => 2, 'total' => 11]);
    }

    public function test_directory_limits_requests(): void
    {
        foreach (range(1, 30) as $i) {
            $this->getJson('/direktori/cari')->assertOk();
        }
        $this->getJson('/direktori/cari?q=Dina')->assertTooManyRequests();
    }
}
