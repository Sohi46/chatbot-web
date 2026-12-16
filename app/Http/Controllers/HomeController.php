<?php

namespace App\Http\Controllers;

use App\Models\AreaLayanan;
use App\Models\FiturLayanan;
use App\Models\PengaturanChatbot;
use App\Models\Promo;
use App\Support\LanggananSection;
use App\Support\PricingCatalog;
use TeleportLegacy\Helpers\WhatsAppHelper;

/**
 * Menu: Halaman Utama (Beranda / `/`)
 * Kegunaan: Menampilkan landing page utama website, banner promo, paket unggulan, dan statistik.
 */
class HomeController extends Controller
{
    public function index()
    {
        $promos = Promo::query()
            ->where('aktif', 1)
            ->whereDate('mulai', '<=', now())
            ->whereDate('berakhir', '>=', now())
            ->orderByDesc('mulai')
            ->limit(6)
            ->get();
        $fitur = FiturLayanan::query()->where('aktif', 1)->orderBy('urutan')->get();

        $settings = PengaturanChatbot::query()->pluck('nilai_pengaturan', 'kunci_pengaturan');
        $wa = $settings['company_whatsapp'] ?? '085155183049';
        $whatsappUrl = WhatsAppHelper::toWaMeUrl($wa);

        return view('home', [
            'pricingCatalog' => PricingCatalog::all($whatsappUrl),
            'promos' => $promos,
            'fitur' => $fitur,
            'sectionTitle' => $settings['layanan_section_title'] ?? 'FITUR LAYANAN',
            'langganan' => LanggananSection::fromJson($settings['langganan_section_content'] ?? null),
            'whatsappUrl' => $whatsappUrl,
            'whatsappDisplay' => $wa,
            'companyEmail' => $settings['company_email'] ?? 'cs@teleport.co.id',
            'companyAddress' => $settings['company_address'] ?? "Jakarta, Indonesia",
            'isHome' => true,
            'currentPage' => 'beranda',
            'pageOptions' => [
                'isHome' => true,
                'packagesCarousel' => true,
                'layananCarousel' => true,
            ],
        ]);
    }
}
