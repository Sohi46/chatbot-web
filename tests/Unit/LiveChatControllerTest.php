<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\LiveChatController;
use App\Models\Administrator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LiveChatControllerTest extends TestCase
{
    public function test_live_chat_controller_index_returns_view(): void
    {
        $controller = new LiveChatController();
        $view = $controller->index();
        $this->assertEquals('admin.livechat.index', $view->name());
    }
}
