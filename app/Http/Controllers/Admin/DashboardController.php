<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AreaLayanan;
use App\Models\BasisPengetahuan;
use App\Models\OrderPemasangan;
use App\Models\PesanChat;
use App\Models\PertanyaanUmum;
use App\Models\SesiChat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Menu: Dashboard Admin (`/admin`)
 * Kegunaan: Menampilkan ringkasan statistik aplikasi (total percakapan, sesi aktif, jumlah order, artikel KB, FAQ, dan intent terpopuler).
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_conversations' => SesiChat::query()->count(),
            'active_sessions' => SesiChat::query()->where('status', 'active')->count(),
            'total_messages' => PesanChat::query()->count(),
            'coverage_areas' => AreaLayanan::query()->where('aktif', 1)->count(),
            'total_orders' => OrderPemasangan::query()->count(),
            'orders_proses' => OrderPemasangan::query()->whereIn('status_order', ['PROSES', 'CONFIRMED'])->count(),
            'kb_articles' => BasisPengetahuan::query()->where('aktif', 1)->count(),
            'total_faqs' => PertanyaanUmum::query()->where('aktif', 1)->count(),
        ];

        $topIntents = DB::table('pesan_chat as pc')
            ->join('intent_nlp as i', 'pc.intent_nlp_id', '=', 'i.intent_nlp_id')
            ->where('pc.dibuat_pada', '>=', now()->subDays(7))
            ->groupBy('i.nama_intent')
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->limit(5)
            ->get([
                'i.nama_intent as intent',
                DB::raw('COUNT(*) as total'),
            ]);

        $recentChats = SesiChat::query()
            ->with('intent')
            ->withCount('pesan as msg_count')
            ->orderByDesc('mulai_pada')
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'admin' => Auth::guard('admin')->user(),
            'stats' => $stats,
            'topIntents' => $topIntents,
            'recentChats' => $recentChats,
        ]);
    }
}
