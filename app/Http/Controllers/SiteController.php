<?php

namespace App\Http\Controllers;

use App\Models\AreaLayanan;
use App\Models\PengaturanChatbot;
use App\Models\PertanyaanUmum;
use App\Models\Promo;
use App\Support\LanggananSection;
use App\Support\PricingCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use TeleportLegacy\Helpers\WebsiteHelper;
use TeleportLegacy\Helpers\WhatsAppHelper;
use TeleportLegacy\Services\LayananKontak;

/**
 * Menu: Halaman Publik Informasi (`/paket`, `/faq`, `/promo`, `/lokasi`, `/kontak`, `/profil`)
 * Kegunaan: Menampilkan katalog paket internet, daftar FAQ, promo aktif, peta lokasi coverage area (Leaflet Map), formulir pesan kontak, dan profil perusahaan.
 */
class SiteController extends Controller
{
    /** @var \Illuminate\Support\Collection<string, string> */
    private $settings;

    public function __construct()
    {
        $this->settings = PengaturanChatbot::query()->pluck('nilai_pengaturan', 'kunci_pengaturan');
        $wa = $this->settings['company_whatsapp'] ?? '085155183049';

        View::share([
            'whatsappUrl' => WhatsAppHelper::toWaMeUrl($wa),
            'whatsappDisplay' => $wa,
            'companyEmail' => $this->settings['company_email'] ?? 'cs@teleport.co.id',
            'companyAddress' => $this->settings['company_address'] ?? 'Jakarta, Indonesia',
            'isHome' => false,
        ]);
    }

    public function packages()
    {
        $whatsappUrl = View::shared('whatsappUrl');

        return view('site.packages', [
            'pricingCatalog' => PricingCatalog::all(is_string($whatsappUrl) ? $whatsappUrl : null),
            'langganan' => LanggananSection::fromJson($this->settings['langganan_section_content'] ?? null),
            'currentPage' => 'paket',
            'pageOptions' => ['packagesCarousel' => true],
        ]);
    }

    public function faq()
    {
        $faqs = PertanyaanUmum::query()->where('aktif', 1)->orderBy('urutan')->get();

        return view('site.faq', ['faqs' => $faqs, 'currentPage' => 'faq']);
    }

    public function promo()
    {
        $promos = Promo::query()
            ->where('aktif', 1)
            ->whereDate('mulai', '<=', now())
            ->whereDate('berakhir', '>=', now())
            ->orderByDesc('mulai')
            ->get();

        return view('site.promo', ['promos' => $promos, 'currentPage' => 'promo']);
    }

    public function lokasi()
    {
        $areas = AreaLayanan::query()->where('aktif', 1)->orderBy('urutan')->get();
        $coverageAreas = $areas->map(fn (AreaLayanan $area) => [
            'id' => (string) ($area->kode ?: $area->area_layanan_id),
            'nama' => $area->nama,
            'status' => $area->status === 'soon' ? 'soon' : 'active',
            'lat' => (float) $area->latitude,
            'lng' => (float) $area->longitude,
            'warna' => $area->warna ?: null,
            'jarak_km' => $area->jarak_km !== null ? (float) $area->jarak_km : 8,
        ])->values();

        return view('site.lokasi', [
            'areas' => $areas,
            'coverageAreas' => $coverageAreas,
            'currentPage' => 'lokasi',
            'pageOptions' => ['leaflet' => true, 'coverageMap' => true],
        ]);
    }

    public function kontak()
    {
        return view('site.kontak', ['currentPage' => 'kontak']);
    }

    public function kontakSubmit(Request $request)
    {
        if (! WebsiteHelper::isEnabled()) {
            return back()->with('contact_error', 'Website sedang maintenance.');
        }

        $result = (new LayananKontak())->submit($request->only('nama', 'email', 'pesan'));

        return back()->with(
            $result['ok'] ? 'contact_success' : 'contact_error',
            $result['message']
        );
    }

    public function profil()
    {
        return view('site.profil', [
            'currentPage' => 'profil',
            'companyProfile' => [
                'company' => 'PT. Teleport Data Persada',
                'since' => '2020',
                'tagline' => 'Mitra konektivitas fiber untuk rumah dan bisnis',
                'description' => 'Kami membangun infrastruktur dan layanan internet yang berorientasi kualitas, stabilitas jaringan, serta pengalaman pelanggan yang cepat dan nyaman.',
                'vision' => 'Menyediakan konektivitas internet yang cepat, stabil, dan terjangkau di Indonesia.',
                'mission' => [
                    'Membangun jaringan fiber yang andal dengan uptime tinggi.',
                    'Memberikan dukungan pelanggan yang responsif dan solutif.',
                    'Terus memperluas cakupan layanan ke lebih banyak area.',
                ],
                'stats' => [
                    ['label' => 'Tahun Berdiri', 'value' => '2020'],
                    ['label' => 'Area Layanan Utama', 'value' => '6+ Kota'],
                    ['label' => 'Layanan Dukungan', 'value' => '24/7'],
                    ['label' => 'Target Uptime', 'value' => '99.5%'],
                ],
            ],
        ]);
    }
}
