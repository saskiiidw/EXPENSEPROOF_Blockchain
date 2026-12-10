<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_pages_render_successfully(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/transactions')->assertStatus(200);
        $this->get('/transactions/create')->assertStatus(200);
        $this->get('/verify')->assertStatus(200);
        $this->get('/explorer')->assertStatus(200);
    }

    public function test_edit_and_delete_routes_are_not_exposed_for_transactions(): void
    {
        $this->delete('/transactions/TXN-20261208-SAMPLE')->assertStatus(405);
        $this->put('/transactions/TXN-20261208-SAMPLE')->assertStatus(405);
        $this->patch('/transactions/TXN-20261208-SAMPLE')->assertStatus(405);
    }
}
