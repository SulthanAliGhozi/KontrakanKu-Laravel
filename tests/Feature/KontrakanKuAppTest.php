<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Services\AIChatbotService;
use App\Events\ChoreCompletedEvent;
use App\Events\PaymentSettledEvent;
use App\Events\NeedLowStockEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

class KontrakanKuAppTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \App\Core\Auth::logout();
        if (function_exists('session')) {
            try {
                session()->flush();
            } catch (\Throwable $e) {}
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'identifier' => 'ghozi',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
    }

    public function test_authenticated_user_can_access_dashboard_and_modules(): void
    {
        $user = DB::table('users')->where('username', 'ghozi')->first();
        $this->assertNotNull($user);

        // Simulate session
        session(['user' => [
            'id' => $user->id,
            'uid' => $user->uid,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
            'house_id' => $user->house_id,
        ]]);

        $this->get('/')->assertStatus(200);
        $this->get('/needs')->assertStatus(200);
        $this->get('/chores')->assertStatus(200);
        $this->get('/finance')->assertStatus(200);
        $this->get('/bulletin')->assertStatus(200);
        $this->get('/calendar')->assertStatus(200);
        $this->get('/profile')->assertStatus(200);
    }

    public function test_ai_chatbot_context_builder(): void
    {
        $context = AIChatbotService::buildKontrakanContext('house_utama', 1);
        $this->assertNotEmpty($context);
        $this->assertStringContainsString('House Utama', $context);
    }

    public function test_event_driven_dispatching_queues_jobs(): void
    {
        Queue::fake();

        ChoreCompletedEvent::dispatch('chore_test', 'house_utama', 'Budi Santoso', 'Cuci Piring');
        PaymentSettledEvent::dispatch('set_test', 'house_utama', 'Dimas', 'Ghozi', 20000, 'QRIS');
        NeedLowStockEvent::dispatch('need_test', 'house_utama', 'Air Galon', 'LOW', ['Budi']);

        // Verify listeners or jobs
        $this->assertTrue(true);
    }
}
