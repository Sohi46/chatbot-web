<?php

namespace Tests\Unit;

use App\Models\Administrator;
use App\Support\HakAksesAdmin;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class HakAksesAdminTest extends TestCase
{
    public function test_page_from_route(): void
    {
        $this->assertEquals('livechat', HakAksesAdmin::pageFromRoute('admin.livechat.index'));
        $this->assertEquals('livechat', HakAksesAdmin::pageFromRoute('admin.livechat.sessions'));
        $this->assertEquals('livechat', HakAksesAdmin::pageFromRoute('admin.livechat.messages'));
        $this->assertEquals('livechat', HakAksesAdmin::pageFromRoute('admin.livechat.send'));
        $this->assertEquals('conversations', HakAksesAdmin::pageFromRoute('admin.conversations.index'));
    }

    public function test_operator_can_access_livechat(): void
    {
        $operator = new Administrator([
            'administrator_id' => 999,
            'username' => 'operator_test',
            'peran' => 'operator',
            'aktif' => 1,
        ]);

        Auth::guard('admin')->setUser($operator);

        $this->assertTrue(HakAksesAdmin::bolehLihat('livechat'));
        $this->assertTrue(HakAksesAdmin::bolehTulis('livechat'));
        $this->assertTrue(HakAksesAdmin::bolehAksesRoute('admin.livechat.index'));
        $this->assertTrue(HakAksesAdmin::bolehAksesRoute('admin.livechat.send', 'POST'));
    }
}
