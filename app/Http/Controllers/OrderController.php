<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AreaLayanan;
use App\Models\OrderPemasangan;
use App\Models\PengaturanChatbot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use TeleportLegacy\Helpers\WebsiteHelper;
use TeleportLegacy\Helpers\WhatsAppHelper;
use TeleportLegacy\Services\LayananOrderPemasangan;

/**
 * Menu: Form Pasang Baru / Order (`/order`, `/order/sukses`)
 * Kegunaan: Menangani formulir pendaftaran pasang baru internet, upload foto KTP, hitung PPN & promo, simpan order, serta buat link laporan WhatsApp.
 */
class OrderController extends Controller
{
    public function create(Request $request)
    {
        if (! WebsiteHelper::isEnabled()) {
            return redirect()->route('home');
        }

        $service = new LayananOrderPemasangan();
        $slug = (string) $request->query('paket', '');
        $selectedPackage = $slug !== '' ? $service->findPackageBySlug($slug) : null;

        $allPackages = array_values(array_filter(
            $service->listActivePackages(),
            static fn (array $p): bool => ($p['jenis_layanan'] ?? 'fiber_optic') === 'fiber_optic'
        ));

        $coverageAreas = AreaLayanan::query()
            ->where('aktif', 1)
            ->orderBy('urutan')
            ->get()
            ->map(fn ($row) => [
                'id' => (string) $row->kode,
                'nama' => (string) $row->nama,
                'lat' => (float) $row->latitude,
                'lng' => (float) $row->longitude,
                'status' => (string) $row->status,
            ])
            ->all();

        return view('order.form', [
            'service' => $service,
            'selectedPackage' => $selectedPackage,
            'allPackages' => $allPackages,
            'salesList' => $service->listSalesNames(),
            'previewId' => $service->previewNextIdOrder(),
            'today' => now()->toDateString(),
            'coverageAreas' => $coverageAreas,
            'whatsappUrl' => $this->whatsappUrl(),
        ]);
    }

    public function store(Request $request)
    {
        if (! WebsiteHelper::isEnabled()) {
            return redirect()->route('home');
        }

        $service = new LayananOrderPemasangan();
        $slug = (string) $request->input('paket_slug', '');

        $pkgId = (int) $request->input('paket_internet_id', 0);
        $pkg = $pkgId > 0 ? $service->findPackageById($pkgId) : null;
        if (! $pkg && $slug !== '') {
            $pkg = $service->findPackageBySlug($slug);
        }
        if (! $pkg) {
            return redirect()->route('order.create', array_filter(['paket' => $slug ?: null]))
                ->with('order_error', 'Pilih paket internet terlebih dahulu.');
        }

        $slug = (string) ($pkg['slug'] ?? $slug);

        $data = $request->validate([
            'nama_customer' => ['required', 'string', 'max:80'],
            'alamat_pemasangan' => ['required', 'string'],
            'no_telepon' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:80'],
            'sales_marketing' => ['required', 'string', 'max:60'],
            'catatan' => ['nullable', 'string'],
            'tanggal_order' => ['nullable', 'date'],
            'link_maps' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'kode_promo' => ['nullable', 'string', 'max:30'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $kodePromo = strtoupper(trim((string) ($data['kode_promo'] ?? '')));
        $promo = $kodePromo !== '' ? $service->findPromoByCode($kodePromo) : null;
        if ($kodePromo !== '' && ! $promo) {
            return redirect()->route('order.create', ['paket' => $slug])
                ->with('order_error', 'Kode promo tidak valid atau sudah tidak aktif.');
        }

        $harga = $service->applyPromoToPrice($pkg, $promo);
        $ppn = $service->hitungPpn($harga);
        $catatan = $data['catatan'] ?? null;
        if ($promo && $kodePromo !== '') {
            $promoNote = 'Kode promo: '.$kodePromo;
            $catatan = $catatan ? $catatan."\n".$promoNote : $promoNote;
        }

        $fotoPath = null;
        if ($request->hasFile('foto_ktp')) {
            $fotoPath = $request->file('foto_ktp')->store('order_ktp', 'local');
        }

        $lat = $data['latitude'] ?? null;
        $lng = $data['longitude'] ?? null;
        $linkMaps = trim((string) ($data['link_maps'] ?? ''));
        if ($linkMaps === '' && $lat !== null && $lng !== null) {
            $linkMaps = 'https://www.google.com/maps?q='.$lat.','.$lng;
        }

        $mbps = (int) $pkg['kecepatan_unduh'];
        $kapasitas = "{$mbps} Mbps Fiber Optic";

        try {
            $result = $service->create([
                'tanggal_masuk' => $data['tanggal_order'] ?? now()->toDateString(),
                'nama_customer' => $data['nama_customer'],
                'alamat_pemasangan' => $data['alamat_pemasangan'],
                'no_telepon' => $data['no_telepon'],
                'email' => $data['email'] ?? null,
                'link_maps' => $linkMaps ?: null,
                'latitude' => $lat,
                'longitude' => $lng,
                'paket_internet_id' => (int) $pkg['paket_internet_id'],
                'kapasitas' => $kapasitas,
                'jenis_layanan' => 'fiber_optic',
                'harga_paket' => $harga,
                'ppn_persen' => 11.0,
                'ppn_nominal' => $ppn['ppn_nominal'],
                'total_tagihan' => $ppn['total_tagihan'],
                'foto_ktp' => $fotoPath,
                'sales_marketing' => $data['sales_marketing'],
                'status_order' => 'PROSES',
                'catatan' => $catatan,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('order.create', ['paket' => $slug])
                ->with('order_error', 'Gagal menyimpan order. Silakan coba lagi.');
        }

        return redirect()->route('order.success', ['selesai' => $result['id_order']]);
    }

    public function success(Request $request)
    {
        $idOrder = (string) $request->query('selesai', '');
        $order = OrderPemasangan::query()->where('id_order', $idOrder)->first();
        if (! $order) {
            return redirect()->route('order.create');
        }

        $service = new LayananOrderPemasangan();
        $reportText = $service->buildReport($order->toArray());
        $waReportUrl = $this->whatsappUrl().'?text='.rawurlencode($reportText);

        return view('order.success', [
            'order' => $order,
            'reportText' => $reportText,
            'waReportUrl' => $waReportUrl,
        ]);
    }

    private function whatsappUrl(): string
    {
        $wa = PengaturanChatbot::query()
            ->where('kunci_pengaturan', 'company_whatsapp')
            ->value('nilai_pengaturan') ?: '085155183049';

        return WhatsAppHelper::toWaMeUrl($wa);
    }
}
